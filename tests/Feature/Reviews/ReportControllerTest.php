<?php

use App\Enums\AcademicPeriodStatus;
use App\Enums\ComplianceLevel;
use App\Enums\ReviewStatus;
use App\Exports\FormResponsesSheet;
use App\Exports\MonitoringWorkbook;
use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\Review;
use App\Models\ReviewItem;
use App\Models\ReviewStage;
use App\Models\User;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function () {
    $this->reviewer = User::factory()->reviewer()->create();
    $this->period = AcademicPeriod::factory()->create(['status' => AcademicPeriodStatus::Active]);
    $this->course = Course::factory()->reviewedBy($this->reviewer)->create(['academic_period_id' => $this->period->id]);
    $this->stage = ReviewStage::factory()->create(['academic_period_id' => $this->period->id]);
    $this->review = Review::factory()->create([
        'course_id' => $this->course->id,
        'review_stage_id' => $this->stage->id,
        'reviewer_id' => $this->reviewer->id,
        'status' => ReviewStatus::Completed,
        'compliance_percentage' => 62.5,
        'general_observation' => 'Mejorar las lecturas.',
    ]);

    $scale = [['label' => 'Nunca', 'value' => 0], ['label' => 'A veces', 'value' => 2], ['label' => 'Siempre', 'value' => 4]];
    foreach ([['R1', 4], ['LECTURAS', 2], ['VIDEOS_TIC', 0]] as [$code, $value]) {
        ReviewItem::factory()->for($this->review)->create(['criterion_code' => $code, 'final_value' => $value, 'scale_snapshot' => $scale]);
    }
});

test('each rated criterion is classified with the snapshotted scale', function () {
    $levels = $this->review->items()->orderBy('id')->get()->map(fn (ReviewItem $item) => [$item->complianceLevel(), $item->valueLabel()]);

    expect($levels->all())->toBe([
        [ComplianceLevel::Complies, 'Siempre'],
        [ComplianceLevel::Partial, 'A veces'],
        [ComplianceLevel::NotComplies, 'Nunca'],
    ]);
});

test('the assigned reviewer downloads the teacher report of a review', function () {
    $this->actingAs($this->reviewer)
        ->get(route('reviews.report', $this->review))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

test('the teacher report is not available to other reviewers nor for pending reviews', function () {
    $this->actingAs(User::factory()->reviewer()->create())
        ->get(route('reviews.report', $this->review))
        ->assertForbidden();

    $this->review->update(['status' => ReviewStatus::Pending]);

    $this->actingAs($this->reviewer)
        ->get(route('reviews.report', $this->review))
        ->assertNotFound();
});

test('the reports page lists only the started reviews of the reviewer', function () {
    $otherCourse = Course::factory()->create(['academic_period_id' => $this->period->id]);
    Review::factory()->create(['course_id' => $otherCourse->id, 'review_stage_id' => $this->stage->id, 'status' => ReviewStatus::Completed]);
    Review::factory()->create([
        'course_id' => Course::factory()->reviewedBy($this->reviewer)->create(['academic_period_id' => $this->period->id])->id,
        'review_stage_id' => $this->stage->id,
        'status' => ReviewStatus::Pending,
    ]);

    $this->actingAs($this->reviewer)
        ->get(route('reports.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('reports/index')
            ->has('reviews', 1)
            ->where('reviews.0.id', $this->review->id)
            ->where('campuses', []));
});

test('the analysis workbook has a sheet per dataset with the scoped rows', function () {
    Excel::fake();
    Course::factory()->create(['academic_period_id' => $this->period->id]);

    $this->actingAs($this->reviewer)->get(route('reports.excel'))->assertOk();

    Excel::assertDownloaded(
        'analisis-monitoreo-'.strtolower($this->period->code).'-'.now()->format('Y-m-d').'.xlsx',
        function (MonitoringWorkbook $workbook): bool {
            $sheets = collect($workbook->sheets())->mapWithKeys(fn ($sheet) => [$sheet->title() => $sheet->array()]);

            return $sheets->keys()->all() === ['Revisiones', 'Calificaciones', 'Observaciones', 'Docentes', 'Criterios']
                && count($sheets['Revisiones']) === 1
                && $sheets['Revisiones'][0][11] === 62.5
                && count($sheets['Calificaciones']) === 3
                && collect($sheets['Calificaciones'])->pluck(15)->all() === ['Cumple', 'Cumple parcialmente', 'No cumple'];
        },
    );
});

test('the consolidated report is a pdf for administrators and coordinators', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('reports.pdf'))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $this->actingAs(User::factory()->coordinator($this->course->campus, $this->course->program)->create())
        ->get(route('reports.pdf'))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

test('coordinators only see the reports of their program at their campus', function () {
    $coordinator = User::factory()->coordinator($this->course->campus, $this->course->program)->create();
    $otherProgram = Course::factory()->create(['academic_period_id' => $this->period->id, 'campus_id' => $this->course->campus_id]);
    $otherReview = Review::factory()->create(['course_id' => $otherProgram->id, 'review_stage_id' => $this->stage->id, 'status' => ReviewStatus::Completed]);

    $this->actingAs($coordinator)
        ->get(route('reports.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('reviews', 1)->where('reviews.0.id', $this->review->id));

    $this->actingAs($coordinator)->get(route('reviews.report', $this->review))->assertOk();
    $this->actingAs($coordinator)->get(route('reviews.report', $otherReview))->assertForbidden();
    $this->actingAs($coordinator)->get(route('reviews.show', $this->review))->assertForbidden();
    $this->actingAs($coordinator)->get(route('report-emails.index'))->assertForbidden();
});

test('reports open inline for the in-app viewer and download otherwise', function () {
    $this->actingAs($this->reviewer);

    expect($this->get(route('reviews.report', [$this->review, 'inline' => 1]))->headers->get('content-disposition'))->toStartWith('inline')
        ->and($this->get(route('reviews.report', $this->review))->headers->get('content-disposition'))->toStartWith('attachment')
        ->and($this->get(route('reports.pdf', ['inline' => 1]))->headers->get('content-disposition'))->toStartWith('inline');
});

test('the form responses export follows the Google Form columns with one row per closed review', function () {
    Excel::fake();
    $this->review->update(['completed_at' => now(), 'reviewed_at' => now()->setTime(9, 30), 'learning_unit_name' => 'Unidad 1']);
    Review::factory()->create([
        'course_id' => $this->course->id,
        'review_stage_id' => ReviewStage::factory()->create(['academic_period_id' => $this->period->id, 'number' => 2])->id,
        'reviewer_id' => $this->reviewer->id,
        'status' => ReviewStatus::InProgress,
    ]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('reports.responses', ['reviewer' => $this->reviewer->id]))
        ->assertOk();

    Excel::assertDownloaded(
        Str::slug("respuestas {$this->reviewer->name} monitoreo {$this->period->code} ".now()->format('Y-m-d')).'.xlsx',
        function (FormResponsesSheet $sheet): bool {
            $headings = $sheet->headings();
            $row = array_combine($headings, $sheet->array()[0]);

            return count($sheet->array()) === 1
                && $headings[0] === 'Marca temporal'
                && $headings[17] === 'OBSERVACIONES PARA EL DOCENTE'
                && end($headings) === '1.3. Semestre'
                && $row['Dirección de correo electrónico'] === $this->reviewer->email
                && $row['Puntuación'] === '6 / 12'
                && $row['Nombre del par observador'] === $this->reviewer->name
                && $row['1.5. Nombre de la Unidad Didáctica'] === 'Unidad 1'
                && $row['Hora'] === '09:30'
                && $row['OBSERVACIONES PARA EL DOCENTE'] === 'Mejorar las lecturas.'
                && $row["Lecturas\nAgrega las lecturas adicionales  sugeridas según los contenidos de la semana."] === 'A veces'
                && str_ends_with($headings[15], 'Publica la bienvenida a los estudiantes y presenta la asignatura.')
                && $row[$headings[15]] === 'Siempre'
                && $row['1.3. Semestre'] === $this->period->code;
        },
    );
});

test('the form responses export only includes the chosen reviewer', function () {
    Excel::fake();
    $this->review->update(['completed_at' => now()]);
    $other = User::factory()->reviewer()->create(['name' => 'Otro Revisor']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('reports.responses', ['reviewer' => $other->id]))
        ->assertOk();

    Excel::assertDownloaded(
        'respuestas-otro-revisor-monitoreo-'.strtolower($this->period->code).'-'.now()->format('Y-m-d').'.xlsx',
        fn (FormResponsesSheet $sheet): bool => $sheet->array() === [],
    );
});
