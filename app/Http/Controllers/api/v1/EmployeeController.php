<?php

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Enums\HttpStatus;
use App\Http\Requests\EmployeeRequest\CreateRequest;
use App\Http\Requests\EmployeeRequest\UpdateRequest;
use App\Http\Requests\EmployeeRequest\DeleteRequest;
use App\Http\Requests\EmployeeRequest\ListRequest;
use App\Http\Resources\EmployeeResource;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;


class EmployeeController extends Controller
{
    public function store(CreateRequest $request)
    {
        DB::beginTransaction();
        try {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => $request->password,
                'role_id' => $request->role_id,
                'created_by' => Auth::id(),
            ]);

            $employee = Employee::create([
                'user_id' => $user->id,
                'department_id' => $request->department_id,
                'name' => $request->name,
                'phone' => $request->phone,
                'address' => $request->address,
                'hire_date' => $request->hire_date,
                'salary' => $request->salary,
                'status' => 'active',
                'created_by' => Auth::id(),
            ]);

            if ($request->hasFile('profile_photo')) {
                $path = $request->file('profile_photo')->store(env('PROFILE_IMAGE_PATH', 'uploads/profile_image'), 'public');
                Log::info($request);
                $employee->profile_photo = $path;
                $employee->save();
            }

            DB::commit();
            return response()->json([
                'message' => 'Employee created successfully',
                'data' => new EmployeeResource($employee)
            ], HttpStatus::CREATED->value);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Employee creation failed',
                'error' => $e->getMessage()
            ], HttpStatus::INTERNAL_SERVER_ERROR->value);
        }
    }

    public function index(ListRequest $request)
    {
        try {
            $search = $request->search;
            $perPage = $request->per_page;
            $query = Employee::with('user', 'department');
            if (!empty($search)) {
                $query->whereHas('user', function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            }
            if ($request->department_id) {
                $query->where('department_id', $request->department_id);
            }
            $employees = $query->orderBy('id', 'desc')
                ->paginate($perPage, ['*'], 'page', $request->page);
            return response()->json([
                'status' => true,
                'message' => 'Employee list fetched successfully',
                'data' => EmployeeResource::collection($employees),
                'pagination' => [
                    'current_page' => $employees->currentPage(),
                    'per_page' => $employees->perPage(),
                    'total' => $employees->total(),
                    'last_page' => $employees->lastPage(),
                ],
            ], HttpStatus::OK->value);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to fetch employee list',
                'error' => $e->getMessage(),
            ], HttpStatus::INTERNAL_SERVER_ERROR->value);
        }
    }

    public function show($id)
    {
        try {
            $employee = Employee::with('user', 'department')->findOrFail($id);
            return response()->json([
                'status' => true,
                'message' => 'Employee retrieved successfully',
                'data' => new EmployeeResource($employee)
            ], HttpStatus::OK->value);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to retrieve employee',
                'error' => $e->getMessage()
            ], HttpStatus::INTERNAL_SERVER_ERROR->value);
        }
    }

    public function update(UpdateRequest $request, $id)
    {
        DB::beginTransaction();
        try {
            $employee = Employee::findOrFail($id);
            $user = $employee->user;
            
            $userData = [];
            if ($request->filled('name')) {
                $userData['name'] = $request->name;
            }
            if ($request->filled('email')) {
                $userData['email'] = $request->email;
            }
            if ($request->filled('password')) {
                $userData['password'] = $request->password;
            }
            if (!empty($userData)) {
                $userData['updated_by'] = Auth::id();
                $user->update($userData);
            }
            
            $employeeData = [];
            if ($request->filled('department_id')) {
                $employeeData['department_id'] = $request->department_id;
            }
            if ($request->filled('phone')) {
                $employeeData['phone'] = $request->phone;
            }
            if ($request->filled('address')) {
                $employeeData['address'] = $request->address;
            }
            if ($request->filled('hire_date')) {
                $employeeData['hire_date'] = $request->hire_date;
            }
            if ($request->filled('salary')) {
                $employeeData['salary'] = $request->salary;
            }
            if ($request->filled('status')) {
                $employeeData['status'] = $request->status;
            }
            if (!empty($employeeData)) {
                $employeeData['updated_by'] = Auth::id();
                $employee->update($employeeData);
            }

            if ($request->hasFile('profile_photo')) {
                $path = $request->file('profile_photo')->store(env('PROFILE_IMAGE_PATH', 'profile_photos'), 'public');
                $employee->profile_photo = $path;
                $employee->save();
            }

            DB::commit();
            return response()->json([
                'status' => true,
                'message' => 'Employee updated successfully',
                'data' => new EmployeeResource($employee)
            ], HttpStatus::OK->value);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'Employee update failed',
                'error' => $e->getMessage()
            ], HttpStatus::INTERNAL_SERVER_ERROR->value);
        }
    }

    public function destroy(DeleteRequest $request)
    {
        DB::beginTransaction();
        try {
            $employee = Employee::findOrFail($request->id);
            $employee->deleted_by = Auth::id();
            $employee->save();
            $employee->delete();
            DB::commit();
            return response()->json([
                'status' => true,
                'message' => 'Employee deleted successfully'
            ], HttpStatus::OK->value);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'Employee deletion failed',
                'error' => $e->getMessage()
            ], HttpStatus::INTERNAL_SERVER_ERROR->value);
        }
    }

    public function export(Request $request)
    {
        $employees = Employee::with('user', 'department')->get();

        $filename = 'employees_' . now()->format('Y-m-d_H-i-s') . '.csv';

        return response()->streamDownload(function () use ($employees) {
            $handle = fopen('php://output', 'w');

            // CSV headers
            fputcsv($handle, ['ID', 'Name', 'Email', 'Department', 'Phone', 'Hire Date', 'Status']);

            // CSV data
            foreach ($employees as $employee) {
                fputcsv($handle, [
                    $employee->id,
                    $employee->user->name,
                    $employee->user->email,
                    $employee->department->department_name ?? '',
                    $employee->phone,
                    $employee->hire_date,
                    $employee->status,
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
