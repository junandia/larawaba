<?php

namespace Junandia\Larawaba;

use Illuminate\Support\ServiceProvider;

class LarawabaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/whatsapp.php', 'whatsapp');

        // Mendaftarkan class utama ke container
        $this->app->singleton(WhatsAppClient::class, function ($app) {
            $config = $app->make('config');

            return new WhatsAppClient(
                $config->get('whatsapp.api_token'),
                $config->get('whatsapp.phone_number_id'),
                $config->get('whatsapp.version'),
                (int) ($config->get('whatsapp.timeout') ?: 30)
            );
        });
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/api.php');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/whatsapp.php' => config_path('whatsapp.php'),
            ], 'larawaba-config');
        }
    }
}
