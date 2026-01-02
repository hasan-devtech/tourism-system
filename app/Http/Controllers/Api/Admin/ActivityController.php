<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Activity\StoreRequest;
use App\Http\Requests\Activity\UpdateRequest;
use App\Http\Requests\SearchNameRequest;
use App\Http\Resources\ActivityResource;
use App\Models\Activity;
use App\Traits\ApiResponse;
use App\Traits\Pagination;
use App\Traits\PaginationWithQuery;
use Exception;
use Illuminate\Support\Facades\DB;

class ActivityController extends Controller
{

    public function index()
    {
        $data=Activity::paginate(PAGINATION_COUNT);
        return ApiResponse::sendResponse(200,"Success",Pagination::paginationResources($data,ActivityResource::class));
    }

    public function store(StoreRequest $request){
        $activitiesData = $request->validated()['activities'];
        $uniqueActivities = [];
        DB::beginTransaction();
        try {
            foreach ($activitiesData as $activity) {
                if (in_array($activity['name'], $uniqueActivities)) 
                    continue; 
        Activity::create(['name' => $activity['name']]);
        $uniqueActivities[] = $activity['name']; 
    }
        DB::commit();
        return ApiResponse::sendResponse(201, "New Activities Added", []);
        }
        catch (Exception $e) {
            DB::rollBack();
            return ApiResponse::sendResponse(500, $e->getMessage(), []);
        }
    }

    public function show($activity_id){
        if(!is_numeric($activity_id))
        return ApiResponse::sendResponse(400,"Invalid ID provided",[]);
        $activity = Activity::find($activity_id);
        if(!$activity)
        return ApiResponse::sendResponse(404,"Not Found",[]);
        return ApiResponse::sendResponse(200,"Success",new ActivityResource($activity));
    }

    public function update(UpdateRequest $request,$activity_id)
    {
        if(!is_numeric($activity_id))
        return ApiResponse::sendResponse(400,"Invalid ID provided",[]);
        $activity = Activity::find($activity_id);
        if($activity)
        {
        $activity->update([
            "name"=>$request->name,
        ]);
        return ApiResponse::sendResponse(200,"Updated Successfully",new ActivityResource($activity));
        }
        return ApiResponse::sendResponse(404,"Not Found",[]);
    }

    public function delete($activity_id)
    {
        if(!is_numeric($activity_id))
        return ApiResponse::sendResponse(400,"Invalid ID provided",[]);
        $activity = Activity::find($activity_id);
        if($activity)
        {
        $activity->delete();
        return ApiResponse::sendResponse(200,"Deleted",[]);
        }
        return ApiResponse::sendResponse(404,"Not Found",[]);
    }

    public function searchActivities(SearchNameRequest $request)
    {
        $query = Activity::query();
        // Apply filters based on search parameters
        if ($request->filled('name')) {
            $query->where('name', 'LIKE', '%' . $request->input('name') . '%');
        }
        $activities = $query->paginate(PAGINATION_COUNT);
        return ApiResponse::sendResponse(200, "Success", PaginationWithQuery::paginationResources($activities, ActivityResource::class));
    }
}
