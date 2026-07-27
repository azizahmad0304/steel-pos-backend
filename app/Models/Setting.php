<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
        'description',
    ];

    public function getValueAttribute($value)
    {
        if ($this->type === 'json' && is_string($value)) {
            return json_decode($value, true);
        }

        if ($this->type === 'boolean') {
            return (bool) $value;
        }

        if ($this->type === 'integer') {
            return (int) $value;
        }

        if ($this->type === 'float') {
            return (float) $value;
        }

        return $value;
    }

    public static function get(string $key, $default = null)
    {
        return Cache::remember("setting_{$key}", 3600, function () use ($key, $default) {
            $setting = static::where('key', $key)->first();

            return $setting ? $setting->value : $default;
        });
    }

    public static function set(string $key, $value): static
    {
        $setting = static::firstOrCreate(['key' => $key]);

        if (is_array($value) || is_object($value)) {
            $setting->type = 'json';
            $value = json_encode($value);
        } elseif (is_bool($value)) {
            $setting->type = 'boolean';
        } elseif (is_int($value)) {
            $setting->type = 'integer';
        } elseif (is_float($value)) {
            $setting->type = 'float';
        }

        $setting->value = $value;
        $setting->save();

        Cache::forget("setting_{$key}");

        return $setting;
    }

    public static function getGroup(string $group): array
    {
        return Cache::remember("settings_group_{$group}", 3600, function () use ($group) {
            return static::where('group', $group)
                ->get()
                ->pluck('value', 'key')
                ->toArray();
        });
    }

    public static function clearCache(?string $key = null): void
    {
        if ($key) {
            Cache::forget("setting_{$key}");
        } else {
            Cache::forget('settings_group_*');
        }
    }
}
