<?php

namespace App\Service;

use App\Domain\DatasetProviderInterface;
use App\Domain\ValueObject\DatasetResult;
use App\Infrastructure\SleepyDatasetProvider;
use DateTimeImmutable;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\Lock\LockFactory;

class DatasetService implements HugeDatasetServiceInterface
{
    public const CACHE_KEY = 'dataset_v1';

    public function __construct(
        private readonly CacheItemPoolInterface $cachePool,
        private readonly LockFactory $lockFactory,
        private readonly SystemSleeperService $sleeper,
        private readonly int $freshTtl,
        private readonly int $staleTtl,
        private readonly bool $sleepEnabled
    ) {}

    public function getDataset(): DatasetResult
    {
        $provider = $this->provider();
        $lock = $this->lockFactory->createLock('dataset_refresh', $this->staleTtl);
        $now  = new DateTimeImmutable();

        $item = $this->cachePool->getItem(self::CACHE_KEY);

        if ($item->isHit()) {
            $data = $item->get();
            $isFresh = $now->getTimestamp() <= $data['fresh_until'];

            if ($isFresh) {
                return new DatasetResult($data['payload'], 200, ['X-Cache-Status' => 'HIT']);
            }

            if ($lock->acquire(false)) {
                try {
                    $payload = $provider->fetch();
                    $this->store($payload, $now);
                    return new DatasetResult($payload, 200, ['X-Cache-Status' => 'REFRESHED']);
                } finally {
                    $lock->release();
                }
            }

            return new DatasetResult($data['payload'], 200, ['X-Cache-Status' => 'STALE']);
        }

        if ($lock->acquire()) {
            try {
                $payload = $provider->fetch();
                $this->store($payload, $now);
                return new DatasetResult($payload, 200, ['X-Cache-Status' => 'MISS']);
            } finally {
                $lock->release();
            }
        }

        return new DatasetResult(
            ['message' => 'Processing, please retry shortly'],
            202,
            ['Retry-After' => '5', 'X-Cache-Status' => 'PROCESSING']
        );
    }

    private function store(array $payload, DateTimeImmutable $now): void
    {
        $item = $this->cachePool->getItem(self::CACHE_KEY);
        $item->set([
            'payload'     => $payload,
            'stored_at'   => $now->getTimestamp(),
            'fresh_until' => $now->getTimestamp() + $this->freshTtl,
        ]);
        $item->expiresAfter($this->staleTtl);
        $this->cachePool->save($item);
    }

    private function provider(): DatasetProviderInterface
    {
        return new SleepyDatasetProvider($this->sleeper, $this->sleepEnabled);
    }
}
