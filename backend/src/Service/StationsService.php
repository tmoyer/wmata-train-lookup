<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class StationsService
{
    private HttpClientInterface $httpClient;
    private string$apiKey;

    public function __construct(HttpClientInterface $httpClient, string $apiKey)
    {
        $this->httpClient = $httpClient;
        $this->apiKey = $apiKey;
    }

    /**
     * @throws \Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface
     */
    public function getTrainStations(): array
    {
        $path = '/Rail.svc/json/jStations';
        $response = $this->httpClient->request('GET', $path, [
            'headers' => [
                'api_key' => $this->apiKey,
                'Accept' => 'application/json',
            ],
        ]);
        $parsedResponse = $response->toArray();

        return $parsedResponse['Stations'] ?? [];
    }

    /**
     * Fetches train arrival predictions for the specified station codes.
     * @param string $stationCodes Comma-separated station codes.
     * @return array The array of train arrival predictions.
     * @throws \Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface
     */
    public function getTrainArrivals(string $code): array
    {
//        var_dump($stationCodes); exit;
        $path = '/StationPrediction.svc/json/GetPrediction/' . $code;
        $response = $this->httpClient->request('GET', $path, [
            'headers' => [
                'api_key' => $this->apiKey,
                'Accept' => 'application/json',
            ],
        ]);
        $parsedResponse = $response->toArray();

        return $parsedResponse['Trains'] ?? [];
    }
}