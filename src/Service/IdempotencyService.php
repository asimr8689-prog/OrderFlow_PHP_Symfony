<?php

namespace App\Service;

use Psr\Cache\CacheItemPoolInterface;

/**
 * Generic idempotent-processing guard for background job consumers
 * (Symfony Messenger handlers). Backed by Redis (framework cache pool) so
 * duplicate messages - whether redelivered by the broker or retried after
 * a transient failure - are only ever processed once.
 */
class IdempotencyService
{
    private const TTL_SECONDS = 86400;

    public function __construct(private readonly CacheItemPoolInterface $cache)
    {
    }

    public function isAlreadyProcessed(string $key): bool
    {
        $item = $this->cache->getItem($this->normalizeKey($key));

        return $item->isHit();
    }

    public function markProcessed(string $key): void
    {
        $item = $this->cache->getItem($this->normalizeKey($key));
        $item->set(true);
        $item->expiresAfter(self::TTL_SECONDS);
        $this->cache->save($item);
    }

    /**
     * Runs $callback exactly once for a given key. If the key was already
     * processed, returns false immediately without invoking the callback.
     */
    public function once(string $key, callable $callback): bool
    {
        if ($this->isAlreadyProcessed($key)) {
            return false;
        }
        $callback();
        $this->markProcessed($key);

        return true;
    }

    private function normalizeKey(string $key): string
    {
        return 'idempotency_'.preg_replace('/[^A-Za-z0-9_.]/', '_', $key);
    }
}
