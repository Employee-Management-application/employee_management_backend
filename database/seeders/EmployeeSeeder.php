<?php

namespace Database\Seeders;

use App\Enums\EmployeeStatus;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Seeder;

/**
 * Every date is relative to the day the seeder runs, so the
 * boundary rows show the right highlight whenever the demo is seeded.
 */
class EmployeeSeeder extends Seeder
{
    /**
     * Number of extra factory employees after the fixed boundary rows.
     */
    public const FACTORY_COUNT = 20;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $fixed = $this->boundaryEmployees();

        foreach ($fixed as $index => $attributes) {
            Employee::query()->create($attributes + [
                'employee_code' => self::code($index + 1),
                'email' => strtolower("{$attributes['first_name']}.{$attributes['last_name']}@example.com"),
            ]);
        }

        // Stable output between runs: fixed seed, and a fresh unique() memory.
        fake()->seed(2026);
        fake()->unique(true);

        Employee::factory()
            ->count(self::FACTORY_COUNT)
            ->sequence(fn (Sequence $sequence) => ['employee_code' => self::code(count($fixed) + $sequence->index + 1)])
            ->create();
    }

    /**
     * The fixed boundary employees, in order (EMP-0001 onwards).
     *
     * Plain subYears() is used, exactly like Employee::isLongServingActive(), so the
     * boundary rows stay on the correct side of the rule on leap days too.
     *
     * @return list<array<string, mixed>>
     */
    private function boundaryEmployees(): array
    {
        $today = today();
        $active = EmployeeStatus::Active;
        $inactive = EmployeeStatus::Inactive;

        $row = fn (string $first, string $last, string $designation, string $department, EmployeeStatus $status, $joined): array => [
            'first_name' => $first,
            'last_name' => $last,
            'designation' => $designation,
            'department' => $department,
            'status' => $status,
            'date_of_joining' => $joined->toDateString(),
        ];

        return [
            // Highlighted: clearly long-serving.
            $row('Ananya', 'Iyer', 'Engineering Manager', 'Engineering', $active, $today->copy()->subYears(12)),
            $row('Rohan', 'Kapoor', 'Finance Manager', 'Finance', $active, $today->copy()->subYears(8)),
            // Highlighted: just over the boundary (5 years + 1 day).
            $row('Meera', 'Pillai', 'Senior Engineer', 'Engineering', $active, $today->copy()->subYears(5)->subDay()),
            // NOT highlighted: exactly 5 years is not "more than" 5.
            $row('Karthik', 'Rao', 'QA Engineer', 'Engineering', $active, $today->copy()->subYears(5)),
            // Not highlighted: just under the boundary (5 years - 1 day).
            $row('Neha', 'Gupta', 'HR Manager', 'Human Resources', $active, $today->copy()->subYears(5)->addDay()),
            // Not highlighted: short tenure.
            $row('Aditya', 'Singh', 'Sales Executive', 'Sales', $active, $today->copy()->subYears(2)),
            // Not highlighted: new joiner, 0 years.
            $row('Divya', 'Menon', 'Marketing Executive', 'Marketing', $active, $today->copy()),
            // NOT highlighted: long tenure but inactive.
            $row('Suresh', 'Reddy', 'Operations Manager', 'Operations', $inactive, $today->copy()->subYears(10)),
            // Not highlighted: inactive, short tenure.
            $row('Kavya', 'Joshi', 'Support Executive', 'Customer Support', $inactive, $today->copy()->subYears(3)),
        ];
    }

    private static function code(int $number): string
    {
        return sprintf('EMP-%04d', $number);
    }
}
