<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();

        return Inertia::render('admin/users/index', [
            'users' => User::query()
                ->with(['campuses' => fn ($query) => $query->select('campuses.id', 'campuses.name')->orderBy('name')])
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")))
                ->orderBy('name')
                ->paginate(15, ['id', 'name', 'email', 'role', 'is_active', 'created_at'])
                ->withQueryString(),
            'roles' => Role::options(),
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/users/form', [
            'user' => null,
            'roles' => Role::options(),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = new User($request->safe()->except('password'));
        $user->forceFill([
            'password' => $request->validated('password'),
            'email_verified_at' => now(),
        ])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Usuario registrado.']);

        return to_route('admin.users.index');
    }

    public function edit(User $user): Response
    {
        return Inertia::render('admin/users/form', [
            'user' => $user->only(['id', 'name', 'email', 'role', 'is_active']),
            'roles' => Role::options(),
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        if ($request->user()?->is($user) && ($request->validated('role') !== Role::Admin->value || ! $request->boolean('is_active'))) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'No puedes quitarte el rol de administrador ni desactivar tu propia cuenta.']);

            return back();
        }

        $user->fill($request->safe()->except('password'));

        if (filled($request->validated('password'))) {
            $user->password = $request->validated('password');
        }

        $user->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Usuario actualizado.']);

        return to_route('admin.users.index');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()?->is($user)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'No puedes eliminar tu propia cuenta desde aquí.']);

            return back();
        }

        if (Review::query()->where('reviewer_id', $user->id)->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'No se puede eliminar: el usuario tiene revisiones registradas. Puedes desactivarlo.']);

            return back();
        }

        $user->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Usuario eliminado.']);

        return to_route('admin.users.index');
    }
}
