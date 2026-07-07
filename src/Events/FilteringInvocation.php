<?php

namespace WCFLabs\AiLedger\Events;

final class FilteringInvocation
{
    public function __construct(
        public readonly string $invocationId,
        public readonly array $data,
    ) {}
}
