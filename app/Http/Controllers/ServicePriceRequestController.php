<?php

namespace App\Http\Controllers;

use App\Models\ServicePriceRequest;
use App\Services\ServiceCatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ServicePriceRequestController extends Controller
{
    public function __construct(
        private readonly ServiceCatalogService $serviceCatalog
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', ServicePriceRequest::class);

        $requests = ServicePriceRequest::with(['service', 'requester', 'reviewer'])
            ->latest()
            ->paginate(20);

        return view('price-requests.index', compact('requests'));
    }

    public function approve(Request $request, ServicePriceRequest $priceRequest): RedirectResponse
    {
        Gate::authorize('review', $priceRequest);

        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        $this->serviceCatalog->approvePriceRequest($priceRequest, $request->user(), $validated['review_note'] ?? null);

        return back()->with('success', __('app.price_request_approved'));
    }

    public function reject(Request $request, ServicePriceRequest $priceRequest): RedirectResponse
    {
        Gate::authorize('review', $priceRequest);

        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        $this->serviceCatalog->rejectPriceRequest($priceRequest, $request->user(), $validated['review_note'] ?? null);

        return back()->with('success', __('app.price_request_rejected'));
    }
}
