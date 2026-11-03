<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'group',
    ];

    protected static ?array $runtimeCache = null;

    public static function clearRuntimeCache(): void
    {
        static::$runtimeCache = null;
    }

    public static function get(string $key, $default = null)
    {
        if (static::$runtimeCache === null) {
            try {
                static::$runtimeCache = static::pluck('value', 'key')->toArray();
            } catch (\Throwable $e) {
                static::$runtimeCache = [];
            }
        }

        return array_key_exists($key, static::$runtimeCache) ? static::$runtimeCache[$key] : $default;
    }

    public static function getBool(string $key, bool $default = true): bool
    {
        $val = static::get($key);

        if ($val === null) {
            return $default;
        }

        return filter_var($val, FILTER_VALIDATE_BOOLEAN);
    }

    public static function set(string $key, $value, string $group = 'general'): void
    {
        $storedValue = is_bool($value) ? ($value ? '1' : '0') : (string) $value;

        static::updateOrCreate(
            ['key' => $key],
            ['value' => $storedValue, 'group' => $group]
        );

        if (static::$runtimeCache !== null) {
            static::$runtimeCache[$key] = $storedValue;
        }
    }

    public static function isMenuEnabled(string $itemKey, ?string $groupKey = null, bool $default = true): bool
    {
        if ($groupKey !== null) {
            $groupVal = static::get("menu_group_{$groupKey}");
            if ($groupVal !== null && !filter_var($groupVal, FILTER_VALIDATE_BOOLEAN)) {
                return false;
            }
        }

        $itemVal = static::get("menu_item_{$itemKey}");
        if ($itemVal !== null) {
            return filter_var($itemVal, FILTER_VALIDATE_BOOLEAN);
        }

        return $default;
    }
}

