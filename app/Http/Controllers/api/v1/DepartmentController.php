<?php

namespace App\Http\Controllers\api\v1;

use App\Enums\HttpStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\DepartmentRequest\UpdateRequest;
use App\Http\Requests\DepartmentRequest\DeleteRequest;
use App\Http\Requests\DepartmentRequest\CreateRequest;
use App\Http\Requests\DepartmentRequest\ListRequest;
use App\Http\Resources\DepartmentResource;
use Illuminate\Support\Facades\DB;
use App\Models\Department;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class DepartmentController extends Controller
{
    public function store(CreateRequest $request)
    {

        DB::beginTransaction();
        try {
            $department = new Department();
            $department->department_name = $request->department_name;
            $department->status = $request->status;
            $department->created_by = Auth::id();
            $department->save();
            DB::commit();

            return response()->json([
                'message' => 'Department created successfully',
                'data' => new DepartmentResource($department)
            ], HttpStatus::CREATED->value);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Department creation failed', 'error' => $e->getMessage()], 500);
        }
    }

    public function index(ListRequest $request)
    {
        try {
            $search  = $request->search;
            $perPage = $request->per_page;

            $query = Department::query();

            if (!empty($search)) {
                $query->where('department_name', 'like', "%{$search}%");
            }

            $department = $query->orderBy('id', 'desc')
                ->paginate($perPage, ['*'], 'page', $request->page);

            return response()->json([
                'status'  => true,
                'message' => 'Department list fetched successfully',
                'data'    => DepartmentResource::collection($department),
                'pagination' => [
                    'current_page' => $department->currentPage(),
                    'per_page'     => $department->perPage(),
                    'total'        => $department->total(),
                    'last_page'    => $department->lastPage(),
                ],
            ], HttpStatus::OK->value);
        } catch (Exception $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Failed to fetch department list',
                'error'   => $e->getMessage(),
            ], HttpStatus::INTERNAL_SERVER_ERROR->value);
        }
    }

    public function show($id)
    {
        try {
            $department = Department::findOrFail($id);
            return response()->json([
                'status' => true,
                'message' => 'Department retrieved successfully',
                'data' => new DepartmentResource($department)
            ], HttpStatus::OK->value);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to retrieve department',
                'error' => $e->getMessage()
            ], HttpStatus::INTERNAL_SERVER_ERROR->value);
        }
    }

    public function update(UpdateRequest $request,$id)
    {
        DB::beginTransaction();
        try {
            $department = Department::findOrFail($id);
           
            $department->department_name = $request->department_name;
            $department->status = $request->status;
            $department->updated_by = Auth::id();
            $department->save();
            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Department updated successfully',
                'data' => new DepartmentResource($department)
            ], HttpStatus::OK->value);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'Department update failed',
                'error' => $e->getMessage()
            ], HttpStatus::INTERNAL_SERVER_ERROR->value);
        }
    }

    public function destroy(DeleteRequest $request)
    {
        DB::beginTransaction();

        try {
            $department = Department::findOrFail($request->id);

            $department->deleted_by = Auth::id();
            $department->save();

            $department->delete();

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Department deleted successfully'
            ], HttpStatus::OK->value);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Department deletion failed',
                'error' => $e->getMessage()
            ], HttpStatus::INTERNAL_SERVER_ERROR->value);
        }
    }
}
