<?php

namespace WCFLabs\AiLedger\Cost;

use Laravel\Ai\Responses\Data\Usage;

final class CostCalculator
{
    public static function calculate(string $provider, string $model, Usage $usage): ?float
    {
        $pricing = config("ai-ledger.pricing.{$provider}.{$model}")
            ?? config("ai-ledger.pricing.{$provider}.".preg_replace('/-\d{4}-\d{2}-\d{2}$|-\d{8}$/', '', $model));

        if (! $pricing) {
            return null;
        }

        return round(
            ($usage->promptTokens / 1_000_000) * ($pricing['input'] ?? 0)
            + ($usage->completionTokens / 1_000_000) * ($pricing['output'] ?? 0)
            + ($usage->cacheWriteInputTokens / 1_000_000) * ($pricing['cache_write'] ?? 0)
            + ($usage->cacheReadInputTokens / 1_000_000) * ($pricing['cache_read'] ?? 0),
            8
        );
    }
}
