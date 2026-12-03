<?php

namespace Tests\Unit;

use App\Enums\EmployeeStatus;
use App\Models\Employee;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * BR-3 (years of service) and BR-4 (long-serving active), as defined in CLAUDE.md.
 *
 * Extends Tests\TestCase so travelTo() and today() work; no database is used.
 */
class EmployeeServiceRulesTest extends TestCase
{
    /**
     * Every row of the rule's truth table and leap-day table.
     *
     * @return array<string, array{string, EmployeeStatus, string, int, bool}>
     */
    public static function ruleCases(): array
    {
        return [
            // Truth table (today = 2026-12-02)
            'active, 10 y 5 m' => ['2026-12-02', EmployeeStatus::Active, '2016-06-15', 10, true],
            'active, 5 y + 1 day' => ['2026-12-02', EmployeeStatus::Active, '2021-12-01', 5, true],
            'active, exactly 5 y' => ['2026-12-02', EmployeeStatus::Active, '2021-12-02', 5, false],
            'active, 5 y - 1 day' => ['2026-12-02', EmployeeStatus::Active, '2021-12-03', 4, false],
            'active, joined today' => ['2026-12-02', EmployeeStatus::Active, '2026-12-02', 0, false],
            'inactive, 16 y 10 m' => ['2026-12-02', EmployeeStatus::Inactive, '2010-01-10', 16, false],
            'inactive, 5 y + 1 day' => ['2026-12-02', EmployeeStatus::Inactive, '2021-12-01', 5, false],

            // Leap-day cases
            'leap: joined 2024-02-29, today 2029-02-28' => ['2029-02-28', EmployeeStatus::Active, '2024-02-29', 4, false],
            'leap: joined 2024-02-29, today 2029-03-01' => ['2029-03-01', EmployeeStatus::Active, '2024-02-29', 5, true],
            'leap: joined 2023-02-28, today 2028-02-29' => ['2028-02-29', EmployeeStatus::Active, '2023-02-28', 5, true],
            'leap: joined 2023-03-01, today 2028-02-29' => ['2028-02-29', EmployeeStatus::Active, '2023-03-01', 4, false],
        ];
    }

    #[DataProvider('ruleCases')]
    public function test_years_of_service_and_long_serving_active(
        string $today,
        EmployeeStatus $status,
        string $dateOfJoining,
        int $expectedYears,
        bool $expectedLongServingActive,
    ): void {
        $this->travelTo(Carbon::parse($today));

        $employee = Employee::factory()->make([
            'status' => $status,
            'date_of_joining' => $dateOfJoining,
        ]);

        $this->assertSame($expectedYears, $employee->yearsOfService());
        $this->assertSame($expectedLongServingActive, $employee->isLongServingActive());
    }

    #[DataProvider('ruleCases')]
    public function test_an_explicit_today_argument_gives_the_same_result(
        string $today,
        EmployeeStatus $status,
        string $dateOfJoining,
        int $expectedYears,
        bool $expectedLongServingActive,
    ): void {
        $employee = Employee::factory()->make([
            'status' => $status,
            'date_of_joining' => $dateOfJoining,
        ]);

        $this->assertSame($expectedYears, $employee->yearsOfService(Carbon::parse($today)));
        $this->assertSame($expectedLongServingActive, $employee->isLongServingActive(Carbon::parse($today)));
    }

    public function test_a_future_joining_date_gives_zero_years_and_no_highlight(): void
    {
        $this->travelTo(Carbon::parse('2026-12-02'));

        $employee = Employee::factory()->active()->joinedOn('2026-12-03')->make();

        $this->assertSame(0, $employee->yearsOfService());
        $this->assertFalse($employee->isLongServingActive());
    }

    public function test_time_of_day_plays_no_part(): void
    {
        // BR-2: the last second of the "exactly 5 years" day is still exactly 5 years.
        $this->travelTo(Carbon::parse('2026-12-02 23:59:59'));

        $exactlyFive = Employee::factory()->active()->joinedOn('2021-12-02')->make();
        $fivePlusOneDay = Employee::factory()->active()->joinedOn('2021-12-01')->make();

        $this->assertSame(5, $exactlyFive->yearsOfService());
        $this->assertFalse($exactlyFive->isLongServingActive());
        $this->assertFalse($exactlyFive->isLongServingActive(now()));
        $this->assertTrue($fivePlusOneDay->isLongServingActive());
    }

    public function test_full_name_joins_first_and_last_name(): void
    {
        $employee = Employee::factory()->make(['first_name' => 'Priya', 'last_name' => 'Sharma']);

        $this->assertSame('Priya Sharma', $employee->full_name);
    }
}
