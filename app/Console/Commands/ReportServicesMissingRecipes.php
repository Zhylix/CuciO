<?php

namespace App\Console\Commands;

use App\Models\Service;
use App\Support\Currency;
use Illuminate\Console\Command;

class ReportServicesMissingRecipes extends Command
{
    protected $signature = 'services:report-missing-recipes';

    protected $description = 'List services that do not have any inventory recipes configured (read-only)';

    public function handle(): int
    {
        $services = Service::with('vehicleType')
            ->doesntHave('recipes')
            ->orderBy('name')
            ->get();

        if ($services->isEmpty()) {
            $this->info('All services have inventory recipes configured.');

            return self::SUCCESS;
        }

        $rows = $services->map(fn (Service $service): array => [
            $service->id,
            $service->code,
            $service->name,
            $service->vehicleType?->name ?? 'All',
            Currency::idr($service->price),
            $service->is_active ? 'Active' : 'Inactive',
        ])->all();

        $this->table(
            ['ID', 'Code', 'Name', 'Vehicle Type', 'Price', 'Status'],
            $rows
        );

        $this->warn(sprintf('Found %d service(s) without inventory recipes.', $services->count()));

        return self::SUCCESS;
    }
}
