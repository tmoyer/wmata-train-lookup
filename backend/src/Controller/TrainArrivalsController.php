<?php

namespace App\Controller;

use App\Service\StationsService;
use Psr\Cache\CacheItemInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Cache\CacheInterface;

#[AsController]
class TrainArrivalsController extends AbstractController
{
    private StationsService $service;
    private CacheInterface $cache;
    private LoggerInterface $logger;

    public function __construct(StationsService $service, CacheInterface $cache, LoggerInterface $logger)
    {
        $this->service = $service;
        $this->cache = $cache;
        $this->logger = $logger;
    }

    #[Route('/api/arrivals/{code}', name: 'api_train_arrivals_get', methods: ['GET'])]
    public function getTrainArrivalsJson(string $code): Response
    {
        try {
            $allPredictions = $this->getAllTrainPredictions();
            $this->logger->info('All train predictions fetched successfully', ['predictions' => $allPredictions]);
            $codes = array_map('trim', explode(',', $code));
            $stationPredictions = array_filter($allPredictions, function($prediction) use ($codes) {
                return in_array($prediction['LocationCode'], $codes);
            });
            
            return $this->json(array_values($stationPredictions));
        } catch (\Exception $e) {
            $this->logger->error('Failed to fetch station predictions: ' . $e->getMessage());
            return $this->json(['error' => 'Could not fetch train predictions'], 503);
        }
    }

    private function getAllTrainPredictions(): array
    {
        return $this->cache->get('all_train_predictions', function (CacheItemInterface $item) {
            $this->logger->info('Fetching all train predictions from WMATA API');
            $item->expiresAfter(15); // Cache for 15 seconds
            return $this->service->getTrainArrivals('all');
        });
    }
}