<?php

namespace Tests\Feature;

use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Show, create, update and delete against the API contract.
 */
class EmployeeCrudTest extends TestCase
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

        $this->travelTo(Carbon::parse('2026-12-03'));
    }

    // ---------------------------------------------------------------- show

    public function test_show_returns_one_employee_with_exactly_the_contract_keys(): void
    {
        $employee = Employee::factory()->active()->joinedOn('2016-06-15')->create();

        $response = $this->getJson("/api/employees/{$employee->id}")->assertOk();

        $this->assertSame(['data'], array_keys($response->json()));
        $this->assertSame(self::ITEM_KEYS, array_keys($response->json('data')));
        $this->assertSame($employee->id, $response->json('data.id'));
        $this->assertSame(10, $response->json('data.years_of_service'));
        $this->assertTrue($response->json('data.is_long_serving_active'));
    }

    public function test_show_of_an_unknown_id_is_a_message_only_404(): void
    {
        $this->getJson('/api/employees/999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Employee not found.']);
    }

    // -------------------------------------------------------------- create

    public function test_store_creates_an_employee_matching_the_contract_example(): void
    {
        Employee::factory()->count(29)->create();
        $nextId = Employee::max('id') + 1;

        $response = $this->postJson('/api/employees', self::payload())->assertCreated();

        $expected = json_decode(self::CREATE_RESPONSE_EXAMPLE, true);
        $expected['data']['id'] = $nextId;
        $expected['data']['employee_code'] = sprintf('EMP-%04d', $nextId);

        $this->assertSame($expected, $response->json());
        $this->assertDatabaseHas('employees', [
            'id' => $nextId,
            'employee_code' => sprintf('EMP-%04d', $nextId),
            'email' => 'anita.desai@example.com',
        ]);
    }

    public function test_store_trims_strings_and_lower_cases_the_email(): void
    {
        $response = $this->postJson('/api/employees', self::payload([
            'first_name' => '  Anita ',
            'email' => '  Anita.Desai@Example.COM ',
        ]))->assertCreated();

        $this->assertSame('Anita', $response->json('data.first_name'));
        $this->assertSame('anita.desai@example.com', $response->json('data.email'));
        $this->assertDatabaseHas('employees', ['email' => 'anita.desai@example.com']);
    }

    public function test_store_ignores_read_only_and_unknown_fields(): void
    {
        $response = $this->postJson('/api/employees', self::payload([
            'id' => 999,
            'employee_code' => 'EMP-9999',
            'full_name' => 'Somebody Else',
            'years_of_service' => 99,
            'is_long_serving_active' => false,
            'salary' => 1_000_000,
        ]))->assertCreated();

        $id = $response->json('data.id');
        $this->assertNotSame(999, $id);
        $this->assertSame(sprintf('EMP-%04d', $id), $response->json('data.employee_code'));
        $this->assertSame('Anita Desai', $response->json('data.full_name'));
        $this->assertSame(7, $response->json('data.years_of_service'));
        $this->assertTrue($response->json('data.is_long_serving_active'));
        $this->assertSame(self::ITEM_KEYS, array_keys($response->json('data')));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function editableFields(): array
    {
        return [
            'first_name' => ['first_name'],
            'last_name' => ['last_name'],
            'email' => ['email'],
            'designation' => ['designation'],
            'department' => ['department'],
            'date_of_joining' => ['date_of_joining'],
            'status' => ['status'],
        ];
    }

    #[DataProvider('editableFields')]
    public function test_store_requires_every_editable_field(string $field): void
    {
        $payload = self::payload();
        unset($payload[$field]);

        $this->postJson('/api/employees', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field]);

        $this->assertDatabaseCount('employees', 0);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidValues(): array
    {
        return [
            'invalid email' => [['email' => 'not-an-email'], 'email'],
            'unknown status' => [['status' => 'retired'], 'status'],
            'joining date tomorrow' => [['date_of_joining' => '2026-12-04'], 'date_of_joining'],
            'impossible date' => [['date_of_joining' => '2021-02-30'], 'date_of_joining'],
            'wrong date format' => [['date_of_joining' => '03/12/2026'], 'date_of_joining'],
            'name too long' => [['first_name' => str_repeat('a', 101)], 'first_name'],
            'blank designation' => [['designation' => '   '], 'designation'],
            'email too long' => [['email' => str_repeat('a', 180).'@example.com'], 'email'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidValues')]
    public function test_store_rejects_invalid_values(array $overrides, string $field): void
    {
        $this->postJson('/api/employees', self::payload($overrides))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field]);

        $this->assertDatabaseCount('employees', 0);
    }

    public function test_store_rejects_a_duplicate_email_whatever_its_case(): void
    {
        Employee::factory()->create(['email' => 'priya.sharma@example.com']);

        $this->postJson('/api/employees', self::payload(['email' => 'PRIYA.SHARMA@example.com']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_a_422_body_has_only_message_and_errors(): void
    {
        $response = $this->postJson('/api/employees', [])->assertUnprocessable();

        $this->assertSame(['message', 'errors'], array_keys($response->json()));
        $this->assertEqualsCanonicalizing(
            ['first_name', 'last_name', 'email', 'designation', 'department', 'date_of_joining', 'status'],
            array_keys($response->json('errors')),
        );
    }

    public function test_store_applies_the_five_year_boundary(): void
    {
        $today = $this->postJson('/api/employees', self::payload([
            'email' => 'today@example.com', 'date_of_joining' => '2026-12-03',
        ]))->assertCreated();
        $this->assertSame(0, $today->json('data.years_of_service'));
        $this->assertFalse($today->json('data.is_long_serving_active'));

        $exactlyFive = $this->postJson('/api/employees', self::payload([
            'email' => 'exactly.five@example.com', 'date_of_joining' => '2021-12-03',
        ]))->assertCreated();
        $this->assertSame(5, $exactlyFive->json('data.years_of_service'));
        $this->assertFalse($exactlyFive->json('data.is_long_serving_active'));

        $justOver = $this->postJson('/api/employees', self::payload([
            'email' => 'just.over@example.com', 'date_of_joining' => '2021-12-02',
        ]))->assertCreated();
        $this->assertSame(5, $justOver->json('data.years_of_service'));
        $this->assertTrue($justOver->json('data.is_long_serving_active'));
    }

    public function test_the_not_in_the_future_check_follows_the_application_clock(): void
    {
        $this->travelTo(Carbon::parse('2030-06-15'));

        $this->postJson('/api/employees', self::payload(['date_of_joining' => '2030-06-15']))
            ->assertCreated();

        $this->postJson('/api/employees', self::payload([
            'email' => 'tomorrow@example.com', 'date_of_joining' => '2030-06-16',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date_of_joining']);
    }

    // -------------------------------------------------------------- update

    public function test_update_recomputes_the_highlight_when_the_status_changes(): void
    {
        $employee = Employee::factory()->active()->joinedOn('2016-12-03')->create();
        $this->assertTrue($this->getJson("/api/employees/{$employee->id}")->json('data.is_long_serving_active'));

        $response = $this->putJson(
            "/api/employees/{$employee->id}",
            self::payloadFrom($employee, ['status' => 'inactive']),
        )->assertOk();

        $this->assertSame('inactive', $response->json('data.status'));
        $this->assertSame(10, $response->json('data.years_of_service'));
        $this->assertFalse($response->json('data.is_long_serving_active'));
    }

    public function test_update_to_exactly_five_years_is_not_highlighted(): void
    {
        $employee = Employee::factory()->active()->joinedOn('2012-01-01')->create();

        $response = $this->putJson(
            "/api/employees/{$employee->id}",
            self::payloadFrom($employee, ['date_of_joining' => '2021-12-03']),
        )->assertOk();

        $this->assertSame('2021-12-03', $response->json('data.date_of_joining'));
        $this->assertFalse($response->json('data.is_long_serving_active'));
    }

    public function test_update_keeps_its_own_email_but_rejects_another_employees(): void
    {
        $employee = Employee::factory()->create(['email' => 'own@example.com']);
        Employee::factory()->create(['email' => 'taken@example.com']);

        $this->putJson("/api/employees/{$employee->id}", self::payloadFrom($employee, ['designation' => 'Lead']))
            ->assertOk()
            ->assertJsonPath('data.email', 'own@example.com')
            ->assertJsonPath('data.designation', 'Lead');

        $this->putJson("/api/employees/{$employee->id}", self::payloadFrom($employee, ['email' => 'Taken@Example.com']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_update_requires_every_editable_field(): void
    {
        $employee = Employee::factory()->create();
        $payload = self::payloadFrom($employee);
        unset($payload['designation']);

        $this->putJson("/api/employees/{$employee->id}", $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['designation']);
    }

    public function test_update_of_an_unknown_id_is_a_404(): void
    {
        $this->putJson('/api/employees/999', self::payload())
            ->assertNotFound()
            ->assertExactJson(['message' => 'Employee not found.']);
    }

    public function test_update_never_changes_the_employee_code(): void
    {
        $employee = Employee::factory()->create(['employee_code' => 'EMP-0042']);

        $this->putJson(
            "/api/employees/{$employee->id}",
            self::payloadFrom($employee, ['employee_code' => 'EMP-9999']),
        )
            ->assertOk()
            ->assertJsonPath('data.employee_code', 'EMP-0042');

        $this->assertSame('EMP-0042', $employee->fresh()->employee_code);
    }

    // -------------------------------------------------------------- delete

    public function test_destroy_returns_204_and_removes_the_employee(): void
    {
        $keep = Employee::factory()->active()->joinedOn('2010-01-01')->create();
        $remove = Employee::factory()->active()->joinedOn('2012-01-01')->create();

        $this->deleteJson("/api/employees/{$remove->id}")->assertNoContent();

        $this->getJson("/api/employees/{$remove->id}")->assertNotFound();
        $list = $this->getJson('/api/employees')->assertOk();
        $this->assertSame([$keep->id], $list->json('data.*.id'));
        $this->assertSame(1, $list->json('meta.total'));
        $this->assertSame(1, $list->json('meta.long_serving_active_count'));
    }

    public function test_destroy_has_an_empty_body(): void
    {
        $employee = Employee::factory()->create();

        $response = $this->deleteJson("/api/employees/{$employee->id}")->assertNoContent();

        $this->assertSame('', $response->getContent());
    }

    public function test_destroy_of_an_unknown_id_is_a_404(): void
    {
        $this->deleteJson('/api/employees/999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Employee not found.']);
    }

    public function test_ids_and_codes_of_deleted_employees_are_never_reused(): void
    {
        $first = $this->postJson('/api/employees', self::payload(['email' => 'first@example.com']))->json('data');
        $second = $this->postJson('/api/employees', self::payload(['email' => 'second@example.com']))->json('data');

        $this->deleteJson("/api/employees/{$second['id']}")->assertNoContent();
        $third = $this->postJson('/api/employees', self::payload(['email' => 'third@example.com']))->json('data');

        $this->assertGreaterThan($second['id'], $third['id']);
        $this->assertNotSame($second['employee_code'], $third['employee_code']);
        $this->assertNotSame($first['employee_code'], $third['employee_code']);
    }

    // ---------------------------------------------------------- errors, CORS

    public function test_4xx_bodies_are_message_only_even_in_debug_mode(): void
    {
        config(['app.debug' => true]);

        $this->getJson('/api/does-not-exist')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Not found.']);

        $this->getJson('/api/employees/999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Employee not found.']);

        $methodNotAllowed = $this->deleteJson('/api/employees')->assertStatus(405);
        $this->assertSame(['message'], array_keys($methodNotAllowed->json()));
    }

    public function test_a_cors_preflight_allows_write_requests(): void
    {
        $response = $this->call('OPTIONS', '/api/employees/1', server: [
            'HTTP_ORIGIN' => 'http://localhost:60765',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'DELETE',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'content-type',
        ]);

        $response->assertNoContent();
        $response->assertHeader('Access-Control-Allow-Origin', '*');
        $this->assertStringContainsStringIgnoringCase('DELETE', $response->headers->get('Access-Control-Allow-Methods'));
        $this->assertStringContainsStringIgnoringCase('content-type', $response->headers->get('Access-Control-Allow-Headers'));
    }

    // ------------------------------------------------------------- helpers

    /**
     * A valid POST body, with optional overrides.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private static function payload(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Anita',
            'last_name' => 'Desai',
            'email' => 'anita.desai@example.com',
            'designation' => 'Product Manager',
            'department' => 'Product',
            'date_of_joining' => '2019-06-17',
            'status' => 'active',
        ], $overrides);
    }

    /**
     * A full PUT body built from an existing employee, with optional overrides.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private static function payloadFrom(Employee $employee, array $overrides = []): array
    {
        return array_merge([
            'first_name' => $employee->first_name,
            'last_name' => $employee->last_name,
            'email' => $employee->email,
            'designation' => $employee->designation,
            'department' => $employee->department,
            'date_of_joining' => $employee->date_of_joining->toDateString(),
            'status' => $employee->status->value,
        ], $overrides);
    }

    /**
     * The expected 201 Created body (id and code are
     * replaced with the next id in the test).
     */
    private const CREATE_RESPONSE_EXAMPLE = <<<'JSON'
        {
          "data": {
            "id": 30,
            "employee_code": "EMP-0030",
            "first_name": "Anita",
            "last_name": "Desai",
            "full_name": "Anita Desai",
            "email": "anita.desai@example.com",
            "designation": "Product Manager",
            "department": "Product",
            "date_of_joining": "2019-06-17",
            "status": "active",
            "years_of_service": 7,
            "is_long_serving_active": true
          }
        }
        JSON;
}
