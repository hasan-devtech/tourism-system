<?php

namespace App\Http\Controllers\Api\User\Issues;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\FavoriteRequest;
use App\Http\Resources\Favorites\FavoriteResource;
use App\Http\Resources\Flight\FlightSummaryResource;
use App\Models\Favorite;
use App\Models\Flight;
use App\Models\Tour;
use App\Traits\ApiResponse;
use App\Traits\Pagination;
use Illuminate\Http\Request;

class FavoritesController extends Controller
{
    public function addFavorite(FavoriteRequest $request)
    {
        $user = $request->user();
        $favoritableType = $request->favoritable_type;
        $favoritableId = $request->favoritable_id;
        $modelClass = $this->getModelClass($favoritableType);
        if (!$modelClass) {
            return ApiResponse::sendResponse(400,"Invalid model type",[]);
        }
        $model = $modelClass::find($favoritableId);
        if (!$model) {
            return ApiResponse::sendResponse(404,"Not Found",[]); 
        }

        // Check if favorite already exists
        $existingFavorite = Favorite::where('user_id', $user->id)
            ->where('favoritable_type', $modelClass)
            ->where('favoritable_id', $favoritableId)
            ->exists();

        if ($existingFavorite) {
            return  ApiResponse::sendResponse(400,"Already added to favorites",[]);
        }

        // Add new favorite
        Favorite::create([
            'user_id' => $user->id,
            'favoritable_id' => $favoritableId,
            'favoritable_type' => $modelClass,
        ]);

        return ApiResponse::sendResponse(200,"Added to favorites",[]);
    }

    public function removeFavorite($id)
    {
        $favorite = Favorite::where('id', $id)
        ->where('user_id', auth()->id()) 
        ->first();

        if (!$favorite) {
            return ApiResponse::sendResponse(404,"Not Found",[]);
        }

        $favorite->delete();

        return ApiResponse::sendResponse(200,"Favorite removed successfully",[]);
    }
    protected function getModelClass($type)
    {
        switch ($type) {
            case 'flight':
                return Flight::class;
            case 'tour':
                return Tour::class;
            default:
                return null;
        }
    }
    public function getFavorites(Request $request)
    {
        $user = $request->user();
        $favorites = Favorite::with('favoritable')
            ->where('user_id', $user->id)
            ->paginate(PAGINATION_COUNT);
        return ApiResponse::sendResponse(200,"All Favorites",Pagination::paginationResources($favorites,FavoriteResource::class));
    }
    // public function showFavoriteDetails(Request $request)
    // {
    //     $user = $request->user();
    //     $favorites = Favorite::with('favoritable')
    //         ->where('user_id', $user->id)
    //         ->where("favoritable")
    //         ->paginate(PAGINATION_COUNT);
    //     return ApiResponse::sendResponse(200,"All Favorites",Pagination::paginationResources($favorites,FavoriteResource::class));
    // }
}
