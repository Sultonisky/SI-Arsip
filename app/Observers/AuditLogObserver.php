<?php

namespace App\Observers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditRequestMetadata;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuditLogObserver
{
    private const IGNORED_FIELDS = [
        'id',
        'created_at',
        'updated_at',
        'password',
        'remember_token',
    ];

    public function __construct(private AuditRequestMetadata $requestMetadata) {}

    public function created(Model $model): void
    {
        $this->record($model, 'created', array_keys($model->getAttributes()));
    }

    public function updated(Model $model): void
    {
        $this->record($model, 'updated', array_keys($model->getChanges()));
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'deleted', array_keys($model->getAttributes()));
    }

    /**
     * @param  array<int, string>  $attributes
     */
    private function record(Model $model, string $event, array $attributes): void
    {
        $actor = Auth::user();

        if ($actor === null && $model instanceof User && $event === 'deleted') {
            $actor = $model;
        }

        $modelType = Str::snake(class_basename($model));

        AuditLog::query()->create([
            'user_id' => $actor instanceof User && $actor->exists ? $actor->getKey() : null,
            'actor_name' => $actor instanceof User ? $actor->name : 'System',
            'action' => $modelType.'.'.$event,
            'method' => 'MODEL',
            'status_code' => 200,
            'subject_type' => $modelType,
            'subject_id' => (string) $model->getKey(),
            'changed_fields' => array_values(array_diff($attributes, self::IGNORED_FIELDS)),
            'created_at' => now(),
            ...$this->requestMetadata->fromRequest(request()),
        ]);
    }
}
