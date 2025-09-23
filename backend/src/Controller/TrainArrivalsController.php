<?php

namespace App\Controller;

use App\Service\StationsService;
use Psr\Cache\CacheItemInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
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

    #[Route('/api/station/{code}', name: 'api_train_arrivals_get', methods: ['GET'])]
    public function getTrainArrivalsJson(string $code): Response
    {
       $arrivals = $this->getTrainArrivalsRaw($this->service, $code);
       return $this->json($arrivals);
    }

    public function getTrainArrivalsRaw(StationsService $service, string $code) : array
    {
        try {
            $data = $this->cache->get("arrivals_data_{$code}", function(CacheItemInterface $item) use ($code) {
                $this->logger->info('Fetching arrivals data from service.');
                $item->expiresAfter(30); // Cache for 30 seconds
                $result = $this->service->getTrainArrivals($code);
                return $result;
            });
            $this->logger->info('Fetching arrivals data from cache.');
            return $data;
        } catch (\Exception $e) {
            // Handle logging exception if necessary
            $this->logger->error('Failed to fetch arrivals data: ' . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

}