<?php

namespace App\Domain;

interface DatasetProviderInterface
{
    public function fetch(): array;
}
