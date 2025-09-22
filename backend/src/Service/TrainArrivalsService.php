<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class TrainArrivalsService
{
    private HttpClientInterface $httpClient;

    public function __construct(HttpClientInterface $httpClient)
    {
        $this->httpClient = $httpClient;
    }

    /**
     * Fetches train arrival predictions for the specified station codes.
     * @param string $endpoint The API endpoint to fetch data from.
     * @param string $stationCodes Comma-separated station codes.
     * @return array The array of train arrival predictions.
     * @throws \Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface
     */
    public function getTrainArrivals(string $endpoint, string $stationCodes): array
    {
        $path = '/StationPrediction.svc/StationPrediction.svc/json/GetPrediction/' . $stationCodes;
        $response = $this->httpClient->request('GET', $path);
        $parsedResponse = $response->toArray();

        return $parsedResponse['Trains'] ?? [];
    }
}