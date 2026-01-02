<?php

namespace App\Http\Controllers\Api\Company\Issues;

use App\Http\Controllers\Controller;
use App\Http\Requests\Company\FilterCompanyRequest;
use App\Http\Resources\Company\CompanyResource;
use App\Mail\CompanyActivated;
use App\Mail\CompanyDeactivated;
use App\Models\Company;
use App\Models\Role;
use App\Traits\ApiResponse;
use App\Traits\Pagination;
use App\Traits\PaginationWithQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class CompanyController extends Controller
{
    public function index()
    {
        $data = Company::select(["id","name","created_at","role_id","active"])->paginate(PAGINATION_COUNT);
        return ApiResponse::sendResponse(200,"Success",Pagination::paginationResources($data,CompanyResource::class));
    }

    public function show($path)
    {
        if (!Storage::disk('private')->exists($path)) {
            return ApiResponse::sendResponse(404,"Not Found",[]);
        }
    try{
        $file = Storage::disk('private')->readStream($path);
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $filePath = Storage::disk('private')->path($path);
        $mimeType = $finfo->file($filePath);
           // Get file size and last modified time
        $fileSize = Storage::disk('private')->size($path);
        $lastModified = Storage::disk('private')->lastModified($path);
        // Convert file size to a human-readable format
        $humanReadableSize = $this->humanFileSize($fileSize);
        return response()->stream(function () use ($file) {
            fpassthru($file);
        }, 200, [
            'Content-Type' => $mimeType,
            // 'Cache-Control' => 'public, max-age=86400', // Example cache control header
            'size' => $fileSize,
            'human_readable_size' => $humanReadableSize,
            'Last-Modified' => gmdate('D, d M Y H:i:s T', $lastModified),
            'Content-Disposition' => 'attachment; filename="' . basename($path) . '"',

        ]);
    } catch (\Exception $e) {
        return response()->json(['error' => 'An error occurred while retrieving the file.'], 500);
    }
    }
    private function humanFileSize($size, $precision = 2)
{
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    for ($i = 0; $size >= 1024 && $i < count($units) - 1; $i++) {
        $size /= 1024;
    }
    return round($size, $precision) . ' ' . $units[$i];
}

    public function showInactiveCompanies()
    {
        return $this->showCompaniesByActiveStatus(0, "inactive companies");
    }
    public function showActiveCompanies()
    {
        return $this->showCompaniesByActiveStatus(1, "active companies");
    }
    private function showCompaniesByActiveStatus($status, $errorMessage)
    {
        try {
            $companies = Company::select(["id", "name", "created_at", "role_id", "active"])->where('active', $status)->paginate(PAGINATION_COUNT);
            return ApiResponse::sendResponse(200, "Success", Pagination::paginationResources($companies, CompanyResource::class));
        } catch (\Exception ) {
            return ApiResponse::sendResponse(500, "An error occurred while retrieving {$errorMessage}", []);
        }
    }

    public function showAirlineCompanies()
    {
        return $this->showCompaniesByRole("Airline Company", "airline companies");
    }
    public function showTourCompanies()
    {
        return $this->showCompaniesByRole("Tour Company", "tour companies");
    }
    private function showCompaniesByRole($roleName, $errorMessage)
    {
        try {
            $companies = Company::select(["id", "name", "created_at", "role_id", "active"])
                ->whereHas('role', function ($query) use ($roleName) {
                    $query->where('name', $roleName);
                })
                ->paginate(PAGINATION_COUNT);
            return ApiResponse::sendResponse(200, "Success", Pagination::paginationResources($companies, CompanyResource::class));
        } catch (\Exception) {
            return ApiResponse::sendResponse(500, "An error occurred while retrieving {$errorMessage}", []);
        }
    }

    public function showCompany(Request $request ,$company_id)
    {
        if (!is_numeric($company_id)) {
            return ApiResponse::sendResponse(400, "Invalid ID provided", []);
        }
        $user = $request->user();
        $company = Company::with('role')->find($company_id);
        if (!$company) {
            return ApiResponse::sendResponse(404, "Not Found", []);
        }
        if ($user->role->name == 'Super Admin') {
            // Super Admin can see all companies
            return ApiResponse::sendResponse(200, "Success", new CompanyResource($company));
        }
        if ($user->role->name == 'Airlines Admin' && $company->role->name == 'Airline Company') {
            // Airlines Admin can see only airline companies
            return ApiResponse::sendResponse(200, "Success", new CompanyResource($company));
        }
        if ($user->role->name == 'Tours Admin' && $company->role->name == 'Tour Company') {
            // Tours Admin can see only tour companies
            return ApiResponse::sendResponse(200, "Success", new CompanyResource($company));
        }
        return ApiResponse::sendResponse(403, "Forbidden", []);
    }

    public function filterCompany(FilterCompanyRequest $request)
    {
        $user=$request->user();
        $query = Company::query();
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('created_at', [$request->input('start_date'), $request->input('end_date')]);
        }
        if ($request->filled('active')) {
            $query->where('active', $request->input('active'));
        }
        if ($user->role->name == "Super Admin" && $request->filled('role_id')) {
            $query->whereHas('role', function ($q) use ($request) {
                $q->where('id', $request->role_id); // Assuming 'id' is the primary key for roles table
            });
        } elseif ($user->role->name == "Airlines Admin") {
            $query->whereHas('role', function ($q) {
                $q->where('name', 'Airline Company');
            });
        } elseif ($user->role->name == "Tours Admin") {
            $query->whereHas('role', function ($q) {
                $q->where('name', 'Tour Company');
            });
        }
        if ($request->filled('order_by')) {
            $orderBy = $request->input('order_by');
            $query->orderBy($orderBy, 'asc');
        }
        $query->select('companies.id', 'companies.name', 'companies.active', 'companies.role_id', 'companies.created_at');
        $companies = $query->paginate(PAGINATION_COUNT);
        return ApiResponse::sendResponse(200,"Success",PaginationWithQuery::paginationResources($companies,CompanyResource::class));
    }

    public function deactivateCompany(Request $request, $company_id)
    {
        $company = Company::find($company_id);
        if (!$company) {
            return ApiResponse::sendResponse(404,"Not Found",[]);
        }
        $user = $request->user();
        if (!($user->role->name == 'Super Admin' || 
            ($user->role->name == 'Airlines Admin' && $company->role->name == 'Airline Company') || 
            ($user->role->name == 'Tours Admin' && $company->role->name == 'Tour Company'))) {
            return ApiResponse::sendResponse(403,"Forbidden",[]);
        }
            $company->active = 0;
            $company->save();
            $company->tokens()->delete();
            Mail::to($company->email)->send(new CompanyDeactivated($company));
        return ApiResponse::sendResponse(200,"Company deactivated successfully",[]);
    }
    public function activateCompany(Request $request, $company_id)
    {
        $company = Company::find($company_id);
        if (!$company) {
            return ApiResponse::sendResponse(404,"Not Found",[]);
        }
        $user = $request->user();
        if (!($user->role->name == 'Super Admin' || 
            ($user->role->name == 'Airlines Admin' && $company->role->name == 'Airline Company') || 
            ($user->role->name == 'Tours Admin' && $company->role->name == 'Tour Company'))) {
            return ApiResponse::sendResponse(403,"Forbidden",[]);
        }
            $company->active = 1;
            $company->save();
        Mail::to($company->email)->send(new CompanyActivated($company));
        return ApiResponse::sendResponse(200,"Company activated successfully",[]);
    }

    public function getCompanyRoles(){
        $roles = Role::where('type', 'company')->get(); 
        if($roles->isEmpty()) return ApiResponse::sendResponse(200,"Nothing",[]);
        return ApiResponse::sendResponse(200,"Company Roles",$roles);
    } 

}
