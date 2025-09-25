<?php

namespace App\Service;

final class SystemSleeperService
{
    /**
     * Simulates a long-running task by sleeping if enabled.
     *
     * @param bool $enabled
     * @return void
     */
    public function sleepForLongTask(bool $enabled): void
    {
        if ($enabled) {
            sleep($_ENV['SLEEP_SECONDS']);
        }
    }
}
