<?php

namespace Daworks\NcloudMailer;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

class NcloudMailerServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->app->make('swift.transport')->extend('ncloud', function (Application $app) {
            $config = $app['config']->get('services.ncloud', []);

            return new NcloudMailerDriver(
                $config['auth_key'] ?? '',
                $config['service_secret'] ?? ''
            );
        });
    }

    public function register(): void
    {
        //
    }
}
