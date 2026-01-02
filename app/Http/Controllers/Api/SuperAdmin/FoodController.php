<?php

namespace App\Http\Controllers\Api\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Food\SearchRequest;
use App\Http\Requests\Food\StoreRequest;
use App\Http\Requests\Food\UpdateRequest;
use App\Http\Resources\Food\FoodResource;
use App\Models\Food;
use App\Traits\ApiResponse;
use App\Traits\Pagination;
use App\Traits\PaginationWithQuery;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FoodController extends Controller
{
    public function index()
    {
        $foods = Food::paginate(PAGINATION_COUNT);
        return ApiResponse::sendResponse(200,"Success",Pagination::paginationResources($foods,FoodResource::class));
    }

    public function store(StoreRequest $request){
        $foodsData = $request->validated()['foods'];
        $uniqueFoods = [];
        DB::beginTransaction();
        try {
            foreach ($foodsData as $food) {
                if (in_array($food['name'], $uniqueFoods)) 
                    continue; 
        Food::create([
            'name' => $food['name'],
            'category' => $food['category'],
            'type' => $food['type']
        ]);
        $uniqueFoods[] = $food['name']; 
    }
        DB::commit();
        return ApiResponse::sendResponse(201, "New Foods Added", []);
        }
        catch (Exception $e) {
            DB::rollBack();
            return ApiResponse::sendResponse(500, $e->getMessage(), []);
        }
    }

    public function show($food_id)
    {
        if(!is_numeric($food_id))
        return ApiResponse::sendResponse(400,"Invalid ID provided",[]);
        $food = Food::find($food_id);
        if(!$food)
        return ApiResponse::sendResponse(404,"Not Found",[]);
        return ApiResponse::sendResponse(200,"Success",new FoodResource($food));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateRequest $request,$food_id)
    {
        $validated = $request->validated();
        if(!is_numeric($food_id))
        return ApiResponse::sendResponse(400,"Invalid ID provided",[]);
        $food = Food::find($food_id);
        if($food)
        {
        $food->update($validated);
        return ApiResponse::sendResponse(200,"Updated Successfully",new FoodResource($food));
        }
        return ApiResponse::sendResponse(404,"Not Found",[]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function delete($food_id)
    {
        if(!is_numeric($food_id))
        return ApiResponse::sendResponse(400,"Invalid ID provided",[]);
        $food = Food::find($food_id);
        if($food)
        {
        $food->delete();
        return ApiResponse::sendResponse(200,"Deleted",[]);
        }
        return ApiResponse::sendResponse(404,"Not Found",[]);
    }
    public function searchFoods(SearchRequest $request)
    {
        $query = Food::query();
        if ($request->filled('name')) {
            $query->where('name', 'like', '%' . $request->name . '%');
        }
        $foods =$query->paginate(PAGINATION_COUNT);;
        return ApiResponse::sendResponse(200, "Success", PaginationWithQuery::paginationResources($foods, FoodResource::class));
    }
}
