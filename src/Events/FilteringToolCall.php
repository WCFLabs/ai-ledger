<?php

namespace WCFLabs\AiLedger\Events;

class FilteringToolCall
{
    public function __construct(
        public readonly ?string $invocationId,
        public readonly string $toolInvocationId,
        public readonly array $data,
    ) {}
}
