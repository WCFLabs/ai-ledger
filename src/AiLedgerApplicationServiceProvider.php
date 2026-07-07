<?php

namespace WCFLabs\AiLedger;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AiLedgerApplicationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->authorization();
    }

    protected function authorization(): void
    {
        $this->gate();

        AiLedger::auth(function ($request) {
            return Gate::check('viewAiLedger', [$request->user()]) || app()->environment('local');
        });
    }

    /**
     * Register the viewAiLedger gate.
     *
     * This gate determines who can access the AI Log dashboard in non-local environments.
     */
    protected function gate(): void
    {
        Gate::define('viewAiLedger', function ($user) {
            return in_array($user?->email, [
                //
            ]);
        });
    }

    public function register(): void {}
}
