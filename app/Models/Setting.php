<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    protected $guarded = [];

    public const DEFAULTS = [
        'org_name' => 'Carolina Conference of Seventh-day Adventists',
        'schedule_title' => '{year} Friday Sunset & Sabbath Offering Schedule',
    ];

    public static function get(string $key): string
    {
        return static::query()->whereKey($key)->value('value') ?? (self::DEFAULTS[$key] ?? '');
    }

    public static function put(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
