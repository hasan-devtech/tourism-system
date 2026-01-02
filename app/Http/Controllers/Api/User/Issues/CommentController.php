<?php

namespace App\Http\Controllers\Api\User\Issues;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comment\GetCommentsRequest;
use App\Http\Requests\User\AddCommentRequest;
use App\Http\Requests\User\EditCommentRequest ;
use App\Http\Resources\Comment\CommentResource;
use App\Models\Comment;
use App\Models\Flight;
use App\Models\Tour;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function addComment(AddCommentRequest $request)
    {
        $user = $request->user();
        $commentableType = $request->commentable_type === 'tour' ? Tour::class : Flight::class;
        $commentable = $commentableType::find($request->commentable_id);
        if (!$commentable) {
            return ApiResponse::sendResponse(404,"Not Found .",[]);
        }
        if($commentable->active != 1 || $commentable->arrival_time > Carbon::now()){
            return ApiResponse::sendResponse(400,"Invalid target",[]);
        }
        if (!$user->bookings()
        ->where('bookable_id', $commentable->id)
        ->where('bookable_type', $commentableType)
        ->where('status', 'confirmed')
        ->exists()) {
    return ApiResponse::sendResponse(400, "User does not have a confirmed booking for this tour or flight.", []);
    }
        if ($commentable->comments()->where('user_id',$user->id)->exists()) {
            return ApiResponse::sendResponse(400,"User has already commented on this tour or flight.",[]);
        }
        $comment = $commentable->comments()->create([
            'body' => $request->body,
            'user_id' => $user->id,
        ]);
        return ApiResponse::sendResponse(201,"Comment added successfully",[]); 
    }

    public function editComment(EditCommentRequest $request, $comment_id)
    {
        $user = $request->user();
        $comment = Comment::find($comment_id);
        if (!$comment) {
            return ApiResponse::sendResponse(404,"Comment not found.",[]); 
        }
        if ($comment->user_id !== $user->id) {
            return ApiResponse::sendResponse(403,"You are not authorized to edit this comment.",[]); 
        }
        $comment->update([
            'body' => $request->body,
        ]);
        return ApiResponse::sendResponse(200,"Comment updated successfully!", new CommentResource($comment)); 
    }

    public function getComments(GetCommentsRequest $request)
    {
        $commentableType = $request->commentable_type === 'tours' ? Tour::class : Flight::class;
        $commentable = $commentableType::find($request->commentable_id);
        if (!$commentable) {
            return ApiResponse::sendResponse(404,"Commentable entity not found.",[]); 
        }
        $comments = $commentable->comments()->with('user')->get();
        return ApiResponse::sendResponse(200,"Comments retrived successfully",CommentResource::collection($comments)); 
    }
    public function destroy(Request $request , $comment_id){
        $user = $request->user();
        $comment = Comment::find($comment_id);
        if(!$comment){
            return ApiResponse::sendResponse(404,"Not Found",[]);
        }
        if($comment->user_id != $user->id){
            return ApiResponse::sendResponse(403, "You are not authorized to delete this comment", []);
        }
        $comment->delete();
        return ApiResponse::sendResponse(200,"Comment Deleted successfully!",[]);
    }
    
}
