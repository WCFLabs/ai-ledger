<?php

namespace WCFLabs\AiLedger\Tests;

use Orchestra\Testbench\TestCase as BaseTestCase;
use WCFLabs\AiLedger\AiLedgerServiceProvider;

class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            AiLedgerServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $connection = env('DB_CONNECTION', 'sqlite');
        $app['config']->set('database.default', $connection);

        if ($connection === 'sqlite') {
            $app['config']->set('database.connections.sqlite', [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ]);
        } else {
            $app['config']->set("database.connections.{$connection}", [
                'driver' => $connection,
                'host' => env('DB_HOST', '127.0.0.1'),
                'port' => (int) env('DB_PORT', $connection === 'mysql' ? 3306 : 5432),
                'database' => env('DB_DATABASE', 'ai_ledger_test'),
                'username' => env('DB_USERNAME', 'root'),
                'password' => env('DB_PASSWORD', ''),
                'charset' => 'utf8',
            ]);
        }

        $app['config']->set('ai-ledger.driver', 'database');
        $app['config']->set('ai-ledger.enabled', true);
        $app['config']->set('ai-ledger.recording', [
            'prompt_text' => true,
            'response_text' => true,
            'tool_arguments' => true,
            'tool_results' => true,
            'max_prompt_length' => null,
            'max_response_length' => null,
            'max_tool_result_length' => 5000,
            'instructions' => false,
            'messages' => false,
            'max_instructions_length' => null,
        ]);
        $app['config']->set('ai-ledger.pricing', [
            'anthropic' => [
                'claude-sonnet-4-6' => ['input' => 3.00, 'output' => 15.00, 'cache_write' => 3.75, 'cache_read' => 0.30],
                'claude-haiku-4-5' => ['input' => 1.00, 'output' => 5.00,  'cache_write' => 1.25, 'cache_read' => 0.10],
            ],
            'openai' => [
                'gpt-4o' => ['input' => 2.50, 'output' => 10.00, 'cache_read' => 1.25],
            ],
        ]);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }
}
