<?php

namespace WCFLabs\AiLedger\Events;

final class FilteringToolCall
{
    public function __construct(
        public readonly ?string $invocationId,
        public readonly string $toolInvocationId,
        public readonly array $data,
    ) {}
}
