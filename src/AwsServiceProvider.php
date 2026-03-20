<?php namespace Aws\Laravel;

use Aws\Psr16CacheAdapter;
use Aws\Sdk;
use Illuminate\Foundation\Application as LaravelApplication;
use Illuminate\Support\Arr;
use Illuminate\Support\ServiceProvider;
use Laravel\Lumen\Application as LumenApplication;

/**
 * AWS SDK for PHP service provider for Laravel applications
 */
class AwsServiceProvider extends ServiceProvider
{
    const VERSION = '3.7.0';

    /**
     * Indicates if loading of the provider is deferred.
     *
     * @var bool
     */
    protected $defer = true;

    /**
     * Bootstrap the configuration
     *
     * @return void
     */
    public function boot()
    {
        if ($this->app instanceof LaravelApplication && $this->app->runningInConsole()) {
            $this->publishes(
                [__DIR__.'/../config/aws_publish.php' => config_path('aws.php')],
                'aws-config'
            );
        } elseif ($this->app instanceof LumenApplication) {
            $this->app->configure('aws');
        }
    }

    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/aws_default.php',
            'aws'
        );

        $this->app->singleton('aws', function ($app) {
            $config = $app->make('config')->get('aws');

            $cacheStore = Arr::pull($config, 'credential_cache');
            if ($cacheStore && $this->shouldCacheCredentials($config)) {
                $cache = $app->make('cache')->store($cacheStore);
                $config['credentials'] = new Psr16CacheAdapter($cache);
            }

            return new Sdk($config);
        });

        $this->app->alias('aws', 'Aws\Sdk');
    }

    /**
     * Determine if credential caching should be applied.
     *
     * Caching is only useful when credentials are resolved dynamically
     * (e.g., from IAM roles). When static credentials or a custom
     * provider are configured, caching is skipped.
     *
     * @param array $config
     * @return bool
     */
    private function shouldCacheCredentials(array $config): bool
    {
        if (!isset($config['credentials'])) {
            return true;
        }

        // Static credentials with actual values: nothing to cache
        if (is_array($config['credentials'])) {
            $key = $config['credentials']['key'] ?? '';
            $secret = $config['credentials']['secret'] ?? '';
            return empty($key) && empty($secret);
        }

        // Callable (custom provider) or CredentialsInterface: user has
        // already configured credentials, don't override
        return false;
    }

    /**
     * Get the services provided by the provider.
     *
     * @return array
     */
    public function provides()
    {
        return ['aws', 'Aws\Sdk'];
    }

}
