<?php

namespace App\Http\Controllers\Api\Company\Issues;

use App\Http\Controllers\Controller;
use App\Http\Requests\Flight\FilterFlightsRequest;
use App\Http\Requests\Flight\StoreRequest;
use App\Http\Requests\Flight\UpdateRequest;
use App\Http\Resources\Admin\SAdminResource;
use App\Http\Resources\Company\CompanyResource;
use App\Http\Resources\Flight\FlightResource;
use App\Http\Resources\Flight\FlightSummaryResource;
use App\Http\Resources\Flight\LatestResource;
use App\Http\Resources\Flight\UpdateFlightResource;
use App\Models\Company;
use App\Models\Flight;
use App\Models\FlightFood;
use App\Models\Seat;
use App\Notifications\FlightActivated;
use App\Services\ExchangeRateService;
use App\Traits\ApiResponse;
use App\Traits\Pagination;
use App\Traits\PaginationWithQuery;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification as FacadesNotification;
use Illuminate\Database\Eloquent\Builder;


class FlightController extends Controller 
{

    use PaginationWithQuery; 
    protected $exchangeRateService;

    public function __construct(ExchangeRateService $exchangeRateService)
    {
        $this->exchangeRateService = $exchangeRateService;
    }
    public function latest()
    {
        $latestFlights = Flight::where('active', 1)
        ->latest()
        ->get()
        ->filter(function ($flight) {
            return $flight->isAvailable();
        })
        ->take(10);
        return ApiResponse::sendResponse(200,"latest 10 flights added",LatestResource::collection($latestFlights));
    }
    public function index()
    {
        $flights=Flight::with('departureCity', 'arrivalCity', 'seats', 'media')->paginate(PAGINATION_COUNT);
        return ApiResponse::sendResponse(200,"Success",Pagination::paginationResources($flights,FlightSummaryResource::class));
    }
    public function companyFlights(Request $request)
    {
        $user = $request->user();
        $flights=Flight::with('departureCity', 'arrivalCity', 'seats', 'media')->where('flightable_id', $user->id)->where('flightable_type', get_class($user))->paginate(PAGINATION_COUNT);
        return ApiResponse::sendResponse(200,"Success",Pagination::paginationResources($flights,FlightSummaryResource::class));
    }
    public function store(StoreRequest $request)
    {
        $user = $request->user();
        $validated = $request->validated();
        $foodsData = $validated['foods'];
        $seatsData = $validated['seats'];

        if ($user->role->name == 'Airline Company') {
            $validated['contact_info']['company_name'] = $user->name;
            $validated['contact_info']['phone'] = $user->phone_number;
        }
    
        DB::beginTransaction();
        try {
            $flight = Flight::create([
                'flightable_id' => $user->id,
                'flightable_type' => get_class($user),
                "title" => $validated["title"],
                'departure_city_id' => $validated['departure_city_id'],
                'arrival_city_id' => $validated['arrival_city_id'],
                'departure_time' => $validated['departure_time'],
                'arrival_time' => $validated['arrival_time'],
                'contact_info' => $validated['contact_info'], 
                'capacity' => array_sum(array_column($seatsData, 'number_of_seats')),
                'available_seats' => array_sum(array_column($seatsData, 'number_of_seats')),
                'cancellation_fee' => $validated['cancellation_fee'],
                "active" => 0
            ]);
            foreach ($seatsData as $seat) {
                for ($i = 0; $i < $seat['number_of_seats']; $i++) {
                    Seat::create([
                        'flight_id' => $flight->id,
                        'class' => $seat['class'],
                        'price' => $seat['price'],
                    ]);
                }
            }
            foreach ($foodsData as $foodData) {
                FlightFood::create([
                    'flight_id' => $flight->id,
                    'food_id' => $foodData['food_id'],
                    'description' => $foodData['description'] ?? null,
                    'price' => $foodData['price'],
                ]);
            }
            if ($request->hasFile('food_images')) {
                $fileAdders = $flight->addMultipleMediaFromRequest(['food_images'])->each(function ($fileAdder) {
                    $fileAdder->toMediaCollection('flight_food_images');
                });
            }
            if ($request->hasFile('flight_images')) {
                $fileAdders = $flight->addMultipleMediaFromRequest(['flight_images'])->each(function ($fileAdder) {
                    $fileAdder->toMediaCollection('flight_images');
                });
            }
            DB::commit();
            return ApiResponse::sendResponse(201, "Flight created successfully", [
            'flight' => new FlightResource($flight),
            ]);
        } catch (\Exception $e) {
            DB::rollback();
            return ApiResponse::sendResponse(500, $e->getMessage(), []);
        }
    }

    public function update(UpdateRequest   $request, $flight_id)
{
    $user = $request->user();
    $validated = $request->validated();
    $seatsData = $validated['seats'];

    if(!is_numeric($flight_id))
    return ApiResponse::sendResponse(400,"Invalid ID provided",[]);

    $flight = Flight::find($flight_id);
    if(!$flight) 
    return ApiResponse::sendResponse(404,"Not Found",[]);

    if ($flight->flightable_type !== get_class($user) || $flight->flightable_id !== $user->id) {
        return ApiResponse::sendResponse(403, "You are not authorized to update this flight", []);
    }
    if ($flight->active == 1) {
        return ApiResponse::sendResponse(400, "Flight has been activated and cannot be Updated", []);
    }

    if ($user->role->name == 'Airline Company') {
        $validated['contact_info']['company_name'] = $user->name;
        $validated['contact_info']['phone'] = $user->phone_number;
    }

    DB::beginTransaction();
    try {
        $flight->update([
            "title" => $validated["title"],
            'departure_city_id' => $validated['departure_city_id'],
            'arrival_city_id' => $validated['arrival_city_id'],
            'departure_time' => $validated['departure_time'],
            'arrival_time' => $validated['arrival_time'],
            'contact_info' => $validated['contact_info'],
            'capacity' => array_sum(array_column($seatsData, 'number_of_seats')),
            'available_seats' => array_sum(array_column($seatsData, 'number_of_seats')),
            'cancellation_fee' => $validated['cancellation_fee'],
            "active" => 0
        ]);

        // Update seats
        $flight->seats()->delete();
        foreach ($seatsData as $seat) {
            for ($i = 0; $i < $seat['number_of_seats']; $i++) {
                Seat::create([
                    'flight_id' => $flight->id,
                    'class' => $seat['class'],
                    'price' => $seat['price'],
                ]);
            }
        }

        // Update images
        if ($request->hasFile('food_images')) {
            $flight->clearMediaCollection('flight_food_images');
            $flight->addMultipleMediaFromRequest(['food_images'])->each(function ($fileAdder) {
                $fileAdder->toMediaCollection('flight_food_images');
            });
        }
        if ($request->hasFile('flight_images')) {
            $flight->clearMediaCollection('flight_images');
            $flight->addMultipleMediaFromRequest(['flight_images'])->each(function ($fileAdder) {
                $fileAdder->toMediaCollection('flight_images');
            });
        }

        DB::commit();
        return ApiResponse::sendResponse(200, "Flight updated successfully", [
            'flight' => new FlightResource($flight),
        ]);
    } catch (\Exception $e) {
        DB::rollback();
        return ApiResponse::sendResponse(500, $e->getMessage(), []);
    }
}
    public function destroy(Request $request,$flight_id)
{
    $user = $request->user();
    if(!is_numeric($flight_id))
    return ApiResponse::sendResponse(400,"Invalid ID provided",[]);

    $flight = Flight::find($flight_id);
    if(!$flight) 
    return ApiResponse::sendResponse(404,"Not Found",[]);
    // Check if the flight belongs to the current user
    if ($flight->flightable_type !== get_class($user) || $flight->flightable_id !== $user->id) {
        return ApiResponse::sendResponse(403, "You are not authorized to view this flight", []);
    }
    if ($flight->active == 1) {
        return ApiResponse::sendResponse(400, "Flight has been activated and cannot be deleted", []);
    }
    DB::beginTransaction();
    try {
        // Delete related data
        $flight->seats()->delete();
        $flight->foods()->delete();
        $flight->clearMediaCollection('flight_food_images');
        $flight->clearMediaCollection('flight_images');
        
        // Delete flight
        $flight->delete();

        DB::commit();
        return ApiResponse::sendResponse(200, "Flight deleted successfully", []);
    } catch (\Exception $e) {
        DB::rollback();
        return ApiResponse::sendResponse(500, $e->getMessage(), []);
    }
}
public function showForUpdate(Request $request, $flight_id)
{
    $user = $request->user();
    if(!is_numeric($flight_id))
    return ApiResponse::sendResponse(400,"Invalid ID provided",[]);

    $flight = Flight::find($flight_id);
    if(!$flight) 
    return ApiResponse::sendResponse(404,"Not Found",[]);

    // Check if the flight belongs to the current user
    if ($flight->flightable_type !== get_class($user) || $flight->flightable_id !== $user->id) {
        return ApiResponse::sendResponse(403, "You are not authorized to view this flight", []);
    }
    if ($flight->active == 1) {
        return ApiResponse::sendResponse(400, "Flight has been activated and cannot be updated", []);
    }

    return ApiResponse::sendResponse(200, "Flight data retrieved successfully", new UpdateFlightResource($flight));
}

    public function show(Request $request, $flight_id)
    {
        $user = $request->user();
        $roleName = $user->role->name ?? 'User';
        $flight = Flight::with('departureCity', 'arrivalCity', 'seats', 'media')->find($flight_id);
    
        if (!$flight) {
            return ApiResponse::sendResponse(404, 'Flight not found', []);
        }
    
        $creator = $flight->flightable;
    
        if ($roleName == 'Super Admin') {
            $creatorResource = $creator ? ($flight->flightable_type == 'App\Models\Company' ? new CompanyResource($creator) : new SAdminResource($creator)) : null;
            return ApiResponse::sendResponse(200, 'Flight retrieved successfully', [
                'flight' => new FlightResource($flight),
                'created_by' => $creatorResource,
            ]);
        }
    
        if ($roleName == 'Airlines Admin') {
            if ($creator && $flight->flightable_type == 'App\Models\Company') {
                return ApiResponse::sendResponse(200, 'Flight retrieved successfully', [
                    'flight' => new FlightResource($flight),
                    'created_by' => new CompanyResource($creator),
                ]);
            } else {
                return ApiResponse::sendResponse(200, 'Flight retrieved successfully', new FlightResource($flight));
            }
        }
    
        if (get_class($user) == $flight->flightable_type && $user->id == $flight->flightable_id) {
            return ApiResponse::sendResponse(200, 'Flight retrieved successfully', new FlightResource($flight));
        }
    
        if ($roleName == 'User' && $flight->active == 1) {
            return ApiResponse::sendResponse(200, 'Flight retrieved successfully',new FlightResource($flight));
        }
    
        return ApiResponse::sendResponse(403, 'Forbidden', []);
    }
    public function activate(Request $request, $id)
    {
        $user = $request->user();
        if ($user->role->name !== 'Airlines Admin' && $user->role->name !== 'Super Admin' ) {
            return ApiResponse::sendResponse(403, 'Forbidden', []);
        }
        $flight = Flight::find($id);
        if (!$flight) {
            return ApiResponse::sendResponse(404, 'Flight not found', []);
        }
        $flight->active = 1;
        $flight->save();
        // Notify the company that created the flight
        $companyUser = Company::find($flight->flightable_id); 
        if ($companyUser) {
            FacadesNotification::send($companyUser, new FlightActivated($flight));
        }
        return ApiResponse::sendResponse(200, 'Flight activated successfully', new FlightResource($flight));
    }
    public function filter(FilterFlightsRequest $request)
    {
        $query = Flight::with('departureCity', 'arrivalCity', 'seats', 'media',"foods");
    
        // Apply filters based on request parameters
        if ($request->filled('departure_city_id')) {
            $query->where('departure_city_id', $request->departure_city_id);
        }
        if ($request->filled('arrival_city_id')) {
            $query->where('arrival_city_id', $request->arrival_city_id);
        }
        if ($request->filled('departure_date')) {
            $query->whereDate('departure_time', $request->departure_date);
        }
        if ($request->filled('food_id')) {
            $query->whereHas("foods", function ($q) use ($request) {
                $q->whereIn('food_id', $request->food_id);
            });
        }
        if ($request->filled('budget')) {
            $query->whereHas('seats', function ($q) use ($request) {
                $q->where('price', '<=', $request->budget);
            });
        }
    
        // Filter based on availability
        if ($request->filled('is_available')) {
            $isAvailable = $request->input('is_available'); // Use `input` to retrieve request data
        
            if ($isAvailable == 1) {
                $query->where('available_seats', '>', 0)
                    ->where('departure_time', '>', Carbon::now());
            } elseif ($isAvailable == 0) {
                $query->where(function ($q) {
                    $q->where('available_seats', '<=', 0)
                    ->orWhere('departure_time', '<=', Carbon::now());
                });
            }
        }
    
        // Active filter (assuming this is relevant to your application)
        $query->where('active', 1);
    
        // Get paginated results
        $flights = $query->paginate(PAGINATION_COUNT);
    
        // Return response using FlightSummaryResource collection
        return ApiResponse::sendResponse(200, 'Flights retrieved successfully', PaginationWithQuery::paginationResources($flights, FlightSummaryResource::class));
    }
    

    
    public function showInactiveFlights()
    {
        return $this->showFlightsByActiveStatus(0, "inactive flights");
    }
    public function showActiveFlights()
    {
        return $this->showFlightsByActiveStatus(1, "active flights");
    }
    private function showFlightsByActiveStatus($status, $errorMessage)
    {
        try {
            $flights = Flight::with('departureCity', 'arrivalCity', 'seats', 'media')->where('active', $status)->paginate(PAGINATION_COUNT);
            return ApiResponse::sendResponse(200, "Success", Pagination::paginationResources($flights, FlightSummaryResource::class));
        } catch (\Exception ) {
            return ApiResponse::sendResponse(500, "An error occurred while retrieving {$errorMessage}", []);
        }
    }
    
    
}


