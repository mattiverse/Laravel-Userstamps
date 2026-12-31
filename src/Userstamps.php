<?php

namespace Mattiverse\Userstamps;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;

class Userstamps
{
    public const USER_ID_CONTEXT_KEY = 'userstamps_user_id';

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
        $userId = is_null(static::$resolveUsingCallback) ? Auth::id() : (static::$resolveUsingCallback)();

        if (! is_null($userId)) {
            return $userId;
        }

        $encodedUserId = Context::getHidden(self::USER_ID_CONTEXT_KEY);

        return is_null($encodedUserId) ? null : unserialize(base64_decode($encodedUserId));
    }

    public static function getUserModel(): string
    {
        return static::$userModel ?? config('auth.providers.users.model');
    }
}
