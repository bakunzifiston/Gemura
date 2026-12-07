<?php

namespace App\Services\Dairy;

use App\Auth\GemuraUserProvider;
use App\Authorization\ActiveAccountContext;
use App\Models\Account;
use App\Models\AccountMembership;
use App\Models\PlatformRole;
use App\Models\SupplierCustomer;
use App\Models\User;
use App\Models\UserAccount;
use App\Services\Admin\MemberService;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Registers a NEW supplier (a farmer who is not on the platform yet) for the active account in one transaction:
 * the person (user), their own account (carrying the bank details), their membership of it, and the supplier relationship
 * with the agreed price. The person gets an unusable random password; a password can only be set through "forgot password".
 */
class SupplierRegistrationService
{
    public const COOPERATIVE_SEGMENT = 'cooperative_member';

    /** Types a new customer can have (values of the existing users.account_type enum). */
    public const CUSTOMER_TYPES = ['customer', 'mcc', 'collector', 'agent'];

    public function __construct(private readonly AuditLogger $audit, private readonly MemberService $members) {}

    /**
     * @param  array<string, mixed>  $data  first_name, last_name, phone, email?, national_id?, address?, price_per_liter?, cooperative_member?, bank_name?, bank_account_number?, mcc_staff_role_id?, type?
     * @param  string  $kind  "supplier" (they supply milk to the active account) or "customer" (they buy from it)
     *
     * @throws ValidationException
     */
    public function register(User $actor, array $data, string $kind = 'supplier'): SupplierCustomer
    {
        $active = app(ActiveAccountContext::class)->requireAccountId();
        $phone = $this->normalisePhone($data['phone']);
        $email = filled($data['email'] ?? null) ? mb_strtolower(trim($data['email'])) : null;
        $nid = filled($data['national_id'] ?? null) ? trim($data['national_id']) : null;
        $isSupplier = $kind === 'supplier';
        $type = $isSupplier ? 'supplier' : (in_array($data['type'] ?? null, self::CUSTOMER_TYPES, true) ? $data['type'] : 'customer');
        $staffRole = filled($data['mcc_staff_role_id'] ?? null) ? PlatformRole::query()->find($data['mcc_staff_role_id']) : null;

        if (filled($data['mcc_staff_role_id'] ?? null) && $staffRole === null) {
            $this->fail('mcc_staff_role_id', 'role.role_not_assignable', 'authorization');
        }

        return DB::transaction(function () use ($actor, $data, $active, $phone, $email, $nid, $staffRole, $isSupplier, $type) {
            // Serialise registrations of the same person.
            DB::statement('select pg_advisory_xact_lock(hashtext(?))', ['supplier-registration:'.$phone]);
            $this->assertNew($phone, $email, $nid);

            $name = trim($data['first_name']).' '.trim($data['last_name']);
            $account = (new Account)->forceFill([
                'name' => $name, 'code' => $this->uniqueCode(), 'type' => 'tenant', 'status' => 'active',
                'bank_name' => $this->nullable($data['bank_name'] ?? null), 'bank_account_number' => $this->nullable($data['bank_account_number'] ?? null),
                'created_by' => $actor->getKey(), 'updated_by' => $actor->getKey(),
            ]);
            $account->save();

            $person = (new User)->forceFill([
                'first_name' => trim($data['first_name']), 'last_name' => trim($data['last_name']), 'name' => $name, 'phone' => $phone, 'email' => $email,
                'nid' => $nid, 'address' => $this->nullable($data['address'] ?? null), 'account_type' => $type, 'registration_type' => 'onboarded',
                'supplier_segment' => $isSupplier && ($data['cooperative_member'] ?? false) ? self::COOPERATIVE_SEGMENT : null, 'status' => 'active',
                'default_account_id' => $account->getKey(), 'created_by' => $actor->getKey(), 'updated_by' => $actor->getKey(),
            ]);
            // A 48-character random secret nobody sees: a low bcrypt cost is safe and keeps bulk imports fast. Unusable until a reset.
            $person->password_hash = Hash::driver('bcrypt')->make(Str::random(48), ['rounds' => 4]);
            $person->save();

            $this->joinOwnAccount($person, $account, $actor, $isSupplier ? 'supplier' : 'customer');

            $relationship = (new SupplierCustomer)->forceFill([
                'supplier_account_id' => $isSupplier ? $account->getKey() : $active, 'customer_account_id' => $isSupplier ? $active : $account->getKey(),
                'price_per_liter' => bcadd(filled($data['price_per_liter'] ?? null) ? (string) $data['price_per_liter'] : '0', '0', 2),
                'average_supply_quantity' => '0.00', 'relationship_status' => 'active', 'created_by' => $actor->getKey(), 'updated_by' => $actor->getKey(),
            ]);
            $relationship->save();

            if ($staffRole !== null) {
                $this->members->add($actor, $person, $staffRole); // same permission and anti-escalation rules as adding a team member
            }

            // No personal data in the audit trail: identifiers and flags only.
            $this->audit->record($isSupplier ? 'supplier-relationships.supplier_registered' : 'supplier-relationships.customer_registered', 'suppliers_customers', (string) $relationship->getKey(), $actor, [
                'other_account_id' => $account->getKey(), 'user_id' => $person->getKey(), 'cooperative_member' => (bool) ($data['cooperative_member'] ?? false), 'mcc_staff_access' => $staffRole !== null,
            ]);

            return $relationship;
        });
    }

    /** The person must not exist yet: same phone, e-mail or national ID means "link the existing account" instead. */
    private function assertNew(string $phone, ?string $email, ?string $nid, ?string $exceptUserId = null): void
    {
        $others = fn ($q) => $exceptUserId === null ? $q : $q->where('id', '!=', $exceptUserId);

        if ($others(User::query()->whereIn('phone', GemuraUserProvider::phoneCandidates($phone)))->exists()) {
            $this->fail('phone', 'supplier_phone_exists');
        }

        if ($email !== null && $others(User::query()->whereRaw('lower(email) = ?', [$email]))->exists()) {
            $this->fail('email', 'supplier_email_exists');
        }

        if ($nid !== null && $others(User::query()->where(fn ($q) => $q->where('nid', $nid)->orWhere('id_number', $nid)))->exists()) {
            $this->fail('national_id', 'supplier_nid_exists');
        }
    }

    /** Gives the person the "supplier"/"customer" role of their own account when that role exists in this installation. */
    private function joinOwnAccount(User $person, Account $account, User $actor, string $slug): void
    {
        $role = PlatformRole::query()->where('slug', $slug)->where('is_active', true)->first();

        if ($role === null) {
            return; // no supplier role in this installation: the account exists, the person has no login role yet
        }

        (new AccountMembership)->forceFill(['account_id' => $account->getKey(), 'user_id' => $person->getKey(), 'status' => 'active', 'member_since' => now(), 'created_by' => $actor->getKey(), 'updated_by' => $actor->getKey()])->save();
        (new UserAccount)->forceFill(['user_id' => $person->getKey(), 'account_id' => $account->getKey(), 'role' => $role->slug, 'platform_role_id' => $role->getKey(), 'status' => 'active', 'created_by' => $actor->getKey(), 'updated_by' => $actor->getKey()])->save();
    }

    /** Rwandan mobile numbers are stored as 250 + 9 digits. */
    public function normalisePhone(string $input): string
    {
        $digits = preg_replace('/\D+/', '', $input) ?? '';

        return match (true) {
            strlen($digits) === 12 && str_starts_with($digits, '250') => $digits,
            strlen($digits) === 10 && str_starts_with($digits, '0') => '250'.substr($digits, 1),
            strlen($digits) === 9 => '250'.$digits,
            default => $this->fail('phone', 'supplier_phone_invalid'),
        };
    }

    private function uniqueCode(): string
    {
        do {
            $code = 'SUP-'.strtoupper(Str::random(8));
        } while (Account::query()->where('code', $code)->exists());

        return $code;
    }

    private function nullable(?string $value): ?string
    {
        return filled($value) ? trim($value) : null;
    }

    private function fail(string $field, string $key, string $file = 'resources'): never
    {
        throw ValidationException::withMessages([$field => __($file === 'authorization' ? "authorization.{$key}" : "resources.errors.{$key}")]);
    }

    /**
     * The person behind the other account, but ONLY while the active account still manages them: they were onboarded here
     * (created by a member of the active account), have their own account as default, and have never signed in.
     * Once a person has signed in, their personal details are theirs and are no longer editable from here.
     */
    public function managedPerson(SupplierCustomer $relationship): ?User
    {
        $active = app(ActiveAccountContext::class)->requireAccountId();
        $otherId = $relationship->customer_account_id === $active ? $relationship->supplier_account_id : $relationship->customer_account_id;

        return User::query()->where('default_account_id', $otherId)->where('registration_type', 'onboarded')->whereNull('last_login')
            ->whereIn('created_by', DB::table('user_accounts as ua')->join('account_memberships as am', fn ($j) => $j->on('am.user_id', '=', 'ua.user_id')->on('am.account_id', '=', 'ua.account_id'))
                ->where('ua.account_id', $active)->where('ua.status', 'active')->where('am.status', 'active')->select('ua.user_id'))
            ->first();
    }

    /**
     * Updates the personal details of a managed person (and the name/bank details of their account).
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function updateManaged(User $actor, SupplierCustomer $relationship, array $data): void
    {
        $person = $this->managedPerson($relationship);

        if ($person === null) {
            $this->fail('first_name', 'person_not_managed');
        }

        $active = app(ActiveAccountContext::class)->requireAccountId();
        $isSupplier = $relationship->customer_account_id === $active;
        $phone = $this->normalisePhone($data['phone']);
        $email = filled($data['email'] ?? null) ? mb_strtolower(trim($data['email'])) : null;
        $nid = filled($data['national_id'] ?? null) ? trim($data['national_id']) : null;

        DB::transaction(function () use ($actor, $person, $data, $phone, $email, $nid, $isSupplier) {
            DB::statement('select pg_advisory_xact_lock(hashtext(?))', ['supplier-registration:'.$phone]);
            $this->assertNew($phone, $email, $nid, $person->getKey());

            $name = trim($data['first_name']).' '.trim($data['last_name']);
            $changes = array_keys(array_filter([
                'first_name' => $person->first_name !== trim($data['first_name']), 'last_name' => $person->last_name !== trim($data['last_name']), 'phone' => $person->phone !== $phone,
                'email' => $person->email !== $email, 'national_id' => $person->nid !== $nid, 'address' => $person->address !== $this->nullable($data['address'] ?? null),
            ]));

            $person->forceFill([
                'first_name' => trim($data['first_name']), 'last_name' => trim($data['last_name']), 'name' => $name, 'phone' => $phone, 'email' => $email, 'nid' => $nid,
                'address' => $this->nullable($data['address'] ?? null), 'updated_by' => $actor->getKey(),
            ]);

            if ($isSupplier) {
                $person->supplier_segment = ($data['cooperative_member'] ?? false) ? self::COOPERATIVE_SEGMENT : null;
            } elseif (in_array($data['type'] ?? null, self::CUSTOMER_TYPES, true)) {
                $person->account_type = $data['type'];
            }

            $person->save();

            $account = Account::query()->find($person->default_account_id);

            if ($account !== null) {
                $account->forceFill(['name' => $name, 'updated_by' => $actor->getKey()]);

                if ($isSupplier) {
                    $account->forceFill(['bank_name' => $this->nullable($data['bank_name'] ?? null), 'bank_account_number' => $this->nullable($data['bank_account_number'] ?? null)]);
                }

                $account->save();
            }

            // Which fields changed, never their values.
            $this->audit->record('supplier-relationships.details_updated', 'users', (string) $person->getKey(), $actor, ['fields' => $changes]);
        });
    }

    /**
     * Validation rules of the registration data, shared by the forms and the bulk import.
     *
     * @return array<string, list<string>>
     */
    public static function rules(string $kind): array
    {
        $common = [
            'first_name' => ['required', 'string', 'max:100'], 'last_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[+0-9 ()\\-]{9,20}$/'], 'email' => ['nullable', 'email', 'max:255'], 'address' => ['nullable', 'string', 'max:255'],
        ];

        return $kind === 'supplier'
            ? $common + [
                'national_id' => ['required', 'string', 'regex:/^[A-Za-z0-9 \\-]{5,20}$/'], 'price_per_liter' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:1000000'],
                'cooperative_member' => ['sometimes', 'boolean'], 'bank_name' => ['nullable', 'string', 'max:100'], 'bank_account_number' => ['nullable', 'string', 'regex:/^[0-9\\- ]{6,30}$/'],
            ]
            : $common + [
                'type' => ['nullable', 'in:'.implode(',', self::CUSTOMER_TYPES)], 'price_per_liter' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:1000000'],
                'national_id' => ['nullable', 'string', 'regex:/^[A-Za-z0-9 \\-]{5,20}$/'],
            ];
    }

    /**
     * Would this person be refused as a duplicate? Returns [field => message] or [] (used to preview imports without writing).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    public function conflicts(array $data): array
    {
        try {
            $phone = $this->normalisePhone((string) $data['phone']);
            $this->assertNew($phone, filled($data['email'] ?? null) ? mb_strtolower(trim($data['email'])) : null, filled($data['national_id'] ?? null) ? trim($data['national_id']) : null);
        } catch (ValidationException $e) {
            return array_map(fn ($m) => $m[0], $e->errors());
        }

        return [];
    }
}
