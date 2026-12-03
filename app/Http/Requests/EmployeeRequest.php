<?php

namespace App\Http\Requests;

use App\Enums\EmployeeStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * The seven editable fields for POST and PUT.
 *
 * Only validated() is saved, so read-only fields (id, employee_code, ...) and
 * unknown keys are ignored. Strings arrive already trimmed, and blank strings
 * as null, thanks to Laravel's global TrimStrings and
 * ConvertEmptyStringsToNull middleware.
 */
class EmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // No authentication in this app.
    }

    /**
     * Emails are compared and stored lower-case, so "Priya@x.com" and
     * "priya@x.com" count as the same address.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'string',
                'email',
                'max:191',
                // On update, the employee's own address does not count as taken.
                Rule::unique('employees', 'email')->ignore($this->route('employee')),
            ],
            'designation' => ['required', 'string', 'max:100'],
            'department' => ['required', 'string', 'max:100'],
            // "today" is the application clock and timezone (BR-2).
            'date_of_joining' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'status' => ['required', Rule::enum(EmployeeStatus::class)],
        ];
    }
}
