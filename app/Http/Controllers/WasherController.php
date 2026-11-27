<?php

namespace App\Http\Controllers;

use App\Models\Washer;
use App\Support\Currency;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WasherController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()?->hasAnyRole(['owner', 'manager']), 403);

        $washers = Washer::orderBy('name')->paginate(20);

        return view('washers.index', compact('washers'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()?->hasAnyRole(['owner', 'manager']), 403);

        if ($request->has('commission_value')) {
            $request->merge([
                'commission_value' => Currency::parseIdr($request->input('commission_value')),
            ]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'commission_type' => ['required', 'string', Rule::in(['percentage', 'fixed'])],
            'commission_value' => [
                'required',
                'integer',
                'min:0',
                Rule::when($request->input('commission_type') === 'percentage', ['max:100']),
            ],
        ]);

        Washer::create($data);

        return back()->with('success', __('app.saved_successfully'));
    }

    public function destroy(Washer $washer): RedirectResponse
    {
        abort_unless(auth()->user()?->hasAnyRole(['owner', 'manager']), 403);

        $washer->delete();

        return back()->with('success', __('app.deleted_successfully'));
    }
}
