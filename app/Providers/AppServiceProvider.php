<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Acusa N+1 e atributos inexistentes durante o desenvolvimento.
        Model::shouldBeStrict(! $this->app->isProduction());

        JsonResource::withoutWrapping();

        Gate::define('admin', fn (User $user) => $user->isAdmin());

        RateLimiter::for('answers', fn (Request $request) => Limit::perMinute(60)->by($request->user()->id));
        RateLimiter::for('register', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
    }
}
