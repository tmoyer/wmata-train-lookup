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
        $options = [];
        foreach ($stations as $station) {
            $options[] = ['value' => $station['Code'], 'text' => $station['Name']];
        }
        return $this->json($options);
    }
    public function getStationsRaw(StationsService $service) : array
    {
        try {
            $data = $this->cache->get('stations_data', function(CacheItemInterface $item) {
                $this->logger->info('Fetching stations data from service.');
                $item->expiresAfter(10800); // Cache for 3 hours
                $result = $this->service->getTrainStations();
                return $result;
            });
            $this->logger->info('Fetching stations data from cache.');
//            return new Response(print_r($data, true));
            return $data;
        } catch (\Exception $e) {
            // Handle logging exception if necessary
            $this->logger->error('Failed to fetch stations data: ' . $e->getMessage());
        }
    //return new Response("Result from service: " . print '<pre>' . print_r($result, true) . print '</pre>');
    }

    #[Route('/stations')]
    public function getStations(StationsService $service) : response
    {
        $stations = $this->getStationsRaw($service);
        $stationList = [];
        $options = [];
        foreach ($stations as $station) {
            $stationList[$station['Code']] = $station['Name'];
            $options[] = ['value' => $station['Code'], 'text' => $station['Name']];
        }

        return $this->render('stations.html.twig', [
            'select_options' => $options,
        ]);

//        return new Response(print_r($stationList, true));
    }
}