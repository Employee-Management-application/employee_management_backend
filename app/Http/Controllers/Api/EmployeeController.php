<?php

namespace App\Http\Controllers\Api;

use App\Enums\EmployeeStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\EmployeeRequest;
use App\Http\Resources\EmployeeResource;
use App\Models\Employee;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class EmployeeController extends Controller
{
    /**
     * GET /api/employees: every employee, longest-serving first, plus summary meta.
     */
    public function index(): AnonymousResourceCollection
    {
        $today = today();
        $employees = Employee::query()->orderBy('date_of_joining')->orderBy('id')->get();

        return EmployeeResource::collection($employees)->additional(['meta' => [
            'total' => $employees->count(),
            'active_count' => $employees->filter(fn (Employee $e) => $e->status === EmployeeStatus::Active)->count(),
            'long_serving_active_count' => $employees->filter(fn (Employee $e) => $e->isLongServingActive($today))->count(),
            'long_service_threshold_years' => Employee::LONG_SERVICE_YEARS,
            'as_of' => $today->toDateString(),
        ]]);
    }

    /**
     * GET /api/employees/{id}: one employee. Unknown id → 404 (bootstrap/app.php).
     */
    public function show(Employee $employee): EmployeeResource
    {
        return new EmployeeResource($employee);
    }

    /**
     * POST /api/employees: 201 with the new employee, code generated from its id.
     *
     * Laravel answers 201 because the model was created during this request.
     */
    public function store(EmployeeRequest $request): EmployeeResource
    {
        return new EmployeeResource(Employee::createWithGeneratedCode($request->validated()));
    }

    /**
     * PUT /api/employees/{id}: full update; the highlight is recomputed on output.
     */
    public function update(EmployeeRequest $request, Employee $employee): EmployeeResource
    {
        $employee->update($request->validated());

        return new EmployeeResource($employee->refresh());
    }

    /**
     * DELETE /api/employees/{id}: permanent delete, 204 with an empty body.
     */
    public function destroy(Employee $employee): Response
    {
        $employee->delete();

        return response()->noContent();
    }
}
