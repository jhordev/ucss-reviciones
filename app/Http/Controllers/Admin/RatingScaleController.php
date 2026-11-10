<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RatingScaleRequest;
use App\Models\RatingScale;
use App\Models\RatingScaleOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class RatingScaleController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/rating-scales/index', [
            'scales' => RatingScale::query()
                ->with('options:id,rating_scale_id,label,value,sort_order')
                ->withCount('criteria')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/rating-scales/form', ['scale' => null]);
    }

    public function store(RatingScaleRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $scale = RatingScale::create($request->safe()->except('options'));
            $this->syncOptions($scale, $request->options());
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Escala de calificación registrada.']);

        return to_route('admin.rating-scales.index');
    }

    public function edit(RatingScale $ratingScale): Response
    {
        return Inertia::render('admin/rating-scales/form', [
            'scale' => [
                ...$ratingScale->only(['id', 'name', 'description', 'is_active']),
                'options' => $ratingScale->options()->get(['id', 'label', 'value']),
                'criteria_count' => $ratingScale->criteria()->withTrashed()->count(),
            ],
        ]);
    }

    public function update(RatingScaleRequest $request, RatingScale $ratingScale): RedirectResponse
    {
        DB::transaction(function () use ($request, $ratingScale): void {
            $ratingScale->update($request->safe()->except('options'));
            $this->syncOptions($ratingScale, $request->options());
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Escala de calificación actualizada.']);

        return to_route('admin.rating-scales.index');
    }

    public function destroy(RatingScale $ratingScale): RedirectResponse
    {
        if ($ratingScale->criteria()->withTrashed()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'No se puede eliminar: la escala está asignada a criterios.']);

            return back();
        }

        $ratingScale->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Escala de calificación eliminada.']);

        return to_route('admin.rating-scales.index');
    }

    /**
     * Replace the scale options keeping the ones that still exist.
     *
     * Reviews store the obtained value, so changing options never alters past results.
     *
     * @param  list<array{id: int|null, label: string, value: float}>  $options
     */
    private function syncOptions(RatingScale $scale, array $options): void
    {
        $keptIds = array_values(array_filter(array_column($options, 'id')));

        $scale->options()->whereNotIn('id', $keptIds)->delete();

        // Values are unique per scale, so temporarily move kept options out of the way.
        $scale->options()->whereIn('id', $keptIds)->update(['value' => DB::raw('-1 - value')]);

        foreach ($options as $order => $option) {
            $attributes = ['label' => $option['label'], 'value' => $option['value'], 'sort_order' => $order];

            if ($option['id'] !== null) {
                RatingScaleOption::query()->whereKey($option['id'])->update($attributes);
            } else {
                $scale->options()->create($attributes);
            }
        }
    }
}
