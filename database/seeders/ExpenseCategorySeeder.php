<?php

namespace Database\Seeders;

use App\Models\ExpenseCategory;
use Illuminate\Database\Seeder;

class ExpenseCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Bahan Habis Pakai',
                'code' => 'SUPPLIES',
                'description' => 'Sabun, sampo, wax, pewangi, dan bahan cuci habis pakai',
                'is_active' => true,
            ],
            [
                'name' => 'Listrik',
                'code' => 'ELECTRICITY',
                'description' => 'Tagihan listrik dan token PLN',
                'is_active' => true,
            ],
            [
                'name' => 'Air',
                'code' => 'WATER',
                'description' => 'Tagihan PDAM dan suplai air bersih',
                'is_active' => true,
            ],
            [
                'name' => 'Gaji & Upah',
                'code' => 'SALARY_WAGES',
                'description' => 'Gaji pokok, tunjangan, dan upah karyawan',
                'is_active' => true,
            ],
            [
                'name' => 'Sewa Tempat',
                'code' => 'RENT',
                'description' => 'Biaya sewa lahan atau bangunan cucian',
                'is_active' => true,
            ],
            [
                'name' => 'Perawatan Alat',
                'code' => 'EQUIPMENT_MAINTENANCE',
                'description' => 'Servis mesin steam, kompresor, vacuum, dan peralatan cuci',
                'is_active' => true,
            ],
            [
                'name' => 'Transportasi',
                'code' => 'TRANSPORT',
                'description' => 'BBM, ongkos kirim, dan transportasi operasional',
                'is_active' => true,
            ],
            [
                'name' => 'Pemasaran',
                'code' => 'MARKETING',
                'description' => 'Promosi, spanduk, iklan, dan diskon pelanggan',
                'is_active' => true,
            ],
            [
                'name' => 'Lain-lain',
                'code' => 'OTHER',
                'description' => 'Pengeluaran operasional lainnya',
                'is_active' => true,
            ],
        ];

        foreach ($categories as $category) {
            ExpenseCategory::updateOrCreate(
                ['name' => $category['name']],
                [
                    'code' => $category['code'],
                    'description' => $category['description'],
                    'is_active' => $category['is_active'],
                ]
            );
        }
    }
}
