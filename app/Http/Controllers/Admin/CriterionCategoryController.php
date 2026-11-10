<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CriterionCategoryRequest;
use App\Models\CriterionCategory;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CriterionCategoryController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/criterion-categories/index', [
            'categories' => CriterionCategory::query()
                ->withCount('criteria')
                ->orderBy('sort_order')
                ->orderBy('code')
                ->get(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/criterion-categories/form', [
            'category' => null,
            'nextOrder' => (int) CriterionCategory::query()->max('sort_order') + 1,
        ]);
    }

    public function store(CriterionCategoryRequest $request): RedirectResponse
    {
        CriterionCategory::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Categoría registrada.']);

        return to_route('admin.criterion-categories.index');
    }

    public function edit(CriterionCategory $criterionCategory): Response
    {
        return Inertia::render('admin/criterion-categories/form', [
            'category' => $criterionCategory->only(['id', 'code', 'name', 'sort_order']),
            'nextOrder' => $criterionCategory->sort_order,
        ]);
    }

    public function update(CriterionCategoryRequest $request, CriterionCategory $criterionCategory): RedirectResponse
    {
        $criterionCategory->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Categoría actualizada.']);

        return to_route('admin.criterion-categories.index');
    }

    public function destroy(CriterionCategory $criterionCategory): RedirectResponse
    {
        if ($criterionCategory->criteria()->withTrashed()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'No se puede eliminar: la categoría tiene criterios registrados.']);

            return back();
        }

        $criterionCategory->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Categoría eliminada.']);

        return to_route('admin.criterion-categories.index');
    }
}
