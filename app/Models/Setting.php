<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    /** Werte, die nur während withValues() gelten / Values that only apply during withValues() */
    private static array $overlay = [];

    public static function get(string $key, ?string $default = null): ?string
    {
        if (array_key_exists($key, self::$overlay)) {
            return self::$overlay[$key] ?? $default;
        }
        try {
            $row = static::find($key);
        } catch (\Throwable) {
            return $default; // z. B. vor der ersten Migration / e.g. before the first migration
        }

        return $row?->value ?? $default;
    }

    public static function set(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /**
     * Etwas mit Einstellungen ausführen, die (noch) nicht gespeichert sind —
     * z. B. das Verzeichnis fragen, ohne dabei die Datenbank zu sperren
     *
     * Run something with settings that are not saved (yet) — e.g. ask the
     * directory without locking the database meanwhile
     */
    public static function withValues(array $values, callable $callback): mixed
    {
        self::$overlay = $values;
        try {
            return $callback();
        } finally {
            self::$overlay = [];
        }
    }
}
