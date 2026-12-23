<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VehicleType;
use App\Services\RolePermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehicleTypeIndexTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(RolePermissionService::class)->ensureRolesExist();
    }

    public function test_vehicle_types_index_displays_all_records_sorted_by_code_naturally(): void
    {
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        $codes = [
            '263', '10', '3', '27', '1', '2', '4', '5', '6', '7',
            '8', '9', '11', '12', '13', '14', '15', '16', '17', '18',
            '19', '20', '21', 'SUV', 'MTR',
        ];

        foreach ($codes as $code) {
            VehicleType::create([
                'name' => 'Vehicle ' . $code,
                'code' => $code,
                'is_active' => true,
            ]);
        }

        $response = $this->actingAs($owner)->get(route('vehicle-types.index'));

        $response->assertOk();
        $response->assertViewHas('vehicleTypes', function ($vehicleTypes) {
            $expectedOrder = [
                '1', '2', '3', '4', '5', '6', '7', '8', '9', '10',
                '11', '12', '13', '14', '15', '16', '17', '18', '19', '20',
                '21', '27', '263', 'MTR', 'SUV',
            ];

            return $vehicleTypes->count() === 25
                && $vehicleTypes->pluck('code')->all() === $expectedOrder;
        });

        $response->assertSeeInOrder(['Vehicle 1', 'Vehicle 3', 'Vehicle 10', 'Vehicle 27', 'Vehicle 263', 'Vehicle MTR', 'Vehicle SUV']);
    }
}
