<?php

namespace WCFLabs\AiLedger\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static void auth(\Closure $callback)
 * @method static bool check(\Illuminate\Http\Request $request)
 * @method static mixed withoutLogging(\Closure $callback)
 * @method static bool isLoggingDisabled()
 * @method static void tag(string ...$tags)
 * @method static string[] flushPendingTags()
 *
 * @see \WCFLabs\AiLedger\AiLedger
 */
final class AiLedger extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \WCFLabs\AiLedger\AiLedger::class;
    }
}
