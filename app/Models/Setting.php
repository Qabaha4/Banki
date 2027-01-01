<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Something the admin decides for the whole app.
 */
class Setting extends Model
{
    protected $fillable = ['name', 'value'];

    protected $casts = [
        'value' => 'array',
    ];

    public static function read(string $name, mixed $default = null): mixed
    {
        return static::query()->where('name', $name)->first()?->value ?? $default;
    }

    public static function write(string $name, mixed $value): void
    {
        $setting = static::query()->firstOrNew(['name' => $name]);
        $before = $setting->exists ? $setting->only(['name', 'value']) : null;

        $setting->fill(['value' => $value])->save();

        if ($setting->wasRecentlyCreated || $setting->wasChanged()) {
            AuditLog::log($before ? 'updated' : 'created', $setting, $before, $setting->only(['name', 'value']));
        }
    }
}
