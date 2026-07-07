<?php

namespace WCFLabs\AiLedger\Tests\Fakes;

use Laravel\Mcp\Server\Tool;

class FakeMcpServerToolInner extends Tool
{
    protected string $name = 'fake_mcp_tool';

    protected string $description = 'A fake MCP server tool for testing';

    public function handle(): string
    {
        return 'mcp result';
    }
}
