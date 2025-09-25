<?php

namespace App\Controller;

use App\Service\HugeDatasetServiceInterface;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

final class DatasetController extends AbstractController
{
    public function __construct(private readonly HugeDatasetServiceInterface $service) {}

    #[Route('/process-huge-dataset', name: 'process_huge_dataset', methods: ['GET'])]
    #[OA\Get(
        path: '/process-huge-dataset',
        summary: 'Process a huge dataset with caching and concurrency control',
        tags: ['Dataset'],
        responses: [
            new OA\Response(response: 200, description: 'Returns JSON array'),
            new OA\Response(response: 202, description: 'Processing in progress')
        ]
    )]
    public function process(): JsonResponse
    {
        $result = $this->service->getDataset();

        return new JsonResponse(
            $result->payload(),
            $result->status(),
            $result->headers()
        );
    }
}
