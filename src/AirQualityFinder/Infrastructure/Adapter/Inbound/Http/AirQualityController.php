<?php

declare(strict_types=1);

namespace App\AirQualityFinder\Infrastructure\Adapter\Inbound\Http;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AirQualityController extends AbstractController
{
    #[Route('/', name: 'air_quality_entry_point', methods: ['GET'], stateless: true)]
    public function airQualityEntryPoint(): Response
    {
        return $this->render('clean-air/index.html.twig');
    }

    #[Route('/search', name: 'air_quality_search', options: ['expose' => true], methods: ['GET'], stateless: true)]
    public function airQualitySearch(): JsonResponse
    {
        return $this->json(['success' => true]);
    }
}
