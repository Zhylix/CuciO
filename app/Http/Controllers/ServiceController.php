<?php

namespace App\Http\Controllers;

use App\Http\Requests\Service\StoreServiceRequest;
use App\Http\Requests\Service\UpdateServiceRequest;
use App\Models\InventoryItem;
use App\Models\Service;
use App\Models\VehicleType;
use App\Services\ServiceCatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function __construct(
        private readonly ServiceCatalogService $serviceCatalog
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Service::class);

        $services = Service::with(['vehicleType', 'recipes.inventoryItem'])
            ->where('code', 'not like', 'VT_BASE_%')
            ->orderBy('is_addon')
            ->orderBy('name')
            ->paginate(20);

        return view('services.index', compact('services'));
    }

    public function create(): View
    {
        Gate::authorize('create', Service::class);

        $vehicleTypes = VehicleType::where('is_active', true)->orderBy('name')->get();
        $inventoryItems = InventoryItem::where('is_active', true)->orderBy('name')->get();

        return view('services.form', [
            'service' => new Service(['estimated_minutes' => 30, 'is_active' => true]),
            'vehicleTypes' => $vehicleTypes,
            'inventoryItems' => $inventoryItems,
        ]);
    }

    public function store(StoreServiceRequest $request): RedirectResponse
    {
        Gate::authorize('create', Service::class);

        $this->serviceCatalog->createService($request->validated(), $request->user());

        $message = $request->user()->isOwner()
            ? __('app.saved_successfully')
            : __('app.price_request_submitted');

        return redirect()->route('services.index')->with('success', $message);
    }

    public function edit(Service $service): View
    {
        Gate::authorize('update', $service);

        $service->load('recipes');
        $vehicleTypes = VehicleType::where('is_active', true)->orderBy('name')->get();
        $inventoryItems = InventoryItem::where('is_active', true)->orderBy('name')->get();

        return view('services.form', compact('service', 'vehicleTypes', 'inventoryItems'));
    }

    public function update(UpdateServiceRequest $request, Service $service): RedirectResponse
    {
        Gate::authorize('update', $service);

        $result = $this->serviceCatalog->updateService($service, $request->validated(), $request->user());

        $message = $result['price_request_created']
            ? __('app.price_request_submitted')
            : __('app.updated_successfully');

        return redirect()->route('services.index')->with('success', $message);
    }

    public function destroy(Service $service): RedirectResponse
    {
        Gate::authorize('delete', $service);

        $service->delete();

        return redirect()->route('services.index')->with('success', __('app.deleted_successfully'));
    }
}
