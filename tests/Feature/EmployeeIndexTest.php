<?php

namespace Tests\Feature;

use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * GET /api/employees against the API contract.
 */
class EmployeeIndexTest extends TestCase
{
    use RefreshDatabase;

    private const ITEM_KEYS = [
        'id',
        'employee_code',
        'first_name',
        'last_name',
        'full_name',
        'email',
        'designation',
        'department',
        'date_of_joining',
        'status',
        'years_of_service',
        'is_long_serving_active',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-02'));
    }

    public function test_it_returns_200_with_a_json_content_type(): void
    {
        Employee::factory()->count(3)->create();

        $this->getJson('/api/employees')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json');
    }

    public function test_every_item_has_exactly_the_contract_keys_with_the_right_types(): void
    {
        Employee::factory()->count(5)->create();
        Employee::factory()->inactive()->create();

        $data = $this->getJson('/api/employees')->assertOk()->json('data');

        $this->assertCount(6, $data);

        foreach ($data as $item) {
            $this->assertSame(self::ITEM_KEYS, array_keys($item));

            $this->assertIsInt($item['id']);
            $this->assertMatchesRegularExpression('/^EMP-\d{4}$/', $item['employee_code']);
            $this->assertIsString($item['first_name']);
            $this->assertIsString($item['last_name']);
            $this->assertSame("{$item['first_name']} {$item['last_name']}", $item['full_name']);
            $this->assertIsString($item['email']);
            $this->assertIsString($item['designation']);
            $this->assertIsString($item['department']);
            $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $item['date_of_joining']);
            $this->assertContains($item['status'], ['active', 'inactive']);
            $this->assertIsInt($item['years_of_service']);
            $this->assertGreaterThanOrEqual(0, $item['years_of_service']);
            $this->assertIsBool($item['is_long_serving_active']);
        }
    }

    public function test_items_are_ordered_by_date_of_joining_then_id(): void
    {
        $c = Employee::factory()->joinedOn('2020-05-01')->create();
        $a = Employee::factory()->joinedOn('2012-01-01')->create();
        $d = Employee::factory()->joinedOn('2024-09-30')->create();
        $b1 = Employee::factory()->joinedOn('2018-03-15')->create();
        $b2 = Employee::factory()->joinedOn('2018-03-15')->create();

        $ids = $this->getJson('/api/employees')->assertOk()->json('data.*.id');

        $this->assertSame([$a->id, $b1->id, $b2->id, $c->id, $d->id], $ids);
    }

    public function test_is_long_serving_active_follows_the_strict_five_year_rule(): void
    {
        $justOver = Employee::factory()->active()->joinedOn('2021-12-01')->create();
        $exactlyFive = Employee::factory()->active()->joinedOn('2021-12-02')->create();
        $inactiveTen = Employee::factory()->inactive()->joinedOn('2016-12-02')->create();

        $byId = collect($this->getJson('/api/employees')->assertOk()->json('data'))->keyBy('id');

        $this->assertTrue($byId[$justOver->id]['is_long_serving_active']);
        $this->assertSame(5, $byId[$justOver->id]['years_of_service']);

        $this->assertFalse($byId[$exactlyFive->id]['is_long_serving_active']);
        $this->assertSame(5, $byId[$exactlyFive->id]['years_of_service']);

        $this->assertFalse($byId[$inactiveTen->id]['is_long_serving_active']);
        $this->assertSame(10, $byId[$inactiveTen->id]['years_of_service']);
    }

    public function test_meta_has_the_right_counts_threshold_and_as_of(): void
    {
        Employee::factory()->active()->joinedOn('2010-01-01')->create();   // highlighted
        Employee::factory()->active()->joinedOn('2021-12-01')->create();   // highlighted
        Employee::factory()->active()->joinedOn('2021-12-02')->create();   // exactly 5 y
        Employee::factory()->active()->joinedOn('2025-01-01')->create();
        Employee::factory()->inactive()->joinedOn('2008-01-01')->create(); // inactive

        $meta = $this->getJson('/api/employees')->assertOk()->json('meta');

        $this->assertSame([
            'total' => 5,
            'active_count' => 4,
            'long_serving_active_count' => 2,
            'long_service_threshold_years' => 5,
            'as_of' => '2026-12-02',
        ], $meta);
    }

    public function test_an_empty_table_gives_empty_data_and_zero_counts(): void
    {
        $this->getJson('/api/employees')
            ->assertOk()
            ->assertExactJson([
                'data' => [],
                'meta' => [
                    'total' => 0,
                    'active_count' => 0,
                    'long_serving_active_count' => 0,
                    'long_service_threshold_years' => 5,
                    'as_of' => '2026-12-02',
                ],
            ]);
    }

    public function test_it_matches_the_contract_example_exactly(): void
    {
        $rows = [
            [1, 'EMP-0001', 'Arjun', 'Mehta', 'Senior Accountant', 'Finance', '2016-01-18', 'inactive'],
            [2, 'EMP-0002', 'Priya', 'Sharma', 'Engineering Manager', 'Engineering', '2017-04-10', 'active'],
            [3, 'EMP-0003', 'Sara', 'Thomas', 'QA Engineer', 'Engineering', '2021-12-02', 'active'],
            [4, 'EMP-0004', 'Rahul', 'Verma', 'Support Executive', 'Customer Support', '2024-07-01', 'active'],
        ];

        // Created in reverse to prove the ordering comes from the query, not insertion order.
        foreach (array_reverse($rows) as [$id, $code, $first, $last, $designation, $department, $joined, $status]) {
            Employee::factory()->create([
                'id' => $id,
                'employee_code' => $code,
                'first_name' => $first,
                'last_name' => $last,
                'email' => strtolower("{$first}.{$last}@example.com"),
                'designation' => $designation,
                'department' => $department,
                'date_of_joining' => $joined,
                'status' => $status,
            ]);
        }

        $response = $this->getJson('/api/employees')->assertOk();

        $this->assertSame(json_decode(self::CONTRACT_EXAMPLE, true), $response->json());
    }

    public function test_cross_origin_requests_get_an_allow_origin_header(): void
    {
        $this->getJson('/api/employees', ['Origin' => 'http://localhost:5173'])
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', '*');
    }

    public function test_an_unknown_api_route_returns_a_json_404(): void
    {
        // Plain get() without an Accept header: api/* must render JSON on its own.
        $this->get('/api/does-not-exist')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonStructure(['message']);
    }

    /**
     * The expected 200 OK body, field for field.
     */
    private const CONTRACT_EXAMPLE = <<<'JSON'
        {
          "data": [
            {
              "id": 1,
              "employee_code": "EMP-0001",
              "first_name": "Arjun",
              "last_name": "Mehta",
              "full_name": "Arjun Mehta",
              "email": "arjun.mehta@example.com",
              "designation": "Senior Accountant",
              "department": "Finance",
              "date_of_joining": "2016-01-18",
              "status": "inactive",
              "years_of_service": 10,
              "is_long_serving_active": false
            },
            {
              "id": 2,
              "employee_code": "EMP-0002",
              "first_name": "Priya",
              "last_name": "Sharma",
              "full_name": "Priya Sharma",
              "email": "priya.sharma@example.com",
              "designation": "Engineering Manager",
              "department": "Engineering",
              "date_of_joining": "2017-04-10",
              "status": "active",
              "years_of_service": 9,
              "is_long_serving_active": true
            },
            {
              "id": 3,
              "employee_code": "EMP-0003",
              "first_name": "Sara",
              "last_name": "Thomas",
              "full_name": "Sara Thomas",
              "email": "sara.thomas@example.com",
              "designation": "QA Engineer",
              "department": "Engineering",
              "date_of_joining": "2021-12-02",
              "status": "active",
              "years_of_service": 5,
              "is_long_serving_active": false
            },
            {
              "id": 4,
              "employee_code": "EMP-0004",
              "first_name": "Rahul",
              "last_name": "Verma",
              "full_name": "Rahul Verma",
              "email": "rahul.verma@example.com",
              "designation": "Support Executive",
              "department": "Customer Support",
              "date_of_joining": "2024-07-01",
              "status": "active",
              "years_of_service": 2,
              "is_long_serving_active": false
            }
          ],
          "meta": {
            "total": 4,
            "active_count": 3,
            "long_serving_active_count": 1,
            "long_service_threshold_years": 5,
            "as_of": "2026-12-02"
          }
        }
        JSON;
}
