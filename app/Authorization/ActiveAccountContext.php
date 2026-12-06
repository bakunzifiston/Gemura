<?php

namespace App\Authorization;

use LogicException;

/**
 * Holds the account the current request is allowed to see. Default mode is NONE,
 * which makes every account-scoped query return no rows (fail closed).
 */
class ActiveAccountContext
{
    public const NONE = 'none';

    public const ACCOUNT = 'account';

    public const SUPPORT = 'support';

    private string $mode = self::NONE;

    private ?string $accountId = null;

    private bool $unscoped = false;

    public function setAccount(string $accountId): void
    {
        $this->mode = self::ACCOUNT;
        $this->accountId = $accountId;
    }

    /** Read-only platform support access to an account's data. */
    public function setSupport(string $accountId): void
    {
        $this->mode = self::SUPPORT;
        $this->accountId = $accountId;
    }

    public function clear(): void
    {
        $this->mode = self::NONE;
        $this->accountId = null;
        $this->unscoped = false;
    }

    public function mode(): string
    {
        return $this->mode;
    }

    public function accountId(): ?string
    {
        return $this->accountId;
    }

    public function requireAccountId(): string
    {
        return $this->accountId ?? throw new LogicException('No active account in this context.');
    }

    public function isSupport(): bool
    {
        return $this->mode === self::SUPPORT;
    }

    public function isUnscoped(): bool
    {
        return $this->unscoped;
    }

    /**
     * System code only (seeders, importers, scheduled jobs): disables account scoping inside the callback.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function runUnscoped(callable $callback): mixed
    {
        $previous = $this->unscoped;
        $this->unscoped = true;

        try {
            return $callback();
        } finally {
            $this->unscoped = $previous;
        }
    }

    /**
     * Runs the callback as if the given account were active.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function runAs(string $accountId, callable $callback): mixed
    {
        [$mode, $id, $unscoped] = [$this->mode, $this->accountId, $this->unscoped];
        $this->setAccount($accountId);
        $this->unscoped = false;

        try {
            return $callback();
        } finally {
            [$this->mode, $this->accountId, $this->unscoped] = [$mode, $id, $unscoped];
        }
    }
}
