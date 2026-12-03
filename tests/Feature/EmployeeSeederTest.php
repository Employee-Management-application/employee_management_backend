<?php

namespace Tests\Feature;

use App\Models\Employee;
use Database\Seeders\EmployeeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The seeded boundary rows behave as the seeder's table says.
 */
class EmployeeSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Seeding days to check, including a leap day where subYears() overflows.
     *
     * The second element overrides years_of_service where the calendar makes it
     * differ. On 2028-02-29, "today - N years" overflows to 1 March whenever the
     * target year has no 29 February, which is one day short of N whole years:
     * e.g. "today - 5 years" is 2023-03-01, only 4 whole years (as in the
     * leap-day cases of EmployeeServiceRulesTest). The highlights are unaffected, because the
     * seeder uses the same subYears() as the rule.
     *
     * @return array<string, array{string, array<string, int>}>
     */
    public static function seedingDays(): array
    {
        return [
            'ordinary day' => ['2026-12-02', []],
            'leap day' => ['2028-02-29', ['EMP-0004' => 4, 'EMP-0006' => 1, 'EMP-0008' => 9, 'EMP-0009' => 2]],
            'day after a leap day' => ['2029-03-01', []],
        ];
    }

    /**
     * @param  array<string, int>  $yearsOverrides
     */
    #[DataProvider('seedingDays')]
    public function test_boundary_employees_are_highlighted_as_the_spec_table_says(string $day, array $yearsOverrides): void
    {
        $this->travelTo(Carbon::parse($day));

        $this->seed();

        // employee_code => [status, years_of_service, is_long_serving_active]
        $expected = [
            'EMP-0001' => ['active', 12, true],    // today - 12 years
            'EMP-0002' => ['active', 8, true],     // today - 8 years
            'EMP-0003' => ['active', 5, true],     // today - 5 years - 1 day: just over
            'EMP-0004' => ['active', 5, false],    // today - 5 years: exactly 5, not more
            'EMP-0005' => ['active', 4, false],    // today - 5 years + 1 day: just under
            'EMP-0006' => ['active', 2, false],    // today - 2 years
            'EMP-0007' => ['active', 0, false],    // today: new joiner
            'EMP-0008' => ['inactive', 10, false], // long tenure but inactive
            'EMP-0009' => ['inactive', 3, false],  // inactive, short tenure
        ];

        foreach ($expected as $code => [$status, $years, $highlighted]) {
            $years = $yearsOverrides[$code] ?? $years;
            $employee = Employee::query()->where('employee_code', $code)->sole();

            $this->assertSame($status, $employee->status->value, $code);
            $this->assertSame($years, $employee->yearsOfService(), $code);
            $this->assertSame($highlighted, $employee->isLongServingActive(), $code);
        }
    }

    public function test_the_api_shows_the_seeded_boundary_rows_correctly(): void
    {
        $this->travelTo(Carbon::parse('2026-12-02'));
        $this->seed();

        $byCode = collect($this->getJson('/api/employees')->assertOk()->json('data'))->keyBy('employee_code');

        $this->assertTrue($byCode['EMP-0003']['is_long_serving_active']);   // 5 years + 1 day
        $this->assertFalse($byCode['EMP-0004']['is_long_serving_active']);  // exactly 5 years
        $this->assertFalse($byCode['EMP-0008']['is_long_serving_active']);  // inactive, 10 years
    }

    public function test_it_seeds_the_fixed_rows_plus_factory_rows_with_a_continuous_code_sequence(): void
    {
        $this->seed();

        $total = 9 + EmployeeSeeder::FACTORY_COUNT;
        $expectedCodes = array_map(fn (int $n) => sprintf('EMP-%04d', $n), range(1, $total));

        $this->assertSame($expectedCodes, Employee::query()->orderBy('employee_code')->pluck('employee_code')->all());
        $this->assertSame($total, Employee::query()->distinct()->count('email'));
        $this->assertSame(0, Employee::query()->whereDate('date_of_joining', '>', today())->count());
        $this->assertGreaterThan(0, Employee::query()->where('status', 'inactive')->count());
    }

    public function test_seeding_is_repeatable(): void
    {
        $this->travelTo(Carbon::parse('2026-12-02'));

        $this->seed();
        $first = $this->snapshot();

        Employee::query()->delete();
        $this->seed();

        $this->assertSame($first, $this->snapshot());
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function snapshot(): array
    {
        return Employee::query()
            ->orderBy('employee_code')
            ->get()
            ->map(fn (Employee $e) => $e->only([
                'employee_code', 'first_name', 'last_name', 'email',
                'designation', 'department', 'status',
            ]) + ['date_of_joining' => $e->date_of_joining->toDateString()])
            ->all();
    }
}
