<?php

namespace App\Services\Dairy;

use App\Authorization\ActiveAccountContext;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Import\ImportFileReader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Bulk registration of suppliers or customers: a file is validated into a PREVIEW (nothing is written), then the valid rows
 * are registered one by one, each in its own transaction, so one bad row never blocks the others. Parsed rows live in a
 * private, per-user file between the two steps and are deleted afterwards.
 */
class RelationshipImportService
{
    public const COLUMNS = [
        'supplier' => ['first_name', 'last_name', 'phone', 'email', 'national_id', 'address', 'price_per_liter', 'cooperative_member', 'bank_name', 'bank_account_number'],
        'customer' => ['first_name', 'last_name', 'phone', 'email', 'type', 'price_per_liter', 'national_id', 'address'],
    ];

    private const REQUIRED = ['supplier' => ['first_name', 'last_name', 'phone', 'national_id', 'price_per_liter'], 'customer' => ['first_name', 'last_name', 'phone']];

    private const ALIASES = ['firstname' => 'first_name', 'lastname' => 'last_name', 'telephone' => 'phone', 'phone_number' => 'phone', 'e_mail' => 'email', 'nid' => 'national_id', 'id_number' => 'national_id',
        'price' => 'price_per_liter', 'price_per_litre' => 'price_per_liter', 'cooperative' => 'cooperative_member', 'bank_account' => 'bank_account_number', 'account_number' => 'bank_account_number'];

    public function __construct(private readonly ImportFileReader $reader, private readonly SupplierRegistrationService $registration, private readonly AuditLogger $audit) {}

    /**
     * Parses and validates the upload. Stores the valid rows and returns the preview.
     *
     * @return array{token: string, kind: string, rows: list<array{line: int, name: string, phone: string, errors: list<string>, data: ?array<string, mixed>}>, valid: int, invalid: int}
     *
     * @throws ValidationException
     */
    public function preview(User $user, string $kind, UploadedFile $file): array
    {
        $parsed = $this->reader->read($file);
        $header = array_map(fn ($h) => self::ALIASES[$h] ?? $h, $parsed['header']);
        $missing = array_values(array_diff(self::REQUIRED[$kind], $header));

        if ($missing !== []) {
            throw ValidationException::withMessages(['file' => __('dairy.import.errors.missing_columns', ['columns' => implode(', ', $missing)])]);
        }

        $seen = ['phone' => [], 'email' => [], 'national_id' => []];
        $rows = [];

        foreach ($parsed['rows'] as $row) {
            $cells = [];

            foreach ($row['cells'] as $key => $value) {
                $cells[self::ALIASES[$key] ?? $key] = $value;
            }

            $data = $this->clean($kind, $cells);
            $errors = $this->validate($kind, $data, $seen, (int) $row['line']);
            $rows[] = ['line' => $row['line'], 'name' => trim(($data['first_name'] ?? '').' '.($data['last_name'] ?? '')), 'phone' => (string) ($data['phone'] ?? ''), 'errors' => $errors, 'data' => $errors === [] ? $data : null];
        }

        if ($rows === []) {
            throw ValidationException::withMessages(['file' => __('dairy.import.errors.no_rows')]);
        }

        $token = (string) Str::uuid();
        $valid = array_values(array_filter($rows, fn ($r) => $r['errors'] === []));
        Storage::disk('local')->put($this->path($user, $token), json_encode(['kind' => $kind, 'account_id' => app(ActiveAccountContext::class)->requireAccountId(), 'rows' => array_map(fn ($r) => ['line' => $r['line'], 'data' => $r['data']], $valid)], JSON_THROW_ON_ERROR));

        return ['token' => $token, 'kind' => $kind, 'rows' => $rows, 'valid' => count($valid), 'invalid' => count($rows) - count($valid)];
    }

    /**
     * Registers the valid rows of a previewed file.
     *
     * @return array{token: string, imported: int, skipped: int, results: list<array{line: int, name: string, ok: bool, error: ?string}>}
     *
     * @throws ValidationException
     */
    public function run(User $user, string $token): array
    {
        $path = $this->path($user, $token);

        if (! Str::isUuid($token) || ! Storage::disk('local')->exists($path)) {
            throw ValidationException::withMessages(['token' => __('dairy.import.errors.expired')]);
        }

        $payload = json_decode((string) Storage::disk('local')->get($path), true, 512, JSON_THROW_ON_ERROR);

        if ($payload['account_id'] !== app(ActiveAccountContext::class)->requireAccountId()) {
            throw ValidationException::withMessages(['token' => __('dairy.import.errors.expired')]);
        }

        Storage::disk('local')->delete($path); // single use: a second click cannot import twice

        $results = [];
        $imported = 0;

        foreach ($payload['rows'] as $row) {
            $name = trim($row['data']['first_name'].' '.$row['data']['last_name']);

            try {
                $this->registration->register($user, $row['data'], $payload['kind']);
                $results[] = ['line' => $row['line'], 'name' => $name, 'ok' => true, 'error' => null];
                $imported++;
            } catch (ValidationException $e) {
                $results[] = ['line' => $row['line'], 'name' => $name, 'ok' => false, 'error' => collect($e->errors())->flatten()->first()];
            }
        }

        $this->audit->record('supplier-relationships.imported', 'suppliers_customers', '*', $user, ['kind' => $payload['kind'], 'imported' => $imported, 'skipped' => count($results) - $imported]);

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

    /** Removes preview/report files older than the given number of hours (they hold personal data). */
    public function purge(int $hours = 2): int
    {
        $removed = 0;

        foreach (Storage::disk('local')->allFiles('imports') as $file) {
            if (Storage::disk('local')->lastModified($file) < now()->subHours($hours)->getTimestamp()) {
                Storage::disk('local')->delete($file);
                $removed++;
            }
        }

        return $removed;
    }

    /** @param  array<string, string>  $cells */
    private function clean(string $kind, array $cells): array
    {
        $data = [];

        foreach (self::COLUMNS[$kind] as $column) {
            $value = trim((string) ($cells[$column] ?? ''));
            $data[$column] = $value === '' ? null : $value;
        }

        if ($kind === 'supplier') {
            $data['cooperative_member'] = in_array(mb_strtolower((string) $data['cooperative_member']), ['1', 'yes', 'y', 'true', 'x', 'yego', 'ndiyo'], true);
        }

        if (isset($data['type'])) {
            $data['type'] = mb_strtolower($data['type']);
        }

        if (isset($data['price_per_liter'])) {
            $data['price_per_liter'] = str_replace(',', '.', $data['price_per_liter']);
        }

        return $data;
    }

    /**
     * @param  array<string, array<string, int>>  $seen  first line on which a phone/email/ID occurred in this file
     * @return list<string>
     */
    private function validate(string $kind, array $data, array &$seen, int $line): array
    {
        $validator = Validator::make($data, SupplierRegistrationService::rules($kind));

        if ($validator->fails()) {
            return array_values(array_unique($validator->errors()->all()));
        }

        $errors = [];

        try {
            $phone = $this->registration->normalisePhone((string) $data['phone']);
        } catch (ValidationException $e) {
            return [collect($e->errors())->flatten()->first()];
        }

        foreach (['phone' => $phone, 'email' => filled($data['email'] ?? null) ? mb_strtolower($data['email']) : null, 'national_id' => filled($data['national_id'] ?? null) ? trim($data['national_id']) : null] as $field => $value) {
            if ($value === null) {
                continue;
            }

            if (isset($seen[$field][$value])) {
                $errors[] = __('dairy.import.errors.duplicate_in_file', ['field' => __('dairy.import.fields.'.$field), 'line' => $seen[$field][$value]]);
            } else {
                $seen[$field][$value] = $line;
            }
        }

        return $errors !== [] ? $errors : array_values($this->registration->conflicts($data));
    }

    private function path(User $user, string $token): string
    {
        return "imports/{$user->getKey()}/{$token}.json";
    }
}
