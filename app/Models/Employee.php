<?php

namespace App\Models;

use App\Enums\EmployeeStatus;
use Carbon\CarbonInterface;
use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'employee_code',
        'first_name',
        'last_name',
        'email',
        'designation',
        'department',
        'date_of_joining',
        'status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_of_joining' => 'date',
            'status' => EmployeeStatus::class,
        ];
    }

    /**
     * BR-4: "more than" this many years of service earns the green highlight.
     */
    public const LONG_SERVICE_YEARS = 5;

    /**
     * Create an employee and give it the code EMP-<id>.
     *
     * The id only exists after the insert, so insert first and set the code in
     * the same transaction. Deriving the code from the AUTOINCREMENT id (rather
     * than "highest code + 1") means a deleted employee's code is never reused.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function createWithGeneratedCode(array $attributes): self
    {
        return DB::transaction(function () use ($attributes): self {
            $employee = static::create($attributes);
            $employee->employee_code = self::codeFor($employee->id);
            $employee->save();

            return $employee;
        });
    }

    public static function codeFor(int $id): string
    {
        return sprintf('EMP-%04d', $id);
    }

    /**
     * "First Last".
     */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): string => "{$this->first_name} {$this->last_name}");
    }

    /**
     * BR-3: whole years completed between date_of_joining and today, never negative.
     *
     * DateInterval::$y is already whole years. diffInYears() is avoided because
     * since Carbon 3 it returns a signed float.
     */
    public function yearsOfService(?CarbonInterface $today = null): int
    {
        $today = self::normalizeToday($today);

        return $this->date_of_joining->gt($today) ? 0 : $this->date_of_joining->diff($today)->y;
    }

    /**
     * BR-4: active AND joined strictly more than LONG_SERVICE_YEARS years before today.
     *
     * Exactly 5 years is not "more than" 5, hence lt() and not lte(). Plain
     * subYears() (with month overflow) is intended: 2028-02-29 minus 5 years
     * is 2023-03-01.
     */
    public function isLongServingActive(?CarbonInterface $today = null): bool
    {
        $today = self::normalizeToday($today);

        return $this->status === EmployeeStatus::Active
            && $this->date_of_joining->lt($today->subYears(self::LONG_SERVICE_YEARS));
    }

    /**
     * BR-2: "today" is a calendar date in the app timezone; the time of day plays no part.
     * Returns a fresh instance, so callers' dates are never mutated.
     */
    private static function normalizeToday(?CarbonInterface $today): CarbonInterface
    {
        return ($today ?? today())->copy()->startOfDay();
    }
}
