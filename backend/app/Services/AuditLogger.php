<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditLogger
{
    /** Attributes never written to the audit trail. */
    private const REDACTED = ['password', 'remember_token', 'otp_hash', 'token', 'token_hash', 'value'];

    public function log(
        string $action,
        ?Model $subject = null,
        ?string $description = null,
        array $old = [],
        array $new = [],
        ?int $userId = null,
    ): AuditLog {
        return AuditLog::create([
            'user_id' => $userId ?? Auth::id(),
            'action' => $action,
            'auditable_type' => $subject ? $subject->getMorphClass() : null,
            'auditable_id' => $subject?->getKey(),
            'description' => $description ? mb_substr($description, 0, 500) : null,
            'old_values' => $old ? Arr::except($old, self::REDACTED) : null,
            'new_values' => $new ? Arr::except($new, self::REDACTED) : null,
            'ip_address' => Request::ip(),
            'user_agent' => mb_substr((string) Request::userAgent(), 0, 500),
            'url' => mb_substr(Request::fullUrl(), 0, 500),
        ]);
    }

    /** Log only the attributes that actually changed on a saved model. */
    public function logChanges(string $action, Model $model, ?string $description = null): ?AuditLog
    {
        $changes = Arr::except($model->getChanges(), ['updated_at']);
        if ($changes === [] && ! $model->wasRecentlyCreated) {
            return null;
        }

        $old = array_intersect_key($model->getOriginal(), $changes);

        return $this->log($action, $model, $description, $old, $model->wasRecentlyCreated ? $model->getAttributes() : $changes);
    }
}
