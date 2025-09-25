<?php

namespace App\Service;

use App\Domain\ValueObject\DatasetResult;

interface HugeDatasetServiceInterface
{
    public function getDataset(): DatasetResult;
}
