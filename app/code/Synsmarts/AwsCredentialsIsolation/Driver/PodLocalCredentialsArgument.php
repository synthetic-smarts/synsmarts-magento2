<?php

declare(strict_types=1);

namespace Synsmarts\AwsCredentialsIsolation\Driver;

use Aws\Credentials\CredentialsInterface;

/**
 * The S3 client's `credentials` argument on Magento releases before 2.4.7.
 *
 * Their AwsS3Factory::createConfigured() keeps `credentials` only when
 * `$config['credentials']['key']` and `['secret']` read non-empty, and
 * otherwise drops it, so the SDK falls back to its default chain and assumes
 * the IRSA role through an untimed STS call on every request. The AWS SDK
 * takes a callable `credentials` value as its credential provider. This
 * argument is both: invoking it returns the pod's provider promise, and its
 * array offsets read the credentials that provider resolves.
 */
final class PodLocalCredentialsArgument implements \ArrayAccess
{
    private const OFFSETS = ['key', 'secret', 'token', 'expires'];

    /** @var callable */
    private $provider;

    /** @var CredentialsInterface|null */
    private $resolved;

    public function __construct(callable $provider)
    {
        $this->provider = $provider;
    }

    /**
     * @return \GuzzleHttp\Promise\PromiseInterface
     */
    public function __invoke()
    {
        return ($this->provider)();
    }

    public function offsetExists($offset): bool
    {
        return in_array($offset, self::OFFSETS, true);
    }

    /**
     * @return string|int|null
     */
    #[\ReturnTypeWillChange]
    public function offsetGet($offset)
    {
        if (!$this->offsetExists($offset)) {
            return null;
        }
        if ($this->resolved === null) {
            $this->resolved = ($this->provider)()->wait();
        }
        switch ($offset) {
            case 'key':
                return $this->resolved->getAccessKeyId();
            case 'secret':
                return $this->resolved->getSecretKey();
            case 'token':
                return $this->resolved->getSecurityToken();
            default:
                return $this->resolved->getExpiration();
        }
    }

    public function offsetSet($offset, $value): void
    {
        throw new \LogicException('pod-local AWS credentials are read-only');
    }

    public function offsetUnset($offset): void
    {
        throw new \LogicException('pod-local AWS credentials are read-only');
    }
}
