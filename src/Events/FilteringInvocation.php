<?php

namespace WCFLabs\AiLedger\Events;

class FilteringInvocation
{
    public function __construct(
        public readonly string $invocationId,
        public readonly array $data,
    ) {}
}
