<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Models\User;
use App\Services\RolePermissionService;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly UserService $userService
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', User::class);

        $users = User::with('roles')->orderBy('name')->paginate(20);

        return view('users.index', compact('users'));
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        $roles = auth()->user()->isOwner()
            ? RolePermissionService::ROLES
            : array_values(array_diff(RolePermissionService::ROLES, ['owner']));

        return view('users.form', [
            'staff' => new User(['locale' => 'id', 'is_active' => true]),
            'roles' => $roles,
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $this->userService->create($request->validated(), $request->user());

        return redirect()->route('users.index')->with('success', __('app.saved_successfully'));
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        $roles = auth()->user()->isOwner()
            ? RolePermissionService::ROLES
            : array_values(array_diff(RolePermissionService::ROLES, ['owner']));

        return view('users.form', [
            'staff' => $user,
            'roles' => $roles,
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $this->userService->update($user, $request->validated(), $request->user());

        return redirect()->route('users.index')->with('success', __('app.updated_successfully'));
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $this->userService->delete($user, auth()->user());

        return redirect()->route('users.index')->with('success', __('app.deleted_successfully'));
    }
}
