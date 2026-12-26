<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $primaryKey = 'kunci';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['nilai' => 'array'];
    }

    public static function semua(): array
    {
        if (! app()->bound('cms.pengaturan')) {
            $isi = Cache::rememberForever('cms.pengaturan', fn () => static::all()->pluck('nilai', 'kunci')->all());
            app()->instance('cms.pengaturan', array_merge(config('cms.pengaturan'), $isi));
        }

        return app('cms.pengaturan');
    }

    public static function ambil(string $kunci): mixed
    {
        return static::semua()[$kunci] ?? null;
    }

    public static function simpan(array $isi): void
    {
        foreach ($isi as $kunci => $nilai) {
            static::updateOrCreate(['kunci' => $kunci], ['nilai' => $nilai]);
        }
        static::segarkan();
    }

    public static function segarkan(): void
    {
        Cache::forget('cms.pengaturan');
        app()->forgetInstance('cms.pengaturan');
    }
}
