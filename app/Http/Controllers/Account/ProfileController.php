<?php

namespace App\Http\Controllers\Account;

use App\Auth\GemuraUserProvider;
use App\Authorization\ActiveAccountContext;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Dairy\SupplierRegistrationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * "My profile": a person edits their OWN details and password. There is no user id in any route: nobody can edit somebody else here.
 * The phone number and e-mail are the sign-in identifiers, so changing either (or the password) needs the current password.
 */
class ProfileController extends Controller
{
    public function edit(Request $request, ActiveAccountContext $context): View
    {
        $user = $request->user();
        $account = $context->accountId() === null ? null : DB::table('user_accounts as ua')->join('accounts as a', 'a.id', '=', 'ua.account_id')->join('platform_roles as r', 'r.id', '=', 'ua.platform_role_id')
            ->where('ua.user_id', $user->getKey())->where('ua.account_id', $context->accountId())->first(['a.name as account', 'r.name as role']);

        return view('account.profile', ['user' => $user, 'account' => $account]);
    }

    public function update(Request $request, SupplierRegistrationService $phones, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'current_password' => ['nullable', 'string', 'max:255'],
        ]);

        $phone = $phones->normalisePhone($data['phone']);
        $email = filled($data['email'] ?? null) ? mb_strtolower(trim($data['email'])) : null;
        // The same number typed in another format (0788…, 250788…) is not a change.
        $phoneChanged = ! in_array((string) $user->phone, GemuraUserProvider::phoneCandidates($phone), true);
        $emailChanged = $email !== ($user->email === null ? null : mb_strtolower($user->email));
        $identifiersChange = $phoneChanged || $emailChanged;

        if ($identifiersChange) {
            $this->requireCurrentPassword($user, (string) ($data['current_password'] ?? ''));
            $this->assertNotTaken($user, $phone, $email);
        }

        $changed = [];

        foreach (['first_name' => $data['first_name'], 'last_name' => $data['last_name'], 'email' => $email, 'phone' => $identifiersChange ? $phone : $user->phone, 'address' => $data['address'] ?? null] as $field => $value) {
            if ((string) $user->{$field} !== (string) $value) {
                $changed[] = $field;
            }
        }

        if ($changed === []) {
            return redirect()->route('profile.edit')->with('status', __('profile.nothing_changed'));
        }

        $user->forceFill([
            'first_name' => trim($data['first_name']), 'last_name' => trim($data['last_name']), 'name' => trim($data['first_name']).' '.trim($data['last_name']),
            'email' => $email, 'phone' => $identifiersChange ? $phone : $user->phone, 'address' => filled($data['address'] ?? null) ? trim($data['address']) : null, 'updated_by' => $user->getKey(),
        ])->save();
        $audit->record('profile.updated', 'user', (string) $user->getKey(), $user, ['fields' => $changed]);

        return redirect()->route('profile.edit')->with('status', __('profile.saved'));
    }

    public function password(Request $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        $request->validate([
            'current_password' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'confirmed', 'different:current_password', Password::min(8)->letters()->numbers()],
        ]);

        $this->requireCurrentPassword($user, (string) $request->input('current_password'));

        $user->forceFill(['password_hash' => Hash::make((string) $request->input('password')), 'updated_by' => $user->getKey()])->save();
        $request->session()->regenerate();
        $audit->record('password.changed', 'user', (string) $user->getKey(), $user); // never the password itself

        return redirect()->route('profile.edit')->with('status', __('profile.password_changed'));
    }

    /** @throws ValidationException */
    private function requireCurrentPassword(User $user, string $given): void
    {
        if ($given === '' || ! Hash::check($given, GemuraUserProvider::normaliseBcrypt((string) $user->getAuthPassword()))) {
            throw ValidationException::withMessages(['current_password' => __('profile.current_password_wrong')]);
        }
    }

    /**
     * The phone number and e-mail identify a person at sign-in: nobody else may already hold them.
     *
     * @throws ValidationException
     */
    private function assertNotTaken(User $user, string $phone, ?string $email): void
    {
        $others = fn () => User::query()->whereKeyNot($user->getKey());

        if ($others()->whereIn('phone', GemuraUserProvider::phoneCandidates($phone))->exists()) {
            throw ValidationException::withMessages(['phone' => __('profile.phone_taken')]);
        }

        if ($email !== null && $others()->whereRaw('lower(email) = ?', [$email])->exists()) {
            throw ValidationException::withMessages(['email' => __('profile.email_taken')]);
        }
    }
}
