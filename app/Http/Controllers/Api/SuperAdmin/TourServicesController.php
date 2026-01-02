<?php

namespace App\Http\Controllers\Api\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SearchNameRequest;
use App\Http\Requests\Servic\StoreRequest;
use App\Http\Requests\Servic\UpdateRequest;
use App\Http\Resources\Service\ServiceResource;
use App\Models\Service;
use App\Traits\ApiResponse;
use App\Traits\Pagination;
use App\Traits\PaginationWithQuery;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TourServicesController extends Controller
{
    public function index()
    {
        $data = Service::paginate(PAGINATION_COUNT);
        return ApiResponse::sendResponse(200,"Success",Pagination::paginationResources($data,ServiceResource::class));
    }

    public function store(StoreRequest $request)
    {
        $servicesData = $request->validated()['services'];
        $uniqueServices = [];
        DB::beginTransaction();
        try {
            foreach ($servicesData as $service) {
                if (in_array($service['name'], $uniqueServices)) 
                    continue; 
                Service::create([
                    'name' => $service['name'],
                    'description' => $service['description']
                ]);
                $uniqueServices[] = $service['name']; 
            }
            DB::commit();
            return ApiResponse::sendResponse(201, "New Activities Added", []);
        } catch (Exception $e) {
            DB::rollBack();
            return ApiResponse::sendResponse(500, "An error occurred: " . $e->getMessage(), []);
        }
    }

    public function show($service_id)
    {
        if(!is_numeric($service_id))
        return ApiResponse::sendResponse(400,"Invalid ID provided",[]);
        $service = Service::find($service_id);
        if(!$service)
        return ApiResponse::sendResponse(404,"Not Found",[]);
        return ApiResponse::sendResponse(200,"Success",new ServiceResource($service));
    }
    public function update(UpdateRequest $request,$service_id)
    {
        if(!is_numeric($service_id))
        return ApiResponse::sendResponse(400,"Invalid ID provided",[]);
        $service = Service::find($service_id);
        if($service)
        {
        $service->update([
            "name"=>$request->name,
            "description"=>$request->description
        ]);
        return ApiResponse::sendResponse(200,"Updated Successfully",new ServiceResource($service));
        }
        return ApiResponse::sendResponse(404,"Not Found",[]);
    }

    public function delete($service_id)
    {
        if(!is_numeric($service_id))
        return ApiResponse::sendResponse(400,"Invalid ID provided",[]);
        $service = Service::find($service_id);
        if($service)
        {
        $service->delete();
        return ApiResponse::sendResponse(200,"Deleted",[]);
        }
        return ApiResponse::sendResponse(404,"Not Found",[]);
    }

    public function searchServices(SearchNameRequest $request)
    {
        $query = Service::query();
        if ($request->filled('name')) {
            $query->where('name', 'LIKE', '%' . $request->input('name') . '%');
        }
        $activities = $query->paginate(PAGINATION_COUNT);
        return ApiResponse::sendResponse(200, "Success", PaginationWithQuery::paginationResources($activities, ServiceResource::class));
    }

}
