<?php

namespace WCFLabs\AiLedger;

use Composer\InstalledVersions;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Laravel\Ai\Events\AgentFailedOver;
use Laravel\Ai\Events\AgentPrompted;
use Laravel\Ai\Events\AgentStreamed;
use Laravel\Ai\Events\InvokingTool;
use Laravel\Ai\Events\PromptingAgent;
use Laravel\Ai\Events\ProviderFailedOver;
use Laravel\Ai\Events\StreamingAgent;
use Laravel\Ai\Events\ToolInvoked;
use Laravel\Ai\Exceptions\AiException;
use Laravel\Mcp\Server\Methods\CallTool;
use WCFLabs\AiLedger\Console\Commands\ClearCommand;
use WCFLabs\AiLedger\Console\Commands\PruneCommand;
use WCFLabs\AiLedger\Console\Commands\StatusCommand;
use WCFLabs\AiLedger\Contracts\StorageDriver;
use WCFLabs\AiLedger\Drivers\DatabaseDriver;
use WCFLabs\AiLedger\Drivers\FileDriver;
use WCFLabs\AiLedger\Http\Middleware\Authorize;
use WCFLabs\AiLedger\Listeners\RecordAgentFailedOver;
use WCFLabs\AiLedger\Listeners\RecordAgentPrompted;
use WCFLabs\AiLedger\Listeners\RecordInvokingTool;
use WCFLabs\AiLedger\Listeners\RecordPromptingAgent;
use WCFLabs\AiLedger\Listeners\RecordToolInvoked;
use WCFLabs\AiLedger\Mcp\LoggingCallTool;

final class AiLedgerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/ai-ledger.php', 'ai-ledger');

        $this->app->singleton(AiLedger::class);

        $this->app->singleton(StorageDriver::class, function () {
            return match (config('ai-ledger.driver', 'database')) {
                'file' => new FileDriver(config('ai-ledger.drivers.file.path')),
                default => new DatabaseDriver(config('ai-ledger.drivers.database.connection')),
            };
        });
    }

    public function boot(): void
    {
        $this->registerPublishables();
        $this->registerCommands();
        $this->registerScheduling();

        if (! config('ai-ledger.enabled', true)) {
            return;
        }

        $this->registerEventListeners();
        $this->registerExceptionHandler();
        $this->registerQueueFailureHandler();
        $this->registerDashboardRoutes();
        $this->registerMcpIntegration();
    }

    private function registerPublishables(): void
    {
        $this->publishes([
            __DIR__.'/../config/ai-ledger.php' => config_path('ai-ledger.php'),
        ], 'ai-ledger-config');

        $this->publishes([
            __DIR__.'/AiLedgerApplicationServiceProvider.php' => app_path('Providers/AiLedgerApplicationServiceProvider.php'),
        ], 'ai-ledger-provider');

        $this->publishesMigrations([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'ai-ledger-migrations');
    }

    private function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                PruneCommand::class,
                ClearCommand::class,
                StatusCommand::class,
            ]);
        }
    }

    private function registerScheduling(): void
    {
        if (! config('ai-ledger.pruning.enabled', true)) {
            return;
        }

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->command('ai-ledger:prune')->daily();
        });
    }

    private function registerEventListeners(): void
    {
        Event::listen(PromptingAgent::class, RecordPromptingAgent::class);
        Event::listen(StreamingAgent::class, RecordPromptingAgent::class);
        Event::listen(AgentPrompted::class, RecordAgentPrompted::class);
        Event::listen(AgentStreamed::class, RecordAgentPrompted::class);
        Event::listen(InvokingTool::class, RecordInvokingTool::class);
        Event::listen(ToolInvoked::class, RecordToolInvoked::class);
        Event::listen(AgentFailedOver::class, RecordAgentFailedOver::class);
        Event::listen(ProviderFailedOver::class, RecordAgentFailedOver::class);
    }

    private function registerExceptionHandler(): void
    {
        $this->callAfterResolving(ExceptionHandler::class, function (ExceptionHandler $handler) {
            $handler->reportable(function (AiException $e) {
                $invocationId = RecordPromptingAgent::$currentInvocationId;

                if ($invocationId) {
                    app(StorageDriver::class)->recordInvocationFailed(
                        $invocationId,
                        get_class($e).': '.$e->getMessage()
                    );

                    RecordPromptingAgent::$currentInvocationId = null;
                }
            });
        });
    }

    private function registerQueueFailureHandler(): void
    {
        Event::listen(JobFailed::class, function (JobFailed $event) {
            $invocationId = RecordPromptingAgent::$currentInvocationId;

            if ($invocationId) {
                app(StorageDriver::class)->recordInvocationFailed(
                    $invocationId,
                    'Job failed: '.$event->exception->getMessage()
                );

                RecordPromptingAgent::$currentInvocationId = null;
            }
        });
    }

    private function registerDashboardRoutes(): void
    {
        if (! config('ai-ledger.dashboard.enabled', true)) {
            return;
        }

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'ai-ledger');

        Route::middleware(array_merge(
            config('ai-ledger.dashboard.middleware', ['web']),
            [Authorize::class]
        ))
            ->prefix(config('ai-ledger.dashboard.path', 'ai-ledger'))
            ->name('ai-ledger.')
            ->group(__DIR__.'/../routes/web.php');
    }

    private function registerMcpIntegration(): void
    {
        // laravel/mcp is optional. The tool-call logging hooks into internals that were
        // reorganised in 0.7.1, so only activate for the supported version (>= 0.8.2) to
        // avoid a fatal error against incompatible installations.
        if (! InstalledVersions::isInstalled('laravel/mcp')
            || version_compare((string) InstalledVersions::getVersion('laravel/mcp'), '0.8.2', '<')) {
            return;
        }

        $this->app->bind(CallTool::class, LoggingCallTool::class);
    }
}
