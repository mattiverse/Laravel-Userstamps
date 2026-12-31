<?php

namespace Mattiverse\Userstamps;

use Illuminate\Support\Facades\Auth;

class Userstamps
{
    /**
     * @var callable|null
     */
    protected static $resolveUsingCallback = null;

    protected static ?string $userModel = null;

    protected static bool $userstamping = true;

    public static function resolveUsing(?callable $callback): void
    {
        static::$resolveUsingCallback = $callback;
    }

    public static function useUserModel(?string $userModel): void
    {
        static::$userModel = $userModel;
    }

    public static function withoutUserstamping(callable $callback): mixed
    {
        $wasUserstamping = static::$userstamping;

        static::$userstamping = false;

        try {
            return $callback();
        } finally {
            static::$userstamping = $wasUserstamping;
        }
    }

    public static function isUserstamping(): bool
    {
        return static::$userstamping;
    }

    public static function getUserId(): mixed
    {
        return is_null(static::$resolveUsingCallback) ? Auth::id() : (static::$resolveUsingCallback)();
    }

    public static function getUserModel(): string
    {
        return static::$userModel ?? config('auth.providers.users.model');
    }
}
