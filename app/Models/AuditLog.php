<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLog extends Model
{
    protected $fillable = ['user_id', 'action', 'entity_type', 'entity_id', 'meta'];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    public function user() { return $this->belongsTo(User::class); }

    public static function record(string $action, ?Model $entity = null, array $meta = []): self
    {
        return static::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'entity_type' => $entity ? class_basename($entity) : null,
            'entity_id' => $entity?->getKey(),
            'meta' => $meta ?: null,
        ]);
    }
}
