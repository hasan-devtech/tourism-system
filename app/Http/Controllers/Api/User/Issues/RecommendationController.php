<?php

namespace App\Http\Controllers\Api\User\Issues;

use App\Http\Controllers\Controller;
use App\Http\Resources\Flight\LatestResource;
use Illuminate\Http\Request;
use App\Services\FlightRecommendationService;
use Stripe\ApiResponse;

class RecommendationController extends Controller
{
        protected $flightRecommendationService;
        public function __construct(FlightRecommendationService $flightRecommendationService)
        {
            $this->flightRecommendationService = $flightRecommendationService;
        }
        public function recommendFlights(Request $request)
        {
            $user = $request->user(); // Assuming the user is authenticated
            $recommendedFlights = $this->flightRecommendationService->recommendFlights($user);
            return \App\Traits\ApiResponse::sendResponse(200,"Recommendations",LatestResource::collection($recommendedFlights));
        }
    
}
