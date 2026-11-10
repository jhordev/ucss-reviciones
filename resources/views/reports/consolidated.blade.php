@extends('reports.layout')

@section('title', 'Informe consolidado de monitoreo · '.$period->code)

@php
    $percent = fn ($value) => $value === null ? '—' : number_format($value, 1).'%';
    $tone = fn ($value) => $value === null ? 'unrated' : ($value >= 80 ? 'complies' : ($value >= 60 ? 'partial' : 'not_complies'));
    $totals = $summary['totals'];
@endphp

@section('content')
    <p>
        <strong>{{ $period->name }}</strong> · {{ $scope }}
        @if ($filterLabels) · {{ implode(' · ', $filterLabels) }} @endif
        <br>
        <span class="muted small">El cumplimiento promedio considera solo revisiones cerradas. Meta institucional: 80%.</span>
    </p>

    <table class="kpis">
        <tr>
            <td><div class="value">{{ $percent($totals['average_compliance']) }}</div><div class="muted">Cumplimiento promedio</div></td>
            <td><div class="value">{{ $totals['courses'] }}</div><div class="muted">Aulas</div></td>
            <td><div class="value">{{ $totals['completed'] }}</div><div class="muted">Revisiones finalizadas</div></td>
            <td><div class="value">{{ $totals['in_progress'] }}</div><div class="muted">En proceso</div></td>
            <td><div class="value" style="color: #8f1f1f">{{ $totals['overdue'] }}</div><div class="muted">Vencidas</div></td>
            <td><div class="value">{{ $totals['open_observations'] }}</div><div class="muted">Observaciones por verificar</div></td>
        </tr>
    </table>

    <h2>Avance por etapa</h2>
    <table class="grid">
        <thead>
            <tr>
                <th>Etapa</th>
                <th>Periodo</th>
                <th class="right">Finalizadas</th>
                <th class="right">En proceso</th>
                <th class="right">Pendientes</th>
                <th class="right">Vencidas</th>
                <th class="right">Cumplimiento</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($summary['stages'] as $stage)
                <tr>
                    <td>Etapa {{ $stage['number'] }} · {{ $stage['name'] }}</td>
                    <td>{{ \Illuminate\Support\Carbon::parse($stage['opens_on'])->format('d/m/Y') }} al {{ \Illuminate\Support\Carbon::parse($stage['closes_on'])->format('d/m/Y') }}</td>
                    <td class="right">{{ $stage['completed'] }}</td>
                    <td class="right">{{ $stage['in_progress'] }}</td>
                    <td class="right">{{ $stage['pending'] }}</td>
                    <td class="right">{{ $stage['overdue'] }}</td>
                    <td class="right"><span class="badge {{ $tone($stage['average_compliance']) }}">{{ $percent($stage['average_compliance']) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">El semestre no tiene etapas configuradas.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table style="margin-top: 6px">
        <tr>
            <td style="width: 50%; padding-left: 0">
                <h2>Cumplimiento por sede</h2>
                <table class="grid">
                    <thead><tr><th>Sede</th><th class="right">Aulas</th><th class="right">Revisiones cerradas</th><th class="right">Cumplimiento</th></tr></thead>
                    <tbody>
                        @foreach ($summary['byCampus'] as $row)
                            <tr>
                                <td>{{ $row['label'] }}</td>
                                <td class="right">{{ $row['courses'] }}</td>
                                <td class="right">{{ $row['reviews'] }}</td>
                                <td class="right"><span class="badge {{ $tone($row['average']) }}">{{ $percent($row['average']) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </td>
            <td style="width: 50%; padding-right: 0">
                <h2>Cumplimiento por programa</h2>
                <table class="grid">
                    <thead><tr><th>Programa</th><th class="right">Aulas</th><th class="right">Revisiones cerradas</th><th class="right">Cumplimiento</th></tr></thead>
                    <tbody>
                        @foreach ($summary['byProgram'] as $row)
                            <tr>
                                <td>{{ $row['label'] }}</td>
                                <td class="right">{{ $row['courses'] }}</td>
                                <td class="right">{{ $row['reviews'] }}</td>
                                <td class="right"><span class="badge {{ $tone($row['average']) }}">{{ $percent($row['average']) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    <h2>Criterios ordenados del menor al mayor cumplimiento</h2>
    @if (count($summary['criteria']) === 0)
        <p class="muted">Aún no hay revisiones cerradas.</p>
    @else
        <table class="grid">
            <thead>
                <tr>
                    <th style="width: 12%">Código</th>
                    <th>Criterio</th>
                    <th class="right">Logro promedio</th>
                    <th class="right">Aulas bajo el máximo</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($summary['criteria'] as $row)
                    <tr>
                        <td>{{ $row['code'] }}</td>
                        <td>{{ $row['name'] }}</td>
                        <td class="right"><span class="badge {{ $tone($row['average']) }}">{{ $percent($row['average']) }}</span></td>
                        <td class="right">{{ $row['below_max'] }} de {{ $row['rated'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="page-break"></div>

    <h2>Cumplimiento por docente y evolución entre etapas</h2>
    <table class="grid">
        <thead>
            <tr>
                <th>Docente</th>
                <th class="right">Aulas</th>
                @foreach ($stages as $stage)
                    <th class="right">Etapa {{ $stage->number }}</th>
                @endforeach
                <th class="right">Promedio</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($summary['byTeacher'] as $row)
                <tr>
                    <td>{{ $row['teacher'] }}</td>
                    <td class="right">{{ $row['courses'] }}</td>
                    @foreach ($stages as $stage)
                        <td class="right">{{ $percent($row['stages'][$stage->id] ?? null) }}</td>
                    @endforeach
                    <td class="right"><span class="badge {{ $tone($row['average']) }}">{{ $percent($row['average']) }}</span></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if (count($summary['reviewers']) > 0)
        <h2>Avance por sede y revisores</h2>
        <table class="grid">
            <thead>
                <tr>
                    <th>Sede · revisores</th>
                    <th class="right">Aulas</th>
                    <th class="right">Finalizadas</th>
                    <th class="right">En proceso</th>
                    <th class="right">Pendientes</th>
                    <th class="right">Vencidas</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($summary['reviewers'] as $row)
                    <tr>
                        <td>{{ $row['reviewer'] }}</td>
                        <td class="right">{{ $row['courses'] }}</td>
                        <td class="right">{{ $row['completed'] }}</td>
                        <td class="right">{{ $row['in_progress'] }}</td>
                        <td class="right">{{ $row['pending'] }}</td>
                        <td class="right">{{ $row['overdue'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Detalle por aula</h2>
    <table class="grid">
        <thead>
            <tr>
                <th>Asignatura</th>
                <th>Sección</th>
                <th>Sede</th>
                <th>Docente</th>
                <th>Revisores</th>
                @foreach ($stages as $stage)
                    <th class="center">Etapa {{ $stage->number }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($courses as $course)
                <tr>
                    <td>{{ $course->subject->name }}</td>
                    <td>{{ $course->section }}</td>
                    <td>{{ $course->campus->name }}</td>
                    <td>{{ $course->teacher?->full_name ?? '—' }}</td>
                    <td>{{ $course->campus->reviewers->pluck('name')->join(', ') ?: '—' }}</td>
                    @foreach ($stages as $stage)
                        @php($review = $course->reviews->firstWhere('review_stage_id', $stage->id))
                        <td class="center">
                            @if ($review === null)
                                <span class="muted">—</span>
                            @elseif ($review->isCompleted())
                                <span class="badge {{ $tone($review->compliance_percentage) }}">{{ $percent($review->compliance_percentage) }}</span>
                            @else
                                <span class="small">{{ $statusLabel($review) }}</span>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
