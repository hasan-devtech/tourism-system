<?php

namespace App\Http\Controllers\Api\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Places\CountryRequest;
use App\Http\Requests\Places\UpdateCountryRequest;
use App\Http\Requests\SearchNameRequest;
use App\Http\Resources\Country\CountryResource;
use App\Http\Resources\Country\CountryResourceWithCities;
use App\Models\Country;
use App\Traits\ApiResponse;
use App\Traits\Pagination;
use App\Traits\PaginationWithQuery;
use Illuminate\Support\Str;


class CountryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $data=Country::paginate(PAGINATION_COUNT);
        return ApiResponse::sendResponse(200,"Success",Pagination::paginationResources($data,CountryResource::class));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CountryRequest $request)
    {
        $country = Country::create([
            "name"=>$request->name,
            "url_name"=>$request->name
        ]);
        return ApiResponse::sendResponse(201,"Country Created Successfully",new CountryResource($country));
    }

    /**
     * Display the specified resource.
     */
    public function show($country_id)
    {
        if(!is_numeric($country_id))
        return ApiResponse::sendResponse(400,"Invalid ID provided",[]);
        $country = Country::find($country_id);
        if(!$country)
        return ApiResponse::sendResponse(404,"Not Found",[]);
        return ApiResponse::sendResponse(200,"Success", new CountryResource($country));
    }
    public function citiesByCountryId($country_id)
    {
        if(!is_numeric($country_id))
        return ApiResponse::sendResponse(400,"Invalid ID provided",[]);
        $country = Country::find($country_id);
        if(!$country)
        return ApiResponse::sendResponse(404,"Not Found",[]);
        return ApiResponse::sendResponse(200,"Success",new CountryResourceWithCities($country));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCountryRequest $request,$country_id)
    {
        if(!is_numeric($country_id))
        return ApiResponse::sendResponse(400,"Invalid ID provided",[]);
        $country = Country::find($country_id);
        if($country)
        {
        $country->update([
            "name"=>$request->name,
            "url_name"=>$request->name
        ]);
        return ApiResponse::sendResponse(200,"Updated Successfully",new CountryResource($country));
        }
        return ApiResponse::sendResponse(404,"Not Found",[]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function delete($country_id)
    {
        if (!is_numeric($country_id)) {
            return ApiResponse::sendResponse(400, 'Invalid country ID provided', []);
        }
    
        $country = Country::with('cities')->find($country_id);
    
        if (!$country) {
            return ApiResponse::sendResponse(404, 'Country not found', []);
        }
    
        foreach ($country->cities as $city) {
            if ($city->departureFlights()->exists() || $city->arrivalFlights()->exists() ) {
                return  ApiResponse::sendResponse(400, "Cannot delete country because city '{$city->name}' has associated flights: {$city->departureFlights()->count()} departures, {$city->arrivalFlights()->count()} arrivals", []);
            }
            if ($city->tours()->exists()) {
                return ApiResponse::sendResponse(400, "Cannot delete country because city '{$city->name}' is part of a tour", []);
            }
        }
        $country->delete();
        return ApiResponse::sendResponse(200, 'Country deleted successfully', []);
    }

    public function searchCountries(SearchNameRequest $request)
    {
        $query = Country::query();
        if ($request->filled('name')) {
            $query->where('name', 'LIKE', '%' . $request->input('name') . '%');
        }
        $cities = $query->paginate(PAGINATION_COUNT);
        return ApiResponse::sendResponse(200, "Success", PaginationWithQuery::paginationResources($cities, CountryResource::class));
    }
}

