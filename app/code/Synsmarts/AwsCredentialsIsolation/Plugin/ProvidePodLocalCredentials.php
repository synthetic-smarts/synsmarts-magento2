<?php

declare(strict_types=1);

namespace Synsmarts\AwsCredentialsIsolation\Plugin;

use Magento\AwsS3\Driver\AwsS3Factory;
use Psr\Log\LoggerInterface;
use Synsmarts\AwsCredentialsIsolation\Driver\PodLocalCredentials;
use Synsmarts\AwsCredentialsIsolation\Driver\PodLocalCredentialsArgument;

/**
 * Gives the S3 driver the pod's cached, time-bounded credential chain on
 * Magento releases before 2.4.7 (magento/module-aws-s3 before 100.4.5).
 *
 * Those releases have no cached credential provider: with no access keys
 * configured, createConfigured() builds every request's S3 client with no
 * credentials, and the SDK assumes the IRSA role through its own untimed STS
 * client, about 65 ms per request on a warm pod (synsmarts#5972). The build
 * declares this plugin only on those releases; 2.4.7 and later replace the
 * cached provider through PodLocalCredentialsProvider instead.
 */
class ProvidePodLocalCredentials
{
    /** @var LoggerInterface */
    private $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    /**
     * Configured access keys are kept, as Magento keeps them.
     *
     * @return array
     */
    public function beforeCreateConfigured(
        AwsS3Factory $subject,
        array $config,
        string $prefix,
        string $cacheAdapter = '',
        array $cacheConfig = []
    ) {
        $credentials = $config['credentials'] ?? null;
        $configured = is_array($credentials)
            && !empty($credentials['key'])
            && !empty($credentials['secret']);
        if (!$configured && ($credentials === null || is_array($credentials))) {
            $config['credentials'] = new PodLocalCredentialsArgument(
                PodLocalCredentials::provider($this->logger)
            );
        }

        return [$config, $prefix, $cacheAdapter, $cacheConfig];
    }
}
