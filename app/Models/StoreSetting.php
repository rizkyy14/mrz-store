<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class StoreSetting extends Model
{
    protected $table = 'store_settings';

    protected $fillable = [
        'key',
        'value',
    ];

    public static function allCached(): array
    {
        return Cache::remember('mrz_store_settings', 60, function (): array {
            if (! Schema::hasTable('store_settings')) {
                return [];
            }

            return static::query()
                ->pluck('value', 'key')
                ->all();
        });
    }

    public static function getValue(string $key, ?string $default = null): ?string
    {
        $all = static::allCached();
        $val = $all[$key] ?? null;

        return ($val !== null && $val !== '') ? $val : $default;
    }

    public static function setValue(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );

        Cache::forget('mrz_store_settings');
    }
}