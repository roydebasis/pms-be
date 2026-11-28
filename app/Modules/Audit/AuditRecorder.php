<?php

namespace App\Modules\Audit;

use App\Models\AuditEvent;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Single write path for the append-only audit trail. Sensitive keys and
 * token-shaped values are redacted before anything is persisted.
 */
final class AuditRecorder
{
    private const SENSITIVE_KEYS = [
        'password', 'password_confirmation', 'token', 'api_token', 'api_key',
        'secret', 'client_secret', 'nid', 'authorization', 'signature',
        'remember_token', 'plain_text_token', 'client_secret',
        'store_passwd', 'store_password', 'verify_sign', 'sessionkey', 'val_id',
    ];

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function record(
        string $entityType,
        ?int $entityId,
        string $action,
        ?array $before,
        ?array $after,
        ?int $organizationId = null,
        ?string $actorType = null,
        ?int $actorId = null,
    ): AuditEvent {
        [$resolvedType, $resolvedId] = $this->actor();
        $actorType ??= $resolvedType;
        $actorId ??= $resolvedId;

        return AuditEvent::create([
            'organization_id' => $organizationId,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action' => $action,
            'before' => $this->redact($before),
            'after' => $this->redact($after),
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }

    public function recordModel(Model $model, string $action): void
    {
        // `created` fires before Laravel syncs changes, so use the full state.
        $changes = $action === 'created'
            ? collect($model->getAttributes())->except([$model->getKeyName()])->all()
            : $model->getChanges();
        $before = [];
        $isCreate = $action === 'created';

        if (! $isCreate) {
            foreach (array_keys($changes) as $key) {
                $before[$key] = $model->getOriginal($key);
            }
        }

        $this->record(
            $model->getMorphClass(),
            $model->getKey() === null ? null : (int) $model->getKey(),
            $action,
            $before === [] ? null : $before,
            $changes === [] ? null : $changes,
            isset($model->organization_id) ? (int) $model->organization_id : null,
        );
    }

    /**
     * @return array{string, int|null}
     */
    private function actor(): array
    {
        $user = Auth::guard('sanctum')->user();

        if ($user instanceof User) {
            return ['user', (int) $user->id];
        }

        $tenant = Auth::guard('tenant')->user();

        if ($tenant instanceof Tenant) {
            return ['tenant', (int) $tenant->id];
        }

        return ['system', null];
    }

    /**
     * @param  array<string, mixed>|null  $data
     * @return array<string, mixed>|null
     */
    private function redact(?array $data): ?array
    {
        if ($data === null) {
            return null;
        }

        $redacted = [];

        foreach ($data as $key => $value) {
            $isSensitive = in_array(
                mb_strtolower((string) $key),
                array_map('mb_strtolower', self::SENSITIVE_KEYS),
                true,
            );

            if ($isSensitive) {
                $redacted[$key] = '[REDACTED]';

                continue;
            }

            if (is_array($value)) {
                $redacted[$key] = $this->redact($value);

                continue;
            }

            $redacted[$key] = is_string($value)
                ? preg_replace(
                    '/(gh[pousr]_|github_pat_|sk_live_|rk_live_)[A-Za-z0-9_\-]{8,}/',
                    '[REDACTED]',
                    $value,
                )
                : $value;
        }

        return $redacted;
    }
}
