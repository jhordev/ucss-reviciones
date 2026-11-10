<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CampusRequest;
use App\Models\AuditLog;
use App\Models\Campus;
use App\Models\Program;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CampusController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();

        return Inertia::render('admin/campuses/index', [
            'campuses' => Campus::query()
                ->with([
                    'programs' => fn ($query) => $query->select('programs.id', 'programs.name')->orderBy('name'),
                    'reviewers' => fn ($query) => $query->select('users.id', 'users.name')->orderBy('name'),
                ])
                ->withCount('courses')
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")))
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString(),
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/campuses/form', [
            'campus' => null,
            'programs' => $this->programOptions(),
            'reviewers' => $this->reviewerOptions(),
        ]);
    }

    public function store(CampusRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $campus = Campus::create($request->safe()->except(['program_ids', 'reviewer_ids']));
            $campus->programs()->sync($request->validated('program_ids'));
            $this->syncReviewers($campus, $request->validated('reviewer_ids', []));
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sede registrada.']);

        return to_route('admin.campuses.index');
    }

    public function edit(Campus $campus): Response
    {
        return Inertia::render('admin/campuses/form', [
            'campus' => [
                ...$campus->only(['id', 'code', 'name', 'is_active']),
                'program_ids' => $campus->programs()->pluck('programs.id'),
                'reviewer_ids' => $campus->reviewers()->pluck('users.id'),
            ],
            'programs' => $this->programOptions(),
            'reviewers' => $this->reviewerOptions(),
        ]);
    }

    public function update(CampusRequest $request, Campus $campus): RedirectResponse
    {
        DB::transaction(function () use ($request, $campus): void {
            $campus->update($request->safe()->except(['program_ids', 'reviewer_ids']));
            $campus->programs()->sync($request->validated('program_ids'));
            $this->syncReviewers($campus, $request->validated('reviewer_ids', []));
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sede actualizada.']);

        return to_route('admin.campuses.index');
    }

    public function destroy(Campus $campus): RedirectResponse
    {
        if ($campus->courses()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'No se puede eliminar: la sede tiene aulas registradas. Puedes desactivarla.']);

            return back();
        }

        $campus->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sede eliminada.']);

        return to_route('admin.campuses.index');
    }

    /**
     * Assign the reviewers of the campus; they can review every course of it.
     *
     * @param  array<int, int|string>  $reviewerIds
     */
    private function syncReviewers(Campus $campus, array $reviewerIds): void
    {
        $before = $campus->reviewers()->pluck('users.id')->sort()->values()->all();
        $campus->reviewers()->sync($reviewerIds);
        $after = $campus->reviewers()->pluck('users.id')->sort()->values()->all();

        if ($before !== $after) {
            AuditLog::record('reviewers_synced', $campus, ['reviewer_ids' => $before], ['reviewer_ids' => $after]);
        }
    }

    /**
     * Users with the reviewer role (inactive ones are flagged so they can be removed).
     *
     * @return Collection<int, User>
     */
    private function reviewerOptions(): Collection
    {
        return User::query()->where('role', Role::Reviewer)->orderBy('name')->get(['id', 'name', 'email', 'is_active']);
    }

    /**
     * @return Collection<int, Program>
     */
    private function programOptions(): Collection
    {
        return Program::query()->orderBy('name')->get(['id', 'code', 'name', 'is_active']);
    }
}
