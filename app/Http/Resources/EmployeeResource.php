<?php

namespace App\Http\Resources;

use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One item of `data[]` in the API: exactly these 12 fields, in this order.
 *
 * @mixin Employee
 */
class EmployeeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_code' => $this->employee_code,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'designation' => $this->designation,
            'department' => $this->department,
            'date_of_joining' => $this->date_of_joining->toDateString(),
            'status' => $this->status->value,
            'years_of_service' => $this->yearsOfService(),
            'is_long_serving_active' => $this->isLongServingActive(),
        ];
    }
}
