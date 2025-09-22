<?php

namespace App\Controller;

use App\Service\TrainArrivalsService;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
class TrainArrivalsController
{
    #[Route('/train-arrivals')]
    public function getTrainArrivals(TrainArrivalsService $service) : Response
    {
        return new Response($service->getTrainArrivals());
    }
}