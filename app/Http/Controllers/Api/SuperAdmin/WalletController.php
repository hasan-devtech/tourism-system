<?php

namespace App\Http\Controllers\Api\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\AddFundsToWalletRequest;
use App\Http\Resources\Admin\SuperAdminResource;
use App\Models\User;
use App\Notifications\FundsAddedNotification;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WalletController extends Controller
{
    public function addFundsToWallet(AddFundsToWalletRequest $request)
    {
        DB::beginTransaction();

        try {
            // Retrieve the user by email
            $user = User::where('email', $request->input('email'))->first();
            // Ensure the user exists and their email is verified
            if (!$user || !$user->email_verified_at) {
                DB::rollBack();
                return ApiResponse::sendResponse(404, "User not found or email not verified", []);
            }
            // Add the specified amount to the user's wallet
            $amount = $request->input('amount');
            $user->wallet += $amount;
            $user->save();
            DB::commit();
             // Send notification to the user
            $user->notify(new FundsAddedNotification($amount));
            return ApiResponse::sendResponse(200, "Funds added successfully", []);
        } catch (\Exception $e) {
            DB::rollBack();
            return ApiResponse::sendResponse(500, "Failed to add funds: " . $e->getMessage(), []);
        }
    }
    public function sDetails(Request $request)
    {
        $admin = $request->user();
        return ApiResponse::sendResponse(200," Admin Details",new SuperAdminResource($admin));
    }
}
