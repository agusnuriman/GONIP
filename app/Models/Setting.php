<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    use HasFactory;

    /**
     * Baca setting; kalau baris belum ada, fallback ke config/gonip.php lalu default.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $row = static::query()->where('key', $key)->first();
        if ($row === null) {
            return config('gonip.'.$key, $default);
        }

        return json_decode($row->value, true);
    }

    public static function put(string $key, mixed $value): self
    {
        return static::query()->updateOrCreate(['key' => $key], ['value' => json_encode($value)]);
    }
}
