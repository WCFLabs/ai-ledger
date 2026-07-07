<?php

namespace WCFLabs\AiLedger;

use Closure;
use Illuminate\Http\Request;

class AiLedger
{
    protected static ?Closure $authUsing = null;

    protected static bool $loggingDisabled = false;

    /** @var string[] */
    protected static array $pendingTags = [];

    public static function auth(Closure $callback): void
    {
        static::$authUsing = $callback;
    }

    public static function check(Request $request): bool
    {
        $callback = static::$authUsing ?? function () {
            return app()->environment('local');
        };

        return $callback($request);
    }

    public static function withoutLogging(Closure $callback): mixed
    {
        static::$loggingDisabled = true;

        try {
            return $callback();
        } finally {
            static::$loggingDisabled = false;
        }
    }

    public static function isLoggingDisabled(): bool
    {
        return static::$loggingDisabled;
    }

    public static function tag(string ...$tags): void
    {
        static::$pendingTags = array_merge(static::$pendingTags, $tags);
    }

    /** @return string[] */
    public static function flushPendingTags(): array
    {
        $tags = static::$pendingTags;
        static::$pendingTags = [];

        return $tags;
    }
}
