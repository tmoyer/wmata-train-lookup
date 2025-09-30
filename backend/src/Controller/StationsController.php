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
class StationsController extends AbstractController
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

    #[Route('/api/stations', name: 'api_stations_get', methods: ['GET'])]
    public function getStationsJson(StationsService $service): Response
    {
        $stations = $this->getStationsRaw($service);

        if (isset($stations['error'])) {
            // Send error response with HTTP status 500
            return $this->json($stations, 500);
        }

        $options = [];
        // Map line codes to their full names.
        $lineCodes = [
            'RD' => 'Red',
            'OR' => 'Orange',
            'BL' => 'Blue',
            'YL' => 'Yellow',
            'GR' => 'Green',
            'SV' => 'Silver',
        ];
        foreach ($stations as $station) {
            if ($station['Name'] === 'No Passenger Service') {
                continue;
            }
            if (isset($options[$station['Name']])) {
                // Append new code to the value (comma separated)
                $options[$station['Name']]['value'] .= "," . $station['Code'];
            } else {
                // First time seeing this name
                $options[$station['Name']] = [
                    'value' => $station['Code'],
                    'text' => $station['Name']
                ];
            }
        }
        // Re-index as numeric array for Twig/JSON
        $options = array_values($options);
        return $this->json($options);
    }
    public function getStationsRaw(StationsService $service) : array
    {
        try {
            $data = $this->cache->get('stations_data', function(CacheItemInterface $item) {
                $this->logger->info('Fetching stations data from service.');
                $item->expiresAfter(43200); // Cache for 12 hours
                $result = $this->service->getTrainStations();
                return $result;
            });
            $this->logger->info('Fetching stations data from cache.');
            return $data;
        } catch (\Exception $e) {
            // Handle logging exception if necessary
            $this->logger->error('Failed to fetch stations data: ' . $e->getMessage());
            return ['error' => 'Failed to fetch stations data: ' . $e->getMessage()];
        }
    }

}