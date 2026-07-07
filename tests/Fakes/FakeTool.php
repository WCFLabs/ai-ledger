<?php

namespace WCFLabs\AiLedger\Tests\Fakes;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class FakeTool implements Tool
{
    public function description(): Stringable|string
    {
        return 'Fake tool for testing';
    }

    public function handle(Request $request): Stringable|string
    {
        return 'fake result';
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
