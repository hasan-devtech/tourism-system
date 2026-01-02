<?php

namespace App\Http\Controllers\Api\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\CreateAdminRequest;
use App\Http\Requests\SuperAdmin\UpdateAdminRequest;
use App\Http\Resources\Admin\SAdminResource;
use App\Models\Admin;
use App\Models\Role;
use App\Traits\ApiResponse;
use App\Traits\Pagination;
use Exception;

class AdminController extends Controller
{

    public function index()
    {
        $superAdmin = Role::where("type","super_admin")->first();
        $data=Admin::where("role_id","!=",$superAdmin->id)->paginate(PAGINATION_COUNT);
        return ApiResponse::sendResponse(200,"Success",Pagination::paginationResources($data,SAdminResource::class));
    }

    public function store(CreateAdminRequest $request){
        $adminData = $request->validated();
        try {
        Admin::create($adminData);
        return ApiResponse::sendResponse(201, "New Admin Added", []);
        }
        catch (Exception $e) {
            return ApiResponse::sendResponse(500, $e->getMessage(), []);
        }
    }

    public function show($admin_id){
        if(!is_numeric($admin_id))
        return ApiResponse::sendResponse(400,"Invalid ID provided",[]);
        $admin = Admin::find($admin_id);
        if(!$admin)
        return ApiResponse::sendResponse(404,"Not Found",[]);
        return ApiResponse::sendResponse(200,"Success",new SAdminResource($admin));
    }

    public function update(UpdateAdminRequest $request,$admin_id)
    {
        $adminData=$request->validated();
        if(!is_numeric($admin_id))
        return ApiResponse::sendResponse(400,"Invalid ID provided",[]);
        $admin = Admin::find($admin_id);
        if($admin)
        {    
        $admin->update($adminData);
        $updatedAdmin = Admin::find($admin_id);
        return ApiResponse::sendResponse(200,"Updated Successfully",new SAdminResource($updatedAdmin));
        }
        return ApiResponse::sendResponse(404,"Not Found",[]);
    }

    public function delete($admin_id)
    {
        if(!is_numeric($admin_id))
        return ApiResponse::sendResponse(400,"Invalid ID provided",[]);
        $admin = Admin::find($admin_id);
        if($admin->role->type ==="super_admin")
        return ApiResponse::sendResponse(400,"You Cant Delete Super Admin Account",[]);
        if($admin)
        {
        $admin->delete();
        return ApiResponse::sendResponse(200,"Deleted",[]);
        }
        return ApiResponse::sendResponse(404,"Not Found",[]);
    }

    public function getAdminRoles(){
        $roles = Role::where('type', 'admin')->get(); 
        if($roles->isEmpty()) return ApiResponse::sendResponse(200,"Nothing",[]);
        return ApiResponse::sendResponse(200,"Admin Roles",$roles);
    } 
}
