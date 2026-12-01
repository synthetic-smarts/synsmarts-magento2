<?php

declare(strict_types=1);

namespace Synsmarts\AwsCredentialsIsolation\Driver;

use Magento\AwsS3\Driver\AwsS3Factory;
use Magento\Framework\App\ObjectManager;
use Magento\RemoteStorage\Driver\RemoteDriverInterface;
use Psr\Log\LoggerInterface;

/**
 * The S3 driver factory on Magento releases before 2.4.7 (magento/module-aws-s3
 * before 100.4.5), declared as the preference for AwsS3Factory.
 *
 * Those releases have no cached credential provider: with no access keys
 * configured, createConfigured() builds every request's S3 client with no
 * credentials, and the SDK assumes the IRSA role through its own untimed STS
 * client, about 65 ms per request on a warm pod (synsmarts#5972).
 *
 * A preference, not a plugin: RemoteStorage builds AwsS3Factory while the
 * object manager is still constructing the config cache type (the filesystem
 * preference reaches DriverFactoryPool), and an interceptor there needs the
 * plugin list, which needs that same cache type.
 */
class PodLocalAwsS3Factory extends AwsS3Factory
{
    /**
     * Configured access keys are kept, as Magento keeps them.
     *
     * @inheritDoc
     */
    public function createConfigured(
        array $config,
        string $prefix,
        string $cacheAdapter = '',
        array $cacheConfig = []
    ): RemoteDriverInterface {
        return parent::createConfigured(
            PodLocalCredentialsConfig::apply($config, static function (): LoggerInterface {
                return ObjectManager::getInstance()->get(LoggerInterface::class);
            }),
            $prefix,
            $cacheAdapter,
            $cacheConfig
        );
    }
}
