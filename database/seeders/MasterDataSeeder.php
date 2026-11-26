<?php

namespace Database\Seeders;

use App\Models\ExpenseCategory;
use App\Models\InventoryItem;
use App\Models\Service;
use App\Models\ServicePrice;
use App\Models\VehicleType;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $motor = VehicleType::firstOrCreate(
            ['code' => 'MTR'],
            ['name' => 'Motorcycle', 'description' => 'Two-wheeled vehicles', 'is_active' => true]
        );
        $smallCar = VehicleType::firstOrCreate(
            ['code' => 'SML'],
            ['name' => 'Small Car / Hatchback', 'description' => 'City cars, LCGC, hatchbacks', 'is_active' => true]
        );
        $suv = VehicleType::firstOrCreate(
            ['code' => 'SUV'],
            ['name' => 'SUV / MPV', 'description' => 'Large family cars and SUVs', 'is_active' => true]
        );

        $snowWash = Service::firstOrCreate(
            ['code' => 'SNOW-WASH'],
            ['name' => 'Snow Wash & Vacuum', 'price' => 45000, 'estimated_minutes' => 30, 'description' => 'Full exterior snow foam wash and interior vacuum', 'is_active' => true]
        );
        $waxPolish = Service::firstOrCreate(
            ['code' => 'WAX-POLISH'],
            ['name' => 'Body Wax & Polish', 'is_addon' => true, 'price' => 50000, 'estimated_minutes' => 25, 'description' => 'Protective carnauba wax coating', 'is_active' => true]
        );
        $engineClean = Service::firstOrCreate(
            ['code' => 'ENG-CLEAN'],
            ['name' => 'Engine Bay Cleaning', 'is_addon' => true, 'price' => 40000, 'estimated_minutes' => 20, 'description' => 'Safe degreaser and dressing for engine bay', 'is_active' => true]
        );

        $priceMatrix = [
            [$snowWash->id, $motor->id, 20000],
            [$snowWash->id, $smallCar->id, 45000],
            [$snowWash->id, $suv->id, 60000],
            [$waxPolish->id, $motor->id, 25000],
            [$waxPolish->id, $smallCar->id, 50000],
            [$waxPolish->id, $suv->id, 70000],
            [$engineClean->id, $smallCar->id, 40000],
            [$engineClean->id, $suv->id, 50000],
        ];

        foreach ($priceMatrix as [$serviceId, $vehicleTypeId, $price]) {
            ServicePrice::firstOrCreate(
                ['service_id' => $serviceId, 'vehicle_type_id' => $vehicleTypeId],
                ['price' => $price, 'is_active' => true]
            );
        }

        $expenseCategories = [
            ['code' => 'UTILITIES', 'name' => 'Water & Electricity', 'description' => 'Monthly PDAM and PLN bills'],
            ['code' => 'SUPPLIES', 'name' => 'Wash Chemicals & Tools', 'description' => 'Shampoo, wax, microfiber, sponges'],
            ['code' => 'INVENTORY_PURCHASE', 'name' => 'Inventory Purchase', 'description' => 'Automatic expense for inventory stock purchases'],
            ['code' => 'MAINTENANCE', 'name' => 'Equipment Maintenance', 'description' => 'High-pressure pump & compressor service'],
            ['code' => 'SALARY', 'name' => 'Staff Salary & Commission', 'description' => 'Washer commissions and staff payroll'],
        ];

        foreach ($expenseCategories as $cat) {
            ExpenseCategory::firstOrCreate(['code' => $cat['code']], [...$cat, 'is_active' => true]);
        }

        $inventoryItems = [
            ['sku' => 'CHEM-SHAMPOO', 'name' => 'Snow Wash Shampoo', 'unit' => 'ml', 'min_stock' => 1000, 'current_stock' => 10000, 'unit_cost' => 25],
            ['sku' => 'CHEM-TIRE', 'name' => 'Tire Polish Gel', 'unit' => 'ml', 'min_stock' => 500, 'current_stock' => 5000, 'unit_cost' => 40],
            ['sku' => 'CHEM-WAX', 'name' => 'Carnauba Liquid Wax', 'unit' => 'ml', 'min_stock' => 500, 'current_stock' => 3000, 'unit_cost' => 60],
            ['sku' => 'TOOL-MF', 'name' => 'Microfiber Towel 40x40', 'unit' => 'pcs', 'min_stock' => 10, 'current_stock' => 35, 'unit_cost' => 15000],
        ];

        foreach ($inventoryItems as $item) {
            InventoryItem::firstOrCreate(['sku' => $item['sku']], [...$item, 'is_active' => true]);
        }
    }
}
