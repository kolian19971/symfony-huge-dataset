<?php

namespace App\Service;

final class SystemSleeperService
{
    public function sleepForLongTask(bool $enabled): void
    {
        if ($enabled) {
            sleep(10);
        }
    }
}
