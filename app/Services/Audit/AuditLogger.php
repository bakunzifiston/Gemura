<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Writes rows to audit_logs. Secrets are stripped from the recorded changes.
 */
class AuditLogger
{
    private const SENSITIVE = ['password', 'password_hash', 'token', 'secret', 'key', 'key_hash', 'authorization'];

    public function __construct(private readonly Request $request) {}

    /**
     * @param  array<string, mixed>|null  $changes
     */
    public function record(string $action, string $entityType, string $entityId, ?User $user = null, ?array $changes = null): AuditLog
    {
        return AuditLog::create([
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action' => $action,
            'user_id' => $user?->getKey(),
            'changes' => $changes === null ? null : $this->scrub($changes),
            'ip_address' => $this->request->ip(),
            'user_agent' => mb_substr((string) $this->request->userAgent(), 0, 500) ?: null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function scrub(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::SENSITIVE, true)) {
                $data[$key] = '[redacted]';
            } elseif (is_array($value)) {
                $data[$key] = $this->scrub($value);
            }
        }

        return $data;
    }
}
