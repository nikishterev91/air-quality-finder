<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Inbound\Http;

use App\AirQualityFinder\Application\Contract\Adapter\AverageCityAirQualityRepositoryInterface;
use App\AirQualityFinder\Application\DTO\Result\CleanestCity;
use App\AirQualityFinder\Infrastructure\Utilities\ViolationListFormatter;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Exception\ValidationFailedException;

final class AirQualityController extends AbstractController
{
    public const string VALIDATION_ERROR_MESSAGE = 'Validation failed.';
    public const string UNKNOWN_ERROR_MESSAGE = 'Unknown error.';

    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly AirQualityValidator $validator,
        private readonly AverageCityAirQualityRepositoryInterface $AirQualityrepository,
    ) {
    }

    #[Route('/', name: 'air_quality_entry_point', methods: ['GET'], stateless: true)]
    public function airQualityEntryPoint(): Response
    {
        return $this->render('clean-air/index.html.twig');
    }

    #[Route('/search', name: 'air_quality_search', methods: ['GET'], stateless: true)]
    public function airQualitySearch(Request $request): JsonResponse
    {
        $payload = $request->query->all();

        $this->logSearchRequested($payload);

        try {
            $this->validator->validateSearchPeriod($payload);

            $result = $this->AirQualityrepository->findCleanestCity(
                AirQualityMapper::mapSearchPeriod($payload)
            );
        } catch (ValidationFailedException $exception) {
            return $this->json(
                [
                    'success' => false,
                    'message' => self::VALIDATION_ERROR_MESSAGE,
                    'errors' => ViolationListFormatter::format($exception->getViolations()),
                ],
                Response::HTTP_BAD_REQUEST
            );
        } catch (\Exception $exception) {
            $this->logger->error('Air quality search failed.', ['exception' => $exception,]);
            return $this->json(
                [
                    'success' => false,
                    'message' => self::UNKNOWN_ERROR_MESSAGE,
                ],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }

        $this->logSearchCompleted($result);

        return $this->json(
            [
                'success' => true,
                ...$result->toArray(),
            ]
        );
    }

    /**
     * @param array<array-key, mixed> $payload
     */
    private function logSearchRequested(array $payload): void
    {
        $this->logger->info('Air quality search requested.', ['payload' => $payload]);
    }

    private function logSearchCompleted(CleanestCity $result): void
    {
        $this->logger->info('Air quality search completed.', $result->toArray());
    }
}
