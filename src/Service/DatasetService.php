<?php

namespace App\Service;

use App\Domain\DatasetProviderInterface;
use App\Domain\ValueObject\DatasetResult;
use App\Infrastructure\SleepyDatasetProvider;
use DateTimeImmutable;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Lock\LockFactory;

class DatasetService implements HugeDatasetServiceInterface
{
    public const CACHE_KEY = 'dataset_v1';
    public const LOCK_RESOURCE_NAME_KEY = 'dataset_v1';
    private const RETRY_SECONDS = 5;

    // cache keys
    private const K_PAYLOAD     = 'payload';
    private const K_STORED_AT   = 'stored_at';
    private const K_FRESH_UNTIL = 'fresh_until';


    // headers and body keys
    private const H_CACHE_STATUS = 'X-Cache-Status';
    private const H_RETRY_AFTER  = 'Retry-After';
    private const B_MESSAGE      = 'message';

    // header cache statuses
    private const STATUS_HIT        = 'HIT';
    private const STATUS_REFRESHED  = 'REFRESHED';
    private const STATUS_STALE      = 'STALE';
    private const STATUS_MISS       = 'MISS';
    private const STATUS_PROCESSING = 'PROCESSING';

    public function __construct(
        private readonly CacheItemPoolInterface $cachePool,
        private readonly LockFactory $lockFactory,
        private readonly SystemSleeperService $sleeper,
        private readonly int $freshTtl,
        private readonly int $staleTtl,
        private readonly bool $sleepEnabled
    ) {}

    /**
     * Fetches the dataset, using cache if available.
     *
     * @return DatasetResult
     * @throws \Psr\Cache\InvalidArgumentException
     */
    public function getDataset(): DatasetResult
    {
        $provider = $this->provider();
        $lock = $this->lockFactory->createLock(self::LOCK_RESOURCE_NAME_KEY, $this->staleTtl);
        $now  = new DateTimeImmutable();

        $item = $this->cachePool->getItem(self::CACHE_KEY);

        if ($item->isHit()) {
            $data = $item->get();
            $isFresh = $now->getTimestamp() <= $data[self::K_FRESH_UNTIL];

            if ($isFresh) {
                return $this->result(
                    $data[self::K_PAYLOAD],
                    Response::HTTP_OK,
                    [self::H_CACHE_STATUS => self::STATUS_HIT]
                );
            }

            if ($lock->acquire()) {
                try {
                    $payload = $provider->fetch();
                    $this->store($payload, $now);

                    return $this->result(
                        $payload,
                        Response::HTTP_OK,
                        [self::H_CACHE_STATUS => self::STATUS_REFRESHED]
                    );
                } finally {
                    $lock->release();
                }
            }

            return $this->result(
                $data[self::K_PAYLOAD],
                Response::HTTP_OK,
                [self::H_CACHE_STATUS => self::STATUS_STALE]
            );
        }

        if ($lock->acquire()) {
            try {
                $payload = $provider->fetch();
                $this->store($payload, $now);

                return $this->result(
                    $payload,
                    Response::HTTP_OK,
                    [self::H_CACHE_STATUS => self::STATUS_MISS]
                );
            } finally {
                $lock->release();
            }
        }

        return $this->result(
            [self::B_MESSAGE => 'Processing, please retry shortly'],
            Response::HTTP_ACCEPTED,
            [self::H_RETRY_AFTER => self::RETRY_SECONDS, self::H_CACHE_STATUS => self::STATUS_PROCESSING]
        );
    }

    /**
     * Stores dataset payload in cache.
     *
     * @param array $payload
     * @param DateTimeImmutable $now
     * @return void
     * @throws \Psr\Cache\InvalidArgumentException
     */
    private function store(array $payload, DateTimeImmutable $now): void
    {
        $item = $this->cachePool->getItem(self::CACHE_KEY);
        $item->set([
            self::K_PAYLOAD     => $payload,
            self::K_STORED_AT   => $now->getTimestamp(),
            self::K_FRESH_UNTIL => $now->getTimestamp() + $this->freshTtl,
        ]);
        $item->expiresAfter($this->staleTtl);
        $this->cachePool->save($item);
    }

    /**
     * Instantiates and returns the dataset provider.
     *
     * @return DatasetProviderInterface
     */
    private function provider(): DatasetProviderInterface
    {
        return new SleepyDatasetProvider($this->sleeper, $this->sleepEnabled);
    }

    /**
     * Wraps payload, HTTP status, and headers into a DatasetResult response object.
     *
     * @param array $payload
     * @param int $status
     * @param array $headers
     * @return DatasetResult
     */
    private function result(array $payload, int $status, array $headers): DatasetResult
    {
        return new DatasetResult($payload, $status, $headers);
    }
}
