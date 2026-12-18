<?php

namespace App\Support;

class Tenant
{
    protected static ?int $id = null;

    public static function id(): ?int
    {
        return static::$id;
    }

    public static function set(?int $id): void
    {
        static::$id = $id;
    }

    public static function forget(): void
    {
        static::$id = null;
    }

    public static function run(int $schoolId, callable $callback): mixed
    {
        $previous = static::$id;
        static::$id = $schoolId;

        try {
            return $callback();
        } finally {
            static::$id = $previous;
        }
    }
}