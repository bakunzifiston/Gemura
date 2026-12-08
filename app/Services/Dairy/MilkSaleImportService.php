<?php

namespace App\Services\Dairy;

use App\Authorization\ActiveAccountContext;
use App\Crud\Definitions\MilkSaleResource;
use App\Models\MilkSale;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Import\ImportFileReader;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Bulk recording of milk sales from a spreadsheet. Each row names the other party by phone number and says whether the active
 * account sold or bought the milk. A file is validated into a PREVIEW (nothing is written), then the valid rows are recorded one by one
 * through the normal sale service, so every rule of the "Record a sale" form applies. Parsed rows live in a private per-user file
 * between the two steps and are deleted after use.
 */
class MilkSaleImportService
{
    public const COLUMNS = ['sale_date', 'direction', 'phone', 'quantity', 'unit_price', 'total_price', 'notes'];

    private const REQUIRED = ['sale_date', 'direction', 'phone', 'quantity'];

    private const ALIASES = ['date' => 'sale_date', 'sale_at' => 'sale_date', 'type' => 'direction', 'telephone' => 'phone', 'phone_number' => 'phone', 'litres' => 'quantity', 'liters' => 'quantity',
        'price' => 'unit_price', 'total' => 'total_price', 'total_amount' => 'total_price', 'amount' => 'total_price', 'price_per_liter' => 'unit_price', 'price_per_litre' => 'unit_price', 'note' => 'notes'];

    private const DIRECTIONS = ['sold' => 'sold', 'sale' => 'sold', 'sell' => 'sold', 'bought' => 'bought', 'purchase' => 'bought', 'buy' => 'bought'];

    public function __construct(private readonly ImportFileReader $reader, private readonly SupplierRegistrationService $phones, private readonly AuditLogger $audit) {}

    /**
     * @return array{token: string, rows: list<array{line: int, other: string, direction: string, quantity: string, unit_price: string, total: string, errors: list<string>}>, valid: int, invalid: int}
     *
     * @throws ValidationException
     */
    public function preview(User $user, UploadedFile $file): array
    {
        $active = app(ActiveAccountContext::class)->requireAccountId();
        $parsed = $this->reader->read($file);
        $header = array_map(fn ($h) => self::ALIASES[$h] ?? $h, $parsed['header']);
        $missing = array_values(array_diff(self::REQUIRED, $header));

        if ($missing !== []) {
            throw ValidationException::withMessages(['file' => __('dairy.import.errors.missing_columns', ['columns' => implode(', ', $missing)])]);
        }

        $accounts = $this->accountsByPhone($active);
        $seen = [];
        $rows = [];
        $store = [];

        foreach ($parsed['rows'] as $row) {
            $cells = [];

            foreach ($row['cells'] as $key => $value) {
                $cells[self::ALIASES[$key] ?? $key] = $value;
            }

            [$data, $errors, $other] = $this->check($cells, $active, $accounts, $seen, (int) $row['line']);
            $rows[] = ['line' => $row['line'], 'other' => $other, 'direction' => (string) ($data['direction'] ?? ''), 'quantity' => (string) ($data['quantity'] ?? ''), 'unit_price' => (string) ($data['unit_price'] ?? ''), 'total' => $this->totalOf($data), 'errors' => $errors];

            if ($errors === []) {
                $store[] = ['line' => $row['line'], 'other' => $other, 'data' => $data];
            }
        }

        if ($rows === []) {
            throw ValidationException::withMessages(['file' => __('dairy.import.errors.no_rows')]);
        }

        $token = (string) Str::uuid();
        Storage::disk('local')->put($this->path($user, $token), json_encode(['account_id' => $active, 'rows' => $store], JSON_THROW_ON_ERROR));

        return ['token' => $token, 'rows' => $rows, 'valid' => count($store), 'invalid' => count($rows) - count($store)];
    }

    /**
     * @return array{token: string, imported: int, skipped: int, results: list<array{line: int, name: string, ok: bool, error: ?string}>}
     *
     * @throws ValidationException
     */
    public function run(User $user, string $token): array
    {
        $path = $this->path($user, $token);
        $active = app(ActiveAccountContext::class)->requireAccountId();

        if (! Str::isUuid($token) || ! Storage::disk('local')->exists($path)) {
            throw ValidationException::withMessages(['token' => __('dairy.import.errors.expired')]);
        }

        $payload = json_decode((string) Storage::disk('local')->get($path), true, 512, JSON_THROW_ON_ERROR);

        if ($payload['account_id'] !== $active) {
            throw ValidationException::withMessages(['token' => __('dairy.import.errors.expired')]);
        }

        Storage::disk('local')->delete($path); // single use: a second click cannot import twice

        $resource = app(MilkSaleResource::class);
        $results = [];
        $imported = 0;

        foreach ($payload['rows'] as $row) {
            $d = $row['data'];
            $sold = $d['direction'] === 'sold';
            $ids = $sold ? ['supplier_account_id' => $active, 'customer_account_id' => $d['other_account_id']] : ['supplier_account_id' => $d['other_account_id'], 'customer_account_id' => $active];

            try {
                $values = Validator::make(['sale_at' => $d['sale_at'], 'quantity' => $d['quantity'], 'unit_price' => $d['unit_price'], 'notes' => $d['notes']] + $ids, $resource->rules())->validate();
                $resource->service()->create($resource, $values, $user);
                $results[] = ['line' => $row['line'], 'name' => $row['other'], 'ok' => true, 'error' => null];
                $imported++;
            } catch (ValidationException $e) {
                $results[] = ['line' => $row['line'], 'name' => $row['other'], 'ok' => false, 'error' => collect($e->errors())->flatten()->first()];
            }
        }

        $this->audit->record('milk-sales.imported', 'milk_sales', '*', $user, ['imported' => $imported, 'skipped' => count($results) - $imported]);

        $reportToken = (string) Str::uuid();
        Storage::disk('local')->put($this->path($user, 'report-'.$reportToken), json_encode($results, JSON_THROW_ON_ERROR));

        return ['token' => $reportToken, 'imported' => $imported, 'skipped' => count($results) - $imported, 'results' => $results];
    }

    /** @return list<array{line: int, name: string, ok: bool, error: ?string}>|null */
    public function report(User $user, string $token): ?array
    {
        $path = $this->path($user, 'report-'.$token);

        return Str::isUuid($token) && Storage::disk('local')->exists($path) ? json_decode((string) Storage::disk('local')->get($path), true) : null;
    }

    /**
     * @param  array<string, string>  $cells
     * @param  array{sold: array<string, array{id: string, name: string, price: string}>, bought: array<string, array{id: string, name: string, price: string}>}  $accounts
     * @param  array<string, int>  $seen
     * @return array{0: array<string, mixed>, 1: list<string>, 2: string}
     */
    private function check(array $cells, string $active, array $accounts, array &$seen, int $line): array
    {
        $get = fn (string $k): ?string => ($v = trim((string) ($cells[$k] ?? ''))) === '' ? null : $v;
        $direction = self::DIRECTIONS[mb_strtolower((string) $get('direction'))] ?? null;
        $data = ['direction' => $direction, 'quantity' => str_replace(',', '.', (string) $get('quantity')), 'unit_price' => $get('unit_price') === null ? null : str_replace(',', '.', $get('unit_price')), 'total_price' => $get('total_price') === null ? null : str_replace(',', '.', $get('total_price')), 'notes' => $get('notes')];
        $errors = [];
        $other = '';

        try {
            $saleAt = Carbon::parse((string) $get('sale_date'));

            if ($saleAt->gt(now()->addHour())) {
                $errors[] = __('resources.errors.date_in_future');
            }

            $data['sale_at'] = $saleAt->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            $errors[] = __('dairy.sale_import.errors.date');
        }

        if ($direction === null) {
            $errors[] = __('dairy.sale_import.errors.direction');
        }

        if (! preg_match('/^\d{1,8}(\.\d{1,2})?$/', $data['quantity']) || (float) $data['quantity'] < 0.01 || (float) $data['quantity'] > 1000000) {
            $errors[] = __('dairy.sale_import.errors.quantity');
        }

        if ($data['unit_price'] !== null && (! preg_match('/^\d{1,8}(\.\d{1,2})?$/', $data['unit_price']) || (float) $data['unit_price'] > 1000000)) {
            $errors[] = __('dairy.sale_import.errors.price');
        }

        if ($data['total_price'] !== null && (! preg_match('/^\d{1,10}(\.\d{1,2})?$/', $data['total_price']))) {
            $errors[] = __('dairy.sale_import.errors.total');
        }

        if (mb_strlen((string) $data['notes']) > 500) {
            $errors[] = __('dairy.sale_import.errors.notes');
        }

        try {
            $phone = $this->phones->normalisePhone((string) $get('phone'));
        } catch (ValidationException $e) {
            return [$data, [...$errors, (string) collect($e->errors())->flatten()->first()], $other];
        }

        $party = $direction === null ? null : ($accounts[$direction][$phone] ?? null);

        if ($direction !== null && $party === null) {
            $errors[] = __('dairy.sale_import.errors.'.($direction === 'sold' ? 'no_customer' : 'no_supplier'), ['phone' => $phone]);
        }

        if ($party !== null) {
            $other = $party['name'];
            $data['other_account_id'] = $party['id'];

            if ($errors === [] && $data['total_price'] !== null) {
                if ($data['unit_price'] === null && (float) $data['quantity'] > 0) {
                    $data['unit_price'] = bcdiv($data['total_price'], $data['quantity'], 2);
                }

                // The stored total is always quantity x unit price (one rule everywhere), so a stated total must agree with it to within 1 RWF.
                if (bccomp(bcsub(MilkSale::lineTotal($data['quantity'], (string) $data['unit_price']), $data['total_price'], 2), '1', 2) >= 0 || bccomp(bcsub($data['total_price'], MilkSale::lineTotal($data['quantity'], (string) $data['unit_price']), 2), '1', 2) >= 0) {
                    $errors[] = __('dairy.sale_import.errors.total_mismatch', ['total' => MilkSale::lineTotal($data['quantity'], (string) $data['unit_price'])]);
                }
            }

            $data['unit_price'] ??= $party['price'];

            if (isset($data['sale_at']) && $errors === []) {
                $key = implode('|', [$direction, $party['id'], substr($data['sale_at'], 0, 10), $data['quantity']]);

                if (isset($seen[$key])) {
                    $errors[] = __('dairy.sale_import.errors.duplicate_in_file', ['line' => $seen[$key]]);
                } elseif ($this->alreadyRecorded($active, $direction, $party['id'], $data['sale_at'], $data['quantity'])) {
                    $errors[] = __('dairy.sale_import.errors.already_recorded');
                } else {
                    $seen[$key] = $line;
                }
            }
        }

        return [$data, array_values(array_unique($errors)), $other];
    }

    /** @param  array<string, mixed>  $data */
    private function totalOf(array $data): string
    {
        return filled($data['unit_price'] ?? null) && preg_match('/^\d+(\.\d+)?$/', (string) ($data['quantity'] ?? '')) && preg_match('/^\d+(\.\d+)?$/', (string) $data['unit_price'])
            ? MilkSale::lineTotal((string) $data['quantity'], (string) $data['unit_price']) : '';
    }

    private function alreadyRecorded(string $active, string $direction, string $other, string $saleAt, string $quantity): bool
    {
        $sold = $direction === 'sold';

        return DB::table('milk_sales')->where('status', '!=', 'deleted')
            ->where('supplier_account_id', $sold ? $active : $other)->where('customer_account_id', $sold ? $other : $active)
            ->whereDate('sale_at', substr($saleAt, 0, 10))->where('quantity', $quantity)->exists();
    }

    /** @return array{sold: array<string, array{id: string, name: string, price: string}>, bought: array<string, array{id: string, name: string, price: string}>} */
    private function accountsByPhone(string $active): array
    {
        $out = ['sold' => [], 'bought' => []];

        foreach (['sold' => ['customer_account_id', 'supplier_account_id'], 'bought' => ['supplier_account_id', 'customer_account_id']] as $direction => [$otherColumn, $mine]) {
            $rows = DB::table('suppliers_customers as r')->join('accounts as a', 'a.id', '=', "r.{$otherColumn}")->join('users as u', 'u.default_account_id', '=', 'a.id')
                ->where("r.{$mine}", $active)->where('r.relationship_status', 'active')->whereNotNull('u.phone')
                ->get(['a.id', 'a.name', 'u.phone', 'r.price_per_liter']);

            foreach ($rows as $r) {
                try {
                    $out[$direction][$this->phones->normalisePhone((string) $r->phone)] = ['id' => $r->id, 'name' => $r->name, 'price' => (string) $r->price_per_liter];
                } catch (ValidationException) {
                    continue; // a stored phone that is not a Rwandan mobile cannot be matched from a file
                }
            }
        }

        return $out;
    }

    private function path(User $user, string $token): string
    {
        return "imports/{$user->getKey()}/{$token}.json";
    }
}
