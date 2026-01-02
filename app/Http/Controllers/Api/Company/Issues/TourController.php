<?php

namespace App\Http\Controllers\Api\Company\Issues;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tour\StoreRequest;
use App\Http\Resources\Admin\SAdminResource;
use App\Http\Resources\Company\CompanyResource;
use App\Http\Resources\Tour\TourResource;
use App\Http\Resources\Tour\TourSummaryResource;
use App\Models\ActivityTour;
use App\Models\CityTour;
use App\Models\Company;
use App\Models\ServiceTour;
use App\Models\Tour;
use App\Models\TourActivity;
use App\Models\TourCity;
use App\Models\TourService;
use App\Traits\ApiResponse;
use App\Traits\Pagination;
use App\Traits\PaginationWithQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification as FacadesNotification;
use App\Notifications\FlightActivated;

class TourController extends Controller
{
    public function index()
    {
        $flights=Tour::with('cities', 'services', "activities")->paginate(PAGINATION_COUNT);
        return ApiResponse::sendResponse(200,"Success",Pagination::paginationResources($flights,TourSummaryResource::class));
    }
    public function companyTours(Request $request)
    {
        $user = $request->user();
        $flights=Tour::with('cities', 'services', 'activities')->where('tourable_id', $user->id)->where('tourable_type', get_class($user))->paginate(PAGINATION_COUNT);
        return ApiResponse::sendResponse(200,"Success",Pagination::paginationResources($flights,TourSummaryResource::class));
    }
    public function store(StoreRequest $request)
    {
        $user = $request->user();
        $validated = $request->validated();
        $citiesData = $validated['cities'];
        $activitiesData = $validated['activities'];
        $servicesData = $validated['services'];
        if ($user->role->name == 'Tour Company') {
            $validated['contact_info']['company_name'] = $user->name;
            $validated['contact_info']['phone'] = $user->phone_number;
        }

        DB::beginTransaction();
        try {
            $tour = Tour::create([
                'title' => $validated['title'],
                'tourable_type' => get_class($user),
                'tourable_id' => $user->id,
                'description' => $validated['description'],
                'departure_time' => $validated['start_date'],
                'arrival_time' => $validated['end_date'],
                'active' => 0,
                'price' => $validated['price'],
                'capacity' => $validated['capacity'],
                'available_seats' => $validated['capacity'],
                'cancellation_fee' => $validated['cancellation_fee'],
                'contact_info' => $validated['contact_info'],
            ]);
            foreach ($citiesData as $index => $cityData) {
                CityTour::create([
                    'tour_id' => $tour->id,
                    'city_id' => $cityData['city_id'],
                    'order' => $index,
                    'start_city' => $cityData['start_city'],
                    'end_city' => $cityData['end_city'],
                    'addresses' => json_encode($cityData['addresses'])
                ]);
            }
            foreach ($activitiesData as $activityData) {
                ActivityTour::create([
                    'tour_id' => $tour->id,
                    'activity_id' => $activityData['activity_id'],
                    'description' => $activityData['description'] ?? null
                ]);
            }
            foreach ($servicesData as $serviceData) {
                ServiceTour::create([
                    'tour_id' => $tour->id,
                    'service_id' => $serviceData['service_id'],
                    'included_in_base_price' => $serviceData['included_in_base_price'],
                    'additional_price' => $serviceData['additional_price'] ?? 0.0
                ]);
            }
            DB::commit();
            return ApiResponse::sendResponse(201,"Tour created successfully!",new TourResource($tour->load('cities.city', 'services.service', 'activities.activity')));
        } catch (\Exception $e) {
            DB::rollBack();
            return ApiResponse::sendResponse(500,"Failed to create tour",$e->getMessage());
        }
    }
    public function destroy(Request $request,$tour_id)
    {
        $user = $request->user();
        if(!is_numeric($tour_id))
        return ApiResponse::sendResponse(400,"Invalid ID provided",[]);
    
        $tour = Tour::find($tour_id);
        if(!$tour) 
        return ApiResponse::sendResponse(404,"Not Found",[]);
        // Check if the tour belongs to the current user
        if ($tour->tourable_type !== get_class($user) || $tour->tourable_id !== $user->id) {
            return ApiResponse::sendResponse(403, "You are not authorized to view this tour", []);
        }
        if ($tour->active == 1) {
            return ApiResponse::sendResponse(400, "Tour has been activated and cannot be deleted", []);
        }
        DB::beginTransaction();
        try {
            $tour->cities()->delete();
            $tour->services()->delete();
            $tour->activities()->delete();

            // Delete the tour
            $tour->delete();
            DB::commit();
            return ApiResponse::sendResponse(200, "Tour deleted successfully", []);
        } catch (\Exception $e) {
            DB::rollback();
            return ApiResponse::sendResponse(500, $e->getMessage(), []);
        }
    }
    public function activate(Request $request, $tour_id)
    {
        $user = $request->user();
        if ($user->role->name !== 'Tours Admin' && $user->role->name !== 'Super Admin' ) {
            return ApiResponse::sendResponse(403, 'Forbidden', []);
        }
        $tour = Tour::find($tour_id);
        if (!$tour) {
            return ApiResponse::sendResponse(404, 'Flight not found', []);
        }
        $tour->active = 1;
        $tour->save();
        // Notify the company that created the flight
        // $companyUser = Company::find($tour->tourable_id); 
        // if ($companyUser) {
        //     FacadesNotification::send($companyUser, new FlightActivated($tour));
        // }
        return ApiResponse::sendResponse(200, 'Flight activated successfully', new TourResource($tour));
    }

    public function show(Request $request, $tour_id)
    {
        $user = $request->user();
        $roleName = $user->role->name ?? 'User';
        $tour = Tour::with('services', 'cities', 'activities',)->find($tour_id);
    
        if (!$tour) {
            return ApiResponse::sendResponse(404, 'Tour not found', []);
        }
    
        $creator = $tour->tourable;
    
        if ($roleName == 'Super Admin') {
            $creatorResource = $creator ? ($tour->tourable_type == 'App\Models\Company' ? new CompanyResource($creator) : new SAdminResource($creator)) : null;
            return ApiResponse::sendResponse(200, 'Tour retrieved successfully', [
                'tour' => new TourResource($tour),
                'created_by' => $creatorResource,
            ]);
        }
    
        if ($roleName == 'Tours Admin') {
            if ($creator && $tour->tourable_type == 'App\Models\Company') {
                return ApiResponse::sendResponse(200, 'Tour retrieved successfully', [
                    'tour' => new TourResource($tour),
                    'created_by' => new CompanyResource($creator),
                ]);
            } else {
                return ApiResponse::sendResponse(200, 'Tour retrieved successfully', [ 'tour' => new TourResource($tour)]);
            }
        }
    
        if (get_class($user) == $tour->tourable_type && $user->id == $tour->tourable_id) {
            return ApiResponse::sendResponse(200, 'Tour retrieved successfully', new TourResource($tour));
        }
    
        if ($roleName == 'User' && $tour->active == 1) {
            return ApiResponse::sendResponse(200, 'Tour retrieved successfully',[
                "tour"=>new TourResource($tour),
            ]);
        }
    
        return ApiResponse::sendResponse(403, 'Forbidden', []);
    }

    public function filter(Request $request)
    {
        $query = Tour::query();

        // Filter by start city
        if ($request->has('start_city_id')) {
            $query->whereHas('cities', function ($q) use ($request) {
                $q->where('start_city', 1)->where('city_id', $request->start_city_id);
            });
        }

        // Filter by end city
        if ($request->has('end_city_id')) {
            $query->whereHas('cities', function ($q) use ($request) {
                $q->where('end_city', 1)->where('city_id', $request->end_city_id);
            });
        }

        // Filter by any visited cities
        if ($request->has('city_ids')) {
            $cityIds = explode(',', $request->city_ids);
            $query->whereHas('cities', function ($q) use ($cityIds) {
                $q->whereIn('city_id', $cityIds);
            });
        }

        // Filter by activities
        if ($request->has('activity_ids')) {
            $activityIds = explode(',', $request->activity_ids);
            $query->whereHas('activities', function ($q) use ($activityIds) {
                $q->whereIn('activity_id', $activityIds);
            });
        }

        // Filter by services
        if ($request->has('service_ids')) {
            $serviceIds = explode(',', $request->service_ids);
            $query->whereHas('services', function ($q) use ($serviceIds) {
                $q->whereIn('service_id', $serviceIds);
            });
        }

        // Filter by budget (price range)
        if ($request->has('min_price')) {
            $query->where('price', '>=', $request->min_price);
        }

        if ($request->has('max_price')) {
            $query->where('price', '<=', $request->max_price);
        }
        $query->where('active', 1);

        // Execute the query and load related data
        $tours = $query->paginate(PAGINATION_COUNT);
        return ApiResponse::sendResponse(200, 'Tours retrieved successfully', PaginationWithQuery::paginationResources($tours, TourSummaryResource::class));
    }

}
