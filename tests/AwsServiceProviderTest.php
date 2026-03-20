<?php namespace Aws\Laravel\Test;

use Aws\Laravel\AwsFacade as AWS;
use Aws\Laravel\AwsServiceProvider;
use Illuminate\Container\Container;
use Yoast\PHPUnitPolyfills\TestCases\TestCase;

abstract class AwsServiceProviderTest extends TestCase
{

    public function testFacadeCanBeResolvedToServiceInstance()
    {
        $app = $this->setupApplication();
        $this->setupServiceProvider($app);

        // Mount facades
        AWS::setFacadeApplication($app);

        // Get an instance of a client (S3) via the facade.
        $s3 = AWS::createClient('S3');
        $this->assertInstanceOf('Aws\S3\S3Client', $s3);
    }

    public function testRegisterAwsServiceProviderWithPackageConfigAndEnv()
    {
        $app = $this->setupApplication();
        $this->setupServiceProvider($app);

        // Get an instance of a client (S3).
        /** @var $s3 \Aws\S3\S3Client */
        $s3 = $app['aws']->createClient('S3');
        $this->assertInstanceOf('Aws\S3\S3Client', $s3);

        // Verify that the client received the credentials from the package config.
        /** @var \Aws\Credentials\CredentialsInterface $credentials */
        $credentials = $s3->getCredentials()->wait();
        $this->assertEquals('foo', $credentials->getAccessKeyId());
        $this->assertEquals('bar', $credentials->getSecretKey());
        $this->assertEquals('baz', $s3->getRegion());
    }

    public function testServiceNameIsProvided()
    {
        $app = $this->setupApplication();
        $provider = $this->setupServiceProvider($app);
        $this->assertContains('aws', $provider->provides());
    }

    public function testVersionInformationIsProvidedToSdkUserAgent()
    {
        $app = $this->setupApplication();
        $this->setupServiceProvider($app);
        $config = $app['config']->get('aws');

        $this->assertArrayHasKey('ua_append', $config);
        $this->assertIsArray($config['ua_append']);
        $this->assertNotEmpty($config['ua_append']);
        $this->assertNotEmpty(array_filter($config['ua_append'], function ($ua) {
            return false !== strpos($ua, AwsServiceProvider::VERSION);
        }));
    }

    public function testCredentialCacheWiresPsr16Adapter()
    {
        $app = $this->setupApplication();

        // Remove static credentials so caching applies
        $app->make('config')->set('aws.credentials', null);
        $app->make('config')->set('aws.credential_cache', 'array');

        // Register cache manager with an array store
        $app->make('config')->set('cache.stores.array', ['driver' => 'array']);
        $app->make('config')->set('cache.default', 'array');
        $app->singleton('cache', function ($app) {
            return new \Illuminate\Cache\CacheManager($app);
        });
        $app->singleton('cache.store', function ($app) {
            return $app['cache']->driver();
        });

        $this->setupServiceProvider($app);

        // Resolve the SDK singleton to trigger the closure.
        // If credential_cache leaked into SDK config, the SDK constructor
        // would throw an InvalidArgumentException for the unknown option.
        $sdk = $app['aws'];
        $this->assertInstanceOf('Aws\Sdk', $sdk);
    }

    public function testCredentialCacheIsSkippedWithStaticCredentials()
    {
        $app = $this->setupApplication();

        // Configure BOTH credential_cache AND static credentials
        $app->make('config')->set('aws.credential_cache', 'array');
        $app->make('config')->set('aws.credentials', [
            'key' => 'my-key',
            'secret' => 'my-secret',
        ]);

        $this->setupServiceProvider($app);

        // Static credentials should be used as-is
        $s3 = $app['aws']->createClient('S3');
        $credentials = $s3->getCredentials()->wait();
        $this->assertEquals('my-key', $credentials->getAccessKeyId());
        $this->assertEquals('my-secret', $credentials->getSecretKey());
    }

    public function testCredentialCacheAppliesWhenCredentialsAreEmpty()
    {
        $app = $this->setupApplication();

        // Empty key/secret (the default in aws_publish.php)
        $app->make('config')->set('aws.credentials', [
            'key' => '',
            'secret' => '',
        ]);
        $app->make('config')->set('aws.credential_cache', 'array');

        // Register cache manager
        $app->make('config')->set('cache.stores.array', ['driver' => 'array']);
        $app->make('config')->set('cache.default', 'array');
        $app->singleton('cache', function ($app) {
            return new \Illuminate\Cache\CacheManager($app);
        });
        $app->singleton('cache.store', function ($app) {
            return $app['cache']->driver();
        });

        $this->setupServiceProvider($app);

        // Should resolve without error (credential_cache was extracted,
        // Psr16CacheAdapter was set as credentials)
        $sdk = $app['aws'];
        $this->assertInstanceOf('Aws\Sdk', $sdk);
    }

    /**
     * @return Container
     */
    abstract protected function setupApplication();

    /**
     * @param Container $app
     *
     * @return AwsServiceProvider
     */
    private function setupServiceProvider(Container $app)
    {
        // Create and register the provider.
        $provider = new AwsServiceProvider($app);
        $app->register($provider);
        $provider->boot();

        return $provider;
    }
}
