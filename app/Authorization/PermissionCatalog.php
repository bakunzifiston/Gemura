<?php

namespace App\Authorization;

/**
 * Knows what permission codes mean: scope, aliases and "manage" inheritance.
 */
class PermissionCatalog
{
    /**
     * @return list<string>
     */
    public function platformCodes(): array
    {
        return config('permissions.platform_codes');
    }

    /**
     * Canonical account-scope codes introduced by the authorization layer.
     *
     * @return list<string>
     */
    public function accountCodes(): array
    {
        $codes = [];

        foreach (config('permissions.account_modules') as $module => $actions) {
            foreach ($actions as $action) {
                $codes[] = "{$module}.{$action}";
            }
        }

        return $codes;
    }

    public function isPlatform(string $code): bool
    {
        return in_array($code, $this->platformCodes(), true);
    }

    public function canonical(string $code): string
    {
        return config('permissions.aliases')[$code] ?? $code;
    }

    /**
     * Applies aliases and "manage" inheritance. "manage" implies only the ordinary
     * actions (config permissions.manage_implies); sensitive actions are never implied.
     *
     * @param  iterable<string>  $codes
     * @return list<string> sorted, unique
     */
    public function expand(iterable $codes): array
    {
        $out = [];

        foreach ($codes as $code) {
            $code = $this->canonical($code);
            $out[$code] = true;

            if (str_ends_with($code, '.manage')) {
                $module = substr($code, 0, -strlen('.manage'));
                $implied = config("permissions.manage_implies_overrides.{$module}", config('permissions.manage_implies'));

                // Only codes that exist in the catalogue (or belong to a module with a declared override).
                $known = [...$this->accountCodes(), ...$this->platformCodes()];
                $declared = array_key_exists($module, config('permissions.manage_implies_overrides'));

                foreach ($implied as $action) {
                    if ($declared || in_array("{$module}.{$action}", $known, true)) {
                        $out["{$module}.{$action}"] = true;
                    }
                }
            }
        }

        $codes = array_keys($out);
        sort($codes);

        return $codes;
    }

    /**
     * @param  iterable<string>  $codes
     * @return list<string>
     */
    public function accountScope(iterable $codes): array
    {
        return array_values(array_filter($this->expand($codes), fn (string $c) => ! $this->isPlatform($c)));
    }

    /**
     * @param  iterable<string>  $codes
     * @return list<string>
     */
    public function platformScope(iterable $codes): array
    {
        return array_values(array_filter($this->expand($codes), fn (string $c) => $this->isPlatform($c)));
    }
}
