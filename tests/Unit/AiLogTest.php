<?php

use Illuminate\Http\Request;
use WCFLabs\AiLedger\AiLedger;

beforeEach(function () {
    $reset = function (string $property, mixed $value): void {
        $prop = new ReflectionProperty(AiLedger::class, $property);
        $prop->setValue(null, $value);
    };

    $reset('authUsing', null);
    $reset('loggingDisabled', false);
    $reset('pendingTags', []);
});

it('returns false for check() in non-local environment', function () {
    // Testbench default environment is 'testing'
    expect(AiLedger::check(Request::create('/')))->toBeFalse();
});

it('uses custom auth callback for check()', function () {
    AiLedger::auth(fn () => true);

    expect(AiLedger::check(Request::create('/')))->toBeTrue();
});

it('passes the request to the custom auth callback', function () {
    $received = null;
    AiLedger::auth(function (Request $request) use (&$received) {
        $received = $request;

        return true;
    });

    $request = Request::create('/ai-log');
    AiLedger::check($request);

    expect($received)->toBe($request);
});

it('disables logging inside withoutLogging()', function () {
    $checked = false;

    AiLedger::withoutLogging(function () use (&$checked) {
        $checked = AiLedger::isLoggingDisabled();
    });

    expect($checked)->toBeTrue();
});

it('re-enables logging after withoutLogging()', function () {
    AiLedger::withoutLogging(fn () => null);

    expect(AiLedger::isLoggingDisabled())->toBeFalse();
});

it('re-enables logging even if withoutLogging() closure throws', function () {
    try {
        AiLedger::withoutLogging(fn () => throw new RuntimeException('fail'));
    } catch (RuntimeException) {
    }

    expect(AiLedger::isLoggingDisabled())->toBeFalse();
});

it('returns the closure return value from withoutLogging()', function () {
    $result = AiLedger::withoutLogging(fn () => 42);

    expect($result)->toBe(42);
});

it('accumulates tags with tag()', function () {
    AiLedger::tag('foo', 'bar');
    AiLedger::tag('baz');

    expect(AiLedger::flushPendingTags())->toBe(['foo', 'bar', 'baz']);
});

it('clears pending tags after flushPendingTags()', function () {
    AiLedger::tag('foo');
    AiLedger::flushPendingTags();

    expect(AiLedger::flushPendingTags())->toBe([]);
});
