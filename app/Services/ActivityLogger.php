<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\User;
use App\Support\CurrentCompany;
use Illuminate\Database\Eloquent\Model;

class ActivityLogger
{
    public function __construct(private readonly CurrentCompany $current) {}

    public function record(Model $model, string $event): void
    {
        $changes = $this->changes($model, $event);

        // Une modification sans changement significatif n'est pas journalisée.
        if ($event === 'updated' && $changes === []) {
            return;
        }

        $companyId = match (true) {
            $model instanceof Company => $model->id,
            $model instanceof User => null,
            isset($model->company_id) => $model->company_id,
            default => $this->current->id(),
        };

        ActivityLog::create([
            'company_id' => $companyId,
            'user_id' => auth()->id(),
            'event' => $event,
            'subject_type' => $model->getMorphClass(),
            'subject_id' => $model->getKey(),
            'subject_label' => mb_substr($model->auditLabel(), 0, 255),
            'changes' => $changes ?: null,
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }

    /**
     * @return array<string, array{old: mixed, new: mixed}>
     */
    private function changes(Model $model, string $event): array
    {
        $excluded = $model->auditExclude();

        $keys = match ($event) {
            'updated' => array_keys($model->getChanges()),
            'created' => array_keys($model->getAttributes()),
            default => [],
        };

        $changes = [];
        foreach (array_diff($keys, $excluded, [$model->getKeyName()]) as $key) {
            $old = $event === 'updated' ? $model->getOriginal($key) : null;
            $new = $model->getAttribute($key);
            $changes[$key] = ['old' => $this->scalar($old), 'new' => $this->scalar($new)];
        }

        return $changes;
    }

    private function scalar(mixed $value): mixed
    {
        return match (true) {
            $value instanceof \BackedEnum => $value->value,
            $value instanceof \DateTimeInterface => $value->format('Y-m-d H:i:s'),
            is_object($value) => (string) json_encode($value),
            default => $value,
        };
    }
}
