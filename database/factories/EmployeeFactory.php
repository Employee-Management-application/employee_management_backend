<?php

namespace Database\Factories;

use App\Enums\EmployeeStatus;
use App\Models\Employee;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    /**
     * Realistic department => designation pairs.
     *
     * @var array<string, list<string>>
     */
    public const DESIGNATIONS = [
        'Engineering' => ['Software Engineer', 'Senior Engineer', 'QA Engineer', 'DevOps Engineer', 'Engineering Manager'],
        'Finance' => ['Accountant', 'Senior Accountant', 'Financial Analyst', 'Finance Manager'],
        'Human Resources' => ['HR Executive', 'Recruiter', 'HR Manager'],
        'Sales' => ['Sales Executive', 'Account Manager', 'Sales Manager'],
        'Marketing' => ['Marketing Executive', 'Content Strategist', 'Marketing Manager'],
        'Operations' => ['Operations Analyst', 'Logistics Coordinator', 'Operations Manager'],
        'Customer Support' => ['Support Executive', 'Support Team Lead', 'Customer Success Manager'],
    ];

    /**
     * Define the model's default state.
     *
     * Uses the fake() helper (not $this->faker) so that fake()->seed() in the
     * seeder makes the output repeatable.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Unique first names keep the derived emails unique.
        $firstName = fake()->unique()->firstName();
        $lastName = fake()->lastName();
        $department = fake()->randomElement(array_keys(self::DESIGNATIONS));

        return [
            'employee_code' => fake()->unique()->numerify('EMP-####'),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => Str::of("{$firstName}.{$lastName}")->ascii()->lower()->replaceMatches('/[^a-z.]/', '')
                .'@example.com',
            'designation' => fake()->randomElement(self::DESIGNATIONS[$department]),
            'department' => $department,
            // Relative to today() (not strtotime's 'now') so travelTo() in tests is respected.
            'date_of_joining' => fake()->dateTimeBetween(today()->subYears(15), today())->format('Y-m-d'),
            'status' => fake()->boolean(80) ? EmployeeStatus::Active : EmployeeStatus::Inactive,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (): array => ['status' => EmployeeStatus::Active]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['status' => EmployeeStatus::Inactive]);
    }

    public function joinedOn(DateTimeInterface|string $date): static
    {
        return $this->state(fn (): array => ['date_of_joining' => $date]);
    }
}
