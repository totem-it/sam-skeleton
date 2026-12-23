<?php

declare(strict_types=1);

namespace Totem\SamSkeleton;

use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Support\ServiceProvider;
use Laravel\Horizon\Events\JobDeleted;
use Totem\SamSkeleton\AutoUpdate\UpdateNoticeCommand;
use Totem\SamSkeleton\Cache\QueryCache;
use Totem\SamSkeleton\ExceptionHandler\ApiExceptions;
use Totem\SamSkeleton\Middleware\ForceJsonMiddleware;
use Totem\SamSkeleton\Webhook\Webhook;

class SamSkeletonServiceProvider extends ServiceProvider
{
    use ContainerServices;

    public function boot(): void
    {
        $this->router()->prependMiddlewareToGroup('api', ForceJsonMiddleware::class);

        $this->events()->listen(JobDeleted::class, Webhook::class);

        $this->commands([
            UpdateNoticeCommand::class,
        ]);
    }

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/app.php', 'app');

        $this->app->scoped(QueryCache::class);

        $this->app->afterResolving(
            Handler::class,
            static fn (Handler $handler) => ApiExceptions::register(new Exceptions($handler)),
        );
    }
}
