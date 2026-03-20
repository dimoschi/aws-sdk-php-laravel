<?php

use Aws\Laravel\AwsServiceProvider;

return [

    /*
    |--------------------------------------------------------------------------
    | AWS SDK Configuration
    |--------------------------------------------------------------------------
    |
    | The configuration options set in this file will be passed directly to the
    | `Aws\Sdk` object, from which all client objects are created. This file
    | is published to the application config directory for modification by the
    | user. The full set of possible options are documented at:
    | http://docs.aws.amazon.com/aws-sdk-php/v3/guide/guide/configuration.html
    |
    */
    'credentials' => [
        'key'    => env('AWS_ACCESS_KEY_ID', ''),
        'secret' => env('AWS_SECRET_ACCESS_KEY', ''),
    ],
    'region' => env('AWS_REGION', 'us-east-1'),
    'version' => 'latest',
    'ua_append' => [
        'L5MOD/' . AwsServiceProvider::VERSION,
    ],

    /*
    |--------------------------------------------------------------------------
    | Credential Cache Store
    |--------------------------------------------------------------------------
    |
    | When using IAM roles (e.g., IRSA, EKS Pod Identity, EC2 instance
    | profiles), the SDK resolves credentials via network calls (STS, IMDS)
    | on every PHP-FPM request. Set this to a Laravel cache store name to
    | cache resolved credentials across requests.
    |
    | Recommended: 'apc' (APCu) for security -- credentials stay in process
    | memory, not on disk or network-accessible stores.
    |
    | This setting is ignored when static credentials (key/secret) are
    | provided above. Remove or empty the credentials array to use
    | IAM role-based auth with caching.
    |
    | Supported: Any Laravel cache store ('apc', 'file', 'redis', etc.)
    | Avoid: 'database', 'dynamodb' (circular dependency risk)
    |
    */
    'credential_cache' => env('AWS_CREDENTIAL_CACHE', null),
];
