<?php

namespace App\Infrastructure;

use App\Domain\DatasetProviderInterface;
use App\Service\SystemSleeperService;

final class SleepyDatasetProvider implements DatasetProviderInterface
{
    private const DATASET = [
        ['id' => 1, 'name' => 'Facebook Ads - Tier1',  'clicks' => 1200, 'conversions' => 45, 'roi' => 120],
        ['id' => 2, 'name' => 'Google UAC - Mobile',   'clicks' => 980,  'conversions' => 32, 'roi' => 95],
        ['id' => 3, 'name' => 'Native Ads - Taboola',  'clicks' => 1450, 'conversions' => 50, 'roi' => 140],
        ['id' => 4, 'name' => 'TikTok Viral Campaign', 'clicks' => 2100, 'conversions' => 70, 'roi' => 180],
        ['id' => 5, 'name' => 'Push Traffic - PopAds', 'clicks' => 750,  'conversions' => 18, 'roi' => 65],
    ];

    public function __construct(
        private readonly SystemSleeperService $sleeper,
        private readonly bool $sleepEnabled
    ) {}

    /**
     * Simulates fetching campaign dataset with optional delay.
     *
     * @return array<int, array{id:int, name:string, clicks:int, conversions:int, roi:int}>
     */
    public function fetch(): array
    {
        $this->sleeper->sleepForLongTask($this->sleepEnabled);

        return self::DATASET;
    }
}
