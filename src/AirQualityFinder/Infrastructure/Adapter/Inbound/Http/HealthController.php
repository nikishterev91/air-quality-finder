<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Inbound\Http;

use App\AirQualityFinder\Infrastructure\Monitoring\DataFreshness;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class HealthController
{
    public function __construct(
        private Connection $connection,
        private LoggerInterface $logger,
        private DataFreshness $freshness,
    ) {
    }

    #[Route('/healthz', name: 'app_health', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        try {
            $this->connection->executeQuery('SELECT 1');
        } catch (\Throwable $exception) {
            $this->logger->error('Database readiness check failed.', ['exception' => $exception]);

            return new JsonResponse(['status' => 'unavailable'], Response::HTTP_SERVICE_UNAVAILABLE, ['Cache-Control' => 'no-store']);
        }

        return new JsonResponse(['status' => 'ok'], Response::HTTP_OK, ['Cache-Control' => 'no-store']);
    }

    #[Route('/healthz/data', name: 'app_data_health', methods: ['GET'])]
    public function data(): JsonResponse
    {
        try {
            $status = $this->freshness->check();
        } catch (\Throwable $exception) {
            $this->logger->error('Data freshness check failed.', ['exception' => $exception]);

            return new JsonResponse(['status' => 'unavailable'], Response::HTTP_SERVICE_UNAVAILABLE, ['Cache-Control' => 'no-store']);
        }

        return new JsonResponse($status, 'ok' === $status['status'] ? Response::HTTP_OK : Response::HTTP_SERVICE_UNAVAILABLE, ['Cache-Control' => 'no-store']);
    }
}
