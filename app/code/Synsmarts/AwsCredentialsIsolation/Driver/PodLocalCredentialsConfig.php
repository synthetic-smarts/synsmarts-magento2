<?php

declare(strict_types=1);

namespace Synsmarts\AwsCredentialsIsolation\Driver;

use Psr\Log\LoggerInterface;

/**
 * Puts the pod's credential chain into an S3 client config that names no
 * access keys; a config with a key and a secret is returned unchanged.
 */
final class PodLocalCredentialsConfig
{
    /**
     * @param callable(): LoggerInterface $logger resolved only when the chain is used
     */
    public static function apply(array $config, callable $logger): array
    {
        $credentials = $config['credentials'] ?? null;
        $configured = is_array($credentials)
            && !empty($credentials['key'])
            && !empty($credentials['secret']);
        if (!$configured && ($credentials === null || is_array($credentials))) {
            $config['credentials'] = new PodLocalCredentialsArgument(
                PodLocalCredentials::provider($logger())
            );
        }

        return $config;
    }
}
