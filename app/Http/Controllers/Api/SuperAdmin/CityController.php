<?php

namespace App\Http\Controllers\Api\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Places\CityRequest;;
use App\Http\Requests\Places\UpdateCityRequest;
use App\Http\Resources\City\CityResource;
use App\Models\City;
use App\Models\Country;
use App\Traits\ApiResponse;
use App\Traits\Pagination;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Http\Requests\SearchNameRequest;
use App\Http\Resources\City\CityResourceWithCountry;
use App\Traits\PaginationWithQuery;

class CityController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $data=City::paginate(PAGINATION_COUNT);
        return ApiResponse::sendResponse(200,"Success",Pagination::paginationResources($data,CityResourceWithCountry::class));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CityRequest $request)
    {
        $countryId = $request->country_id;
        $citiesData =$request->validated()["cities"];
        $uniqueCities =[];
        $country = Country::find($countryId);
        if(!$country)
        return ApiResponse::sendResponse(404," Country Not Found",[]);
        DB::beginTransaction();
        try{
            foreach($citiesData as $city){
                if(in_array($city["name"],$uniqueCities))
                continue;
                City::create([
                    "name"=>$city["name"],
                    "url_name"=>$city["name"],
                    "country_id"=>$countryId
                ]);
                $uniqueCities [] = $city["name"];
            }
        DB::commit();
        return ApiResponse::sendResponse(201," Cities Created Successfully",[]);
        }
        catch (Exception $e) {
            {
                DB::rollBack();
                return ApiResponse::sendResponse(500, $e->getMessage(), []);
            }
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($city_id)
    {
        if(!is_numeric($city_id))
        return ApiResponse::sendResponse(400,"Invalid ID provided",[]);
        $city = City::with("country")->find($city_id);
        if(!$city)
        return ApiResponse::sendResponse(404,"Not Found",[]);
        return ApiResponse::sendResponse(200,"Success",new CityResourceWithCountry($city));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCityRequest $request,$city_id)
    {
        if(!is_numeric($city_id))
        return ApiResponse::sendResponse(400,"Invalid ID provided",[]);
        $city = City::find($city_id);
        if($city)
        {
        $city->update([
            "name"=>$request->name,
            "url_name"=>Str::slug($request->name,"-")
        ]);
        return ApiResponse::sendResponse(200,"Updated Successfully",new CityResourceWithCountry($city));
        }
        return ApiResponse::sendResponse(404,"Not Found",[]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function delete($city_id)
    {
        if(!is_numeric($city_id))
        return ApiResponse::sendResponse(400,"Invalid ID provided",[]);

        $city = City::find($city_id);

        if(!$city) 
        return ApiResponse::sendResponse(404,"Not Found",[]);

        if ( $city->departureFlights()->exists() || $city->arrivalFlights()->exists()) {
            return ApiResponse::sendResponse(404,"City has associated addresses or flights and cannot be deleted",[]);
        }
        $city->delete();
        return ApiResponse::sendResponse(200,"Deleted",[]);
    }
    
    public function searchCities(SearchNameRequest $request)
    {
        $query = City::query();

        if ($request->filled('name')) {
            $query->where('name', 'LIKE', '%' . $request->input('name') . '%');
        }
        $cities = $query->paginate(PAGINATION_COUNT);
        return ApiResponse::sendResponse(200, "Success", PaginationWithQuery::paginationResources($cities, CityResourceWithCountry::class));
    }
}

