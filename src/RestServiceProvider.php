<?php

namespace MorningMedley\Rest;

use Illuminate\Support\ServiceProvider;
use MorningMedley\Facades\Rest as RestFacade;
use MorningMedley\Rest\Console\RestCacheCommand;
use MorningMedley\Rest\Console\RestClearCommand;
use MorningMedley\Rest\Console\RestMakeCommand;

class RestServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(__DIR__ . "/config/config.php", 'rest');
        RestFacade::setFacadeApplication($this->app);
        $this->app->singleton(RestManager::class);
    }

    public function boot()
    {
        $this->app->booted($this->bootRestManager(...));

        if ($this->app->runningInConsole()) {
            $this->optimizes(
                optimize: 'rest:cache',
                clear: 'rest:clear',
            );
        }

        $this->commands([
            RestMakeCommand::class,
            RestCacheCommand::class,
            RestClearCommand::class,
        ]);
    }

    public function bootRestManager()
    {
        RestFacade::locate();
        \add_action('rest_api_init', function () {
            RestFacade::load();
        });
    }
}
