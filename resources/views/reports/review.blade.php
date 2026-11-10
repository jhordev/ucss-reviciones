@extends('reports.layout')

@section('title', 'Informe de monitoreo del aula digital')

@section('content')
    @if ($isDraft)
        <div class="draft">BORRADOR</div>
    @endif

    <table class="data">
        <tr>
            <td class="label">Docente</td>
            <td><strong>{{ $course->teacher?->full_name ?? '—' }}</strong></td>
            <td class="label">Semestre</td>
            <td>{{ $course->academicPeriod->name }}</td>
        </tr>
        <tr>
            <td class="label">Asignatura</td>
            <td>{{ $course->subject->code }} · {{ $course->subject->name }}</td>
            <td class="label">Ciclo / sección</td>
            <td>{{ $course->subject->cycle }} / {{ $course->section }}</td>
        </tr>
        <tr>
            <td class="label">Programa</td>
            <td>{{ $course->program->name }}</td>
            <td class="label">Sede</td>
            <td>{{ $course->campus->name }}</td>
        </tr>
        <tr>
            <td class="label">Etapa</td>
            <td>Etapa {{ $review->reviewStage->number }}: {{ $review->reviewStage->name }} (semanas {{ $review->reviewStage->start_week }} a {{ $review->reviewStage->end_week }})</td>
            <td class="label">Fecha de revisión</td>
            <td>{{ $review->reviewed_at?->format('d/m/Y H:i') ?? '—' }}</td>
        </tr>
        <tr>
            <td class="label">Unidad didáctica</td>
            <td>{{ $review->learning_unit_name ?? '—' }}</td>
            <td class="label">Par observador</td>
            <td>{{ $review->reviewer?->name ?? '—' }}</td>
        </tr>
        <tr>
            <td class="label">Matriculados</td>
            <td>{{ $review->enrolled_students ?? '—' }}</td>
            <td class="label">Estado</td>
            <td>{{ $review->status->label() }}{{ $review->completed_at ? ' el '.$review->completed_at->format('d/m/Y') : '' }}</td>
        </tr>
        @if ($review->learning_outcome)
            <tr>
                <td class="label">Resultado de aprendizaje</td>
                <td colspan="3">{{ $review->learning_outcome }}</td>
            </tr>
        @endif
    </table>

    <h2>Resumen del resultado</h2>
    <table class="kpis">
        <tr>
            <td>
                <div class="value">{{ $review->compliance_percentage !== null ? number_format($review->compliance_percentage, 1).'%' : '—' }}</div>
                <div class="muted">Cumplimiento</div>
            </td>
            <td>
                <div class="value" style="color: #0b5e0b">{{ $counts['complies'] }}</div>
                <div class="muted">Criterios que cumple</div>
            </td>
            <td>
                <div class="value" style="color: #7a4f00">{{ $counts['partial'] }}</div>
                <div class="muted">Cumple parcialmente</div>
            </td>
            <td>
                <div class="value" style="color: #8f1f1f">{{ $counts['not_complies'] }}</div>
                <div class="muted">No cumple</div>
            </td>
        </tr>
    </table>
    <p class="small muted">
        Cumple: obtuvo el máximo de la escala. No cumple: obtuvo el mínimo. Cumple parcialmente: cualquier valor intermedio.
        El cumplimiento es la suma ponderada de las calificaciones sobre el puntaje máximo posible.
    </p>

    <h2>Resultado por criterio</h2>
    @foreach ($categories as $category => $categoryItems)
        <h3>{{ $category }}</h3>
        <table class="grid">
            <thead>
                <tr>
                    <th style="width: 40%">Criterio</th>
                    <th style="width: 18%">Calificación</th>
                    <th style="width: 14%" class="center">Resultado</th>
                    <th>Comentario del revisor</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($categoryItems as $item)
                    <tr>
                        <td>
                            <strong>{{ $item['name'] }}</strong><br>
                            <span class="small muted">{{ $item['description'] }}</span>
                        </td>
                        <td>
                            @if ($item['value'] !== null)
                                {{ $item['value_label'] }}<br>
                                <span class="small muted">{{ rtrim(rtrim(number_format($item['value'], 2), '0'), '.') }} de {{ rtrim(rtrim(number_format($item['max'], 2), '0'), '.') }}</span>
                            @else
                                <span class="muted">Sin calificar</span>
                            @endif
                        </td>
                        <td class="center">
                            @if ($item['level'])
                                <span class="badge {{ $item['level']->value }}">{{ $item['level']->label() }}</span>
                            @else
                                <span class="badge unrated">—</span>
                            @endif
                        </td>
                        <td>{{ $item['comment'] ?? '' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach

    @php($toImprove = $items->filter(fn ($item) => $item['level'] !== null && $item['level']->value !== 'complies'))

    <h2>Aspectos a mejorar</h2>
    @if ($toImprove->isEmpty() && $review->observations->isEmpty())
        <p>El aula cumple con todos los criterios evaluados en esta etapa. ¡Felicitaciones!</p>
    @else
        @if ($toImprove->isNotEmpty())
            <ul>
                @foreach ($toImprove as $item)
                    <li><strong>{{ $item['name'] }}</strong> ({{ $item['level']->label() }}): {{ $item['description'] }}</li>
                @endforeach
            </ul>
        @endif

        @if ($review->observations->isNotEmpty())
            <h3>Observaciones que debe subsanar</h3>
            <p class="small muted">Se verificarán en la siguiente revisión.</p>
            <table class="grid">
                <thead>
                    <tr>
                        <th style="width: 18%">Criterio</th>
                        <th style="width: 10%" class="center">Semana</th>
                        <th>Observación</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($review->observations as $observation)
                        <tr>
                            <td>{{ $observation->criterion?->code ?? 'General' }}</td>
                            <td class="center">{{ $observation->week_number ?? '—' }}</td>
                            <td>{{ $observation->description }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endif

    @if ($followUps->isNotEmpty())
        <h2>Seguimiento de observaciones anteriores</h2>
        <table class="grid">
            <thead>
                <tr>
                    <th style="width: 8%" class="center">Etapa</th>
                    <th>Observación</th>
                    <th style="width: 20%">Resultado</th>
                    <th style="width: 30%">Comentario</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($followUps as $row)
                    <tr>
                        <td class="center">{{ $row['stage'] }}</td>
                        <td>
                            @if ($row['criterion'])
                                <span class="small muted">{{ $row['criterion'] }}</span><br>
                            @endif
                            {{ $row['description'] }}
                        </td>
                        <td>{{ $pendingStatusLabel($row['follow_up']) }}</td>
                        <td>{{ $row['follow_up']?->comment }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Observaciones para el docente</h2>
    <div class="box">{!! nl2br(e($review->general_observation ?? 'Sin observaciones.')) !!}</div>

    @if ($review->evidences->isNotEmpty())
        <h2>Evidencias registradas</h2>
        <ul>
            @foreach ($review->evidences as $evidence)
                <li>
                    {{ $evidence->original_name ?? $evidence->url }}
                    @if ($evidence->week_number) (semana {{ $evidence->week_number }}) @endif
                    @if ($evidence->description) — {{ $evidence->description }} @endif
                </li>
            @endforeach
        </ul>
    @endif

    <table class="signatures">
        <tr>
            <td><div class="line">{{ $review->reviewer?->name ?? 'Par observador' }}<br><span class="small muted">Par observador</span></div></td>
            <td><div class="line">{{ $course->teacher?->full_name ?? 'Docente' }}<br><span class="small muted">Docente</span></div></td>
        </tr>
    </table>
@endsection
