<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\Campus;
use App\Models\Program;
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
                ->with(['campuses' => fn ($query) => $query->select('campuses.id', 'campuses.name')->orderBy('name'), 'coordinatedCampus:id,name', 'coordinatedProgram:id,name'])
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")))
                ->orderBy('name')
                ->paginate(15, ['id', 'name', 'email', 'role', 'is_active', 'created_at', 'coordinated_campus_id', 'coordinated_program_id'])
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
            'campuses' => $this->campusOptions(),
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
            'user' => $user->only(['id', 'name', 'email', 'role', 'is_active', 'coordinated_campus_id', 'coordinated_program_id']),
            'roles' => Role::options(),
            'campuses' => $this->campusOptions(),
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

    /**
     * Campuses with the programs taught at each one, for the coordinator assignment.
     *
     * @return list<array{id: int, name: string, programs: list<array{id: int, name: string}>}>
     */
    private function campusOptions(): array
    {
        return array_values(Campus::query()
            ->with(['programs' => fn ($query) => $query->select('programs.id', 'programs.name')->orderBy('name')])
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Campus $campus): array => [
                'id' => $campus->id,
                'name' => $campus->name,
                'programs' => array_values($campus->programs->map(fn (Program $program): array => ['id' => $program->id, 'name' => $program->name])->all()),
            ])
            ->all());
    }
}
