<?php

use Laravel\Ai\Responses\Data\Usage;
use WCFLabs\AiLedger\Cost\CostCalculator;

it('calculates cost for a known model', function () {
    $usage = new Usage(promptTokens: 1_000_000, completionTokens: 500_000);

    $cost = CostCalculator::calculate('anthropic', 'claude-sonnet-4-6', $usage);

    // 1M input * $3.00 + 0.5M output * $15.00 = 3.00 + 7.50 = $10.50
    expect($cost)->toBe(10.5);
});

it('calculates cost including cache tokens', function () {
    $usage = new Usage(
        promptTokens: 1_000_000,
        completionTokens: 0,
        cacheWriteInputTokens: 500_000,
        cacheReadInputTokens: 2_000_000,
    );

    $cost = CostCalculator::calculate('anthropic', 'claude-sonnet-4-6', $usage);

    // 1M input * $3.00 = 3.00
    // 0.5M cache_write * $3.75 = 1.875
    // 2M cache_read * $0.30 = 0.60
    // total = 5.475
    expect($cost)->toBe(5.475);
});

it('resolves cost for model with ISO date suffix (gpt-5.4-2026-03-05)', function () {
    $usage = new Usage(promptTokens: 1_000_000, completionTokens: 1_000_000);

    $cost = CostCalculator::calculate('openai', 'gpt-4o-2024-05-13', $usage);

    // 1M input * $2.50 + 1M output * $10.00 = $12.50
    expect($cost)->toBe(12.5);
});

it('resolves cost for model with compact date suffix (claude-haiku-4-5-20251001)', function () {
    $usage = new Usage(promptTokens: 1_000_000, completionTokens: 1_000_000);

    $cost = CostCalculator::calculate('anthropic', 'claude-haiku-4-5-20251001', $usage);

    // 1M input * $1.00 + 1M output * $5.00 = $6.00
    expect($cost)->toBe(6.0);
});

it('returns null for unknown model', function () {
    $usage = new Usage(promptTokens: 1000, completionTokens: 500);

    $cost = CostCalculator::calculate('anthropic', 'unknown-model-xyz', $usage);

    expect($cost)->toBeNull();
});

it('returns null for unknown provider', function () {
    $usage = new Usage(promptTokens: 1000, completionTokens: 500);

    $cost = CostCalculator::calculate('unknown_provider', 'gpt-4o', $usage);

    expect($cost)->toBeNull();
});

it('returns zero cost for zero tokens', function () {
    $usage = new Usage;

    $cost = CostCalculator::calculate('openai', 'gpt-4o', $usage);

    expect($cost)->toBe(0.0);
});

it('rounds to 8 decimal places', function () {
    $usage = new Usage(promptTokens: 1, completionTokens: 1);

    $cost = CostCalculator::calculate('openai', 'gpt-4o', $usage);

    // 1/1_000_000 * 2.50 + 1/1_000_000 * 10.00 = very small number
    expect($cost)->not->toBeNull();
    expect(strlen((string) $cost))->toBeLessThanOrEqual(12);
});
