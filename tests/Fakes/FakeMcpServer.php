<?php

namespace WCFLabs\AiLedger\Tests\Fakes;

use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Contracts\Transport;

class FakeMcpServer extends Server
{
    protected array $tools = [FakeMcpServerToolInner::class];

    public function __construct(Transport $transport)
    {
        parent::__construct($transport);
    }
}
