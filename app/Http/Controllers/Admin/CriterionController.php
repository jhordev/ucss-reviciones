<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MoodleCheck;
use App\Enums\VerificationMode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CriterionRequest;
use App\Models\Criterion;
use App\Models\CriterionCategory;
use App\Models\RatingScale;
use App\Models\ReviewItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CriterionController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();
        $categoryId = $request->integer('category') ?: null;
        $status = $request->string('status')->toString();

        $criteria = Criterion::query()
            ->with(['category:id,code,name', 'ratingScale:id,name', 'ratingScale.options:id,rating_scale_id,value'])
            ->withCount('reviewStages')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")))
            ->when($categoryId !== null, fn (Builder $query) => $query->where('criterion_category_id', $categoryId))
            ->when($status === 'active', fn (Builder $query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn (Builder $query) => $query->where('is_active', false))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Criterion $criterion): array => [
                ...$criterion->only([
                    'id', 'criterion_category_id', 'code', 'name', 'description', 'weight',
                    'is_required', 'is_active', 'sort_order', 'review_stages_count',
                ]),
                'verification_mode' => $criterion->verification_mode->value,
                'rating_scale' => [
                    'id' => $criterion->ratingScale->id,
                    'name' => $criterion->ratingScale->name,
                    'max_value' => $criterion->ratingScale->options->max('value'),
                ],
            ]);

        return Inertia::render('admin/criteria/index', [
            'categories' => CriterionCategory::query()->orderBy('sort_order')->orderBy('code')->get(['id', 'code', 'name']),
            'criteria' => $criteria,
            'verificationModes' => VerificationMode::options(),
            'filters' => ['search' => $search, 'category' => $categoryId, 'status' => $status ?: null],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/criteria/form', [
            'criterion' => null,
            ...$this->formOptions(),
        ]);
    }

    public function store(CriterionRequest $request): RedirectResponse
    {
        Criterion::create([
            ...$request->validated(),
            'sort_order' => (int) Criterion::withTrashed()->max('sort_order') + 1,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Criterio registrado.']);

        return to_route('admin.criteria.index');
    }

    public function edit(Criterion $criterion): Response
    {
        return Inertia::render('admin/criteria/form', [
            'criterion' => [
                ...$criterion->only([
                    'id', 'criterion_category_id', 'rating_scale_id', 'code', 'name', 'description', 'weight',
                    'compliance_conditions', 'required_evidence', 'is_required', 'is_active',
                ]),
                'verification_mode' => $criterion->verification_mode->value,
                'moodle_check' => $criterion->moodle_check?->value,
                'review_items_count' => ReviewItem::query()->whereBelongsTo($criterion)->count(),
            ],
            ...$this->formOptions(),
        ]);
    }

    public function update(CriterionRequest $request, Criterion $criterion): RedirectResponse
    {
        $criterion->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Criterio actualizado.']);

        return to_route('admin.criteria.index');
    }

    public function destroy(Criterion $criterion): RedirectResponse
    {
        DB::transaction(function () use ($criterion): void {
            $criterion->reviewStages()->detach();
            $criterion->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Criterio eliminado. Las revisiones anteriores conservan su calificación.']);

        return to_route('admin.criteria.index');
    }

    /**
     * Activate or deactivate the criterion without opening the form.
     */
    public function toggle(Criterion $criterion): RedirectResponse
    {
        $criterion->update(['is_active' => ! $criterion->is_active]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $criterion->is_active ? "Criterio {$criterion->code} activado." : "Criterio {$criterion->code} desactivado.",
        ]);

        return back();
    }

    /**
     * Swap the position of the criterion with its neighbour inside the same category.
     */
    public function move(Request $request, Criterion $criterion): RedirectResponse
    {
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        $neighbour = Criterion::query()
            ->where('criterion_category_id', $criterion->criterion_category_id)
            ->whereKeyNot($criterion->id)
            ->where(fn (Builder $query) => $direction === 'up'
                ? $query->where('sort_order', '<', $criterion->sort_order)
                    ->orWhere(fn (Builder $query) => $query->where('sort_order', $criterion->sort_order)->where('id', '<', $criterion->id))
                : $query->where('sort_order', '>', $criterion->sort_order)
                    ->orWhere(fn (Builder $query) => $query->where('sort_order', $criterion->sort_order)->where('id', '>', $criterion->id)))
            ->orderBy('sort_order', $direction === 'up' ? 'desc' : 'asc')
            ->orderBy('id', $direction === 'up' ? 'desc' : 'asc')
            ->first();

        if ($neighbour !== null) {
            DB::transaction(function () use ($criterion, $neighbour, $direction): void {
                $current = $criterion->sort_order;
                $target = $neighbour->sort_order;

                if ($current === $target) {
                    $target = $direction === 'up' ? $current - 1 : $current + 1;
                }

                $criterion->update(['sort_order' => max(0, $target)]);
                $neighbour->update(['sort_order' => max(0, $current)]);
            });
        }

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'categories' => CriterionCategory::query()->orderBy('sort_order')->orderBy('code')->get(['id', 'code', 'name']),
            'scales' => RatingScale::query()
                ->with('options:id,rating_scale_id,label,value')
                ->orderBy('name')
                ->get(['id', 'name', 'is_active']),
            'verificationModes' => VerificationMode::options(),
            'moodleChecks' => MoodleCheck::options(),
        ];
    }
}
