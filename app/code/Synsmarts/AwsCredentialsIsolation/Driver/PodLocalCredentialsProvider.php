<?php

declare(strict_types=1);

namespace Synsmarts\AwsCredentialsIsolation\Driver;

use Magento\AwsS3\Driver\CachedCredentialsProvider;
use Psr\Log\LoggerInterface;

/**
 * Replaces Magento's cached S3 credential provider (2.4.7+) with the pod's
 * own chain, so temporary AWS credentials stay inside the current pod.
 *
 * Magento's parent provider stores credentials under one fixed key in the
 * shared Magento cache. That is unsafe when workloads with different IRSA
 * identities share the cache backend: whichever workload writes the key first
 * determines every workload's AWS identity. PodLocalCredentials keeps them in
 * a pod-local file cache behind a bounded STS client.
 */
class PodLocalCredentialsProvider extends CachedCredentialsProvider
{
    /** @var LoggerInterface */
    private $logger;

    /**
     * Deliberately do not construct the parent's shared Magento cache adapter.
     */
    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    /**
     * @return callable
     */
    public function get()
    {
        return PodLocalCredentials::provider($this->logger);
    }
}
