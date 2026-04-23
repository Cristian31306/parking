<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;
class Setting extends Model
{
    use HasFactory;

    protected $fillable = ['key', 'value'];

    /**
     * Obtiene todos los ajustes usando caché.
     */
    public static function getAllCached()
    {
        return \Illuminate\Support\Facades\Cache::remember("settings_local", 3600, function () {
            return self::all()->pluck('value', 'key');
        });
    }

    /**
     * Limpia la caché al guardar cambios.
     */
    protected static function booted()
    {
        static::saved(function ($setting) {
            \Illuminate\Support\Facades\Cache::forget("settings_local");
        });

        static::deleted(function ($setting) {
            \Illuminate\Support\Facades\Cache::forget("settings_local");
        });
    }
}
