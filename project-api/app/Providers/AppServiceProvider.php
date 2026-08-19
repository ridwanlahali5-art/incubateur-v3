<?php

namespace App\Providers;

use App\Models\Conversation;
use App\Models\Project;
use App\Policies\ConversationPolicy;
use App\Policies\ProjectPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Conversation::class, ConversationPolicy::class);
        Gate::policy(Project::class, ProjectPolicy::class);

        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(5)
            ->by($request->ip() . '|' . (string) $request->input('email')));
    }
}
