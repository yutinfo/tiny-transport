<?php

namespace App\Services;

use App\Models\ActivityLog;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Throwable;

class ActivityLogger
{
    private const SECRET_KEYS = [
        'password',
        'password_confirmation',
        'remember_token',
        'token',
    ];

    public function log(
        string $action,
        ?Model $subject = null,
        array $old = [],
        array $new = [],
        ?string $description = null,
        ?int $userId = null
    ): ActivityLog {
        $oldSanitized = $this->sanitizeValues($old);
        $newSanitized = $this->sanitizeValues($new);

        if ($oldSanitized !== [] && $newSanitized !== []) {
            [$oldSanitized, $newSanitized] = $this->onlyChangedValues($oldSanitized, $newSanitized);
        }

        $request = app()->bound('request') ? request() : null;
        $ipAddress = $request?->ip();
        $userAgent = $request?->userAgent();

        $attributes = [
            'user_id' => $userId ?? Auth::id(),
            'action' => mb_substr($action, 0, 60),
            'subject_type' => $subject ? mb_substr($subject::class, 0, 100) : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description !== null ? mb_substr($description, 0, 255) : null,
            'old_values' => $oldSanitized !== [] ? $oldSanitized : null,
            'new_values' => $newSanitized !== [] ? $newSanitized : null,
            'ip_address' => $ipAddress !== null ? mb_substr($ipAddress, 0, 45) : null,
            'user_agent' => ($userAgent !== null && $userAgent !== '') ? mb_substr($userAgent, 0, 255) : null,
            'created_at' => now(),
        ];

        try {
            return ActivityLog::create($attributes);
        } catch (Throwable $e) {
            report($e);

            return new ActivityLog($attributes);
        }
    }

    /**
     * Extract changed [old, new] attribute arrays from a saved (or dirty) Eloquent model.
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    public function fromModelChanges(Model $model, array $exclude = ['updated_at']): array
    {
        $changes = $model->getChanges();

        if ($changes !== []) {
            $previous = method_exists($model, 'getPrevious') ? $model->getPrevious() : [];
            $oldSource = $previous !== [] ? $previous : $model->getOriginal();
            $old = array_intersect_key($oldSource, $changes);
            $new = $changes;
        } else {
            $dirty = $model->getDirty();
            $old = array_intersect_key($model->getOriginal(), $dirty);
            $new = $dirty;
        }

        foreach ($exclude as $key) {
            unset($old[$key], $new[$key]);
        }

        $oldSanitized = $this->sanitizeValues($old);
        $newSanitized = $this->sanitizeValues($new);

        return $this->onlyChangedValues($oldSanitized, $newSanitized);
    }

    private function sanitizeValues(array $values): array
    {
        $cleaned = [];

        foreach ($values as $key => $value) {
            if (is_string($key) && $this->isSecretKey($key)) {
                continue;
            }

            if (is_array($value)) {
                $cleaned[$key] = $this->sanitizeValues($value);
                continue;
            }

            $cleaned[$key] = $this->normalizeValue($value);
        }

        return $cleaned;
    }

    private function isSecretKey(string $key): bool
    {
        $lower = strtolower($key);

        if (in_array($lower, self::SECRET_KEYS, true)) {
            return true;
        }

        return str_ends_with($lower, '_token');
    }

    private function normalizeValue(mixed $value): mixed
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if ($value instanceof BackedEnum) {
            return $value->value;
        }

        return $value;
    }

    /**
     * Keep only keys whose values differ between $old and $new.
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function onlyChangedValues(array $old, array $new): array
    {
        $keys = array_unique(array_merge(array_keys($old), array_keys($new)));
        $changedOld = [];
        $changedNew = [];

        foreach ($keys as $key) {
            $hasOld = array_key_exists($key, $old);
            $hasNew = array_key_exists($key, $new);

            if (! $hasOld || ! $hasNew) {
                if ($hasOld) {
                    $changedOld[$key] = $old[$key];
                }
                if ($hasNew) {
                    $changedNew[$key] = $new[$key];
                }
                continue;
            }

            if (! $this->valuesEqual($old[$key], $new[$key])) {
                $changedOld[$key] = $old[$key];
                $changedNew[$key] = $new[$key];
            }
        }

        return [$changedOld, $changedNew];
    }

    private function valuesEqual(mixed $a, mixed $b): bool
    {
        if ($a === $b) {
            return true;
        }

        // Preserve distinction for strings with leading zeros (e.g. mobile numbers '0812345678' vs '812345678').
        if (is_string($a) && is_string($b)) {
            if (is_numeric($a) && is_numeric($b) && ! str_starts_with($a, '0') && ! str_starts_with($b, '0')) {
                return (float) $a === (float) $b;
            }

            return false;
        }

        if ((is_int($a) || is_float($a)) && (is_int($b) || is_float($b))) {
            return (float) $a === (float) $b;
        }

        if ((is_int($a) || is_float($a)) && is_string($b) && is_numeric($b)) {
            return ! str_starts_with(ltrim($b, '-+'), '0') || str_starts_with(ltrim($b, '-+'), '0.')
                ? (float) $a === (float) $b
                : (string) $a === $b;
        }

        if ((is_int($b) || is_float($b)) && is_string($a) && is_numeric($a)) {
            return ! str_starts_with(ltrim($a, '-+'), '0') || str_starts_with(ltrim($a, '-+'), '0.')
                ? (float) $a === (float) $b
                : $a === (string) $b;
        }

        return false;
    }
}
