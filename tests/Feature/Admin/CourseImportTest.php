<?php

use App\Actions\Imports\ImportCourses;
use App\Exports\MonitoringWorkbook;
use App\Exports\ReportSheet;
use App\Models\AcademicPeriod;
use App\Models\Campus;
use App\Models\Course;
use App\Models\Program;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->period = AcademicPeriod::factory()->create(['code' => '2026-II']);
    $this->program = Program::factory()->create(['code' => 'IS', 'name' => 'Ingeniería de Sistemas']);
    $this->campus = Campus::factory()->create(['code' => 'NC', 'name' => 'Nueva Cajamarca']);
    $this->campus->programs()->attach($this->program);
    $this->subject = Subject::factory()->for($this->program)->create(['code' => 'ALG1', 'name' => 'Algoritmos I']);
    $this->teacher = Teacher::factory()->create(['document_number' => '41234567']);
});

/**
 * Spreadsheet with the template headings and the given rows (values in template order).
 *
 * @param  list<list<mixed>>  $rows
 */
function coursesSpreadsheet(array $rows): UploadedFile
{
    $content = Excel::raw(new ReportSheet('Aulas', array_values(ImportCourses::COLUMNS), $rows), ExcelWriter::XLSX);

    return UploadedFile::fake()->createWithContent('aulas.xlsx', $content);
}

test('administrators import classrooms registering the missing subjects and teachers', function () {
    $existing = Course::factory()->create([
        'academic_period_id' => $this->period->id,
        'campus_id' => $this->campus->id,
        'program_id' => $this->program->id,
        'subject_id' => $this->subject->id,
        'section' => '386C',
        'teacher_id' => $this->teacher->id,
        'enrolled_students' => 20,
        'moodle_url' => 'https://auladigital.ucss.edu.pe/course/view.php?id=1',
    ]);

    $file = coursesSpreadsheet([
        ['2026-II', 'NC', 'IS', 'ALG1', null, null, null, '386C', null, null, null, null, 31, null, null],
        ['2026-II', 'Nueva Cajamarca', 'Ingeniería de Sistemas', 'BD1', 'Base de Datos I', 'V', 4, '520B', 47654321, 'Ramírez Díaz', 'Ana', 'aramirez@ucss.edu.pe', 25, 4321, 'https://auladigital.ucss.edu.pe/course/view.php?id=4321'],
        ['2026-II', 'NC', 'IS', 'BD1', null, null, null, '520C', 47654321, null, null, null, null, null, null],
    ]);

    $this->actingAs($this->admin)
        ->post(route('admin.courses.import'), ['file' => $file])
        ->assertSessionHasNoErrors();

    $newSubject = Subject::query()->where('code', 'BD1')->sole();
    $newTeacher = Teacher::query()->where('document_number', '47654321')->sole();

    expect($existing->fresh())
        ->enrolled_students->toBe(31)
        ->teacher_id->toBe($this->teacher->id)
        ->moodle_url->toBe('https://auladigital.ucss.edu.pe/course/view.php?id=1')
        ->and($newSubject->only(['program_id', 'name', 'cycle', 'credits']))->toBe(['program_id' => $this->program->id, 'name' => 'Base de Datos I', 'cycle' => 'V', 'credits' => 4])
        ->and($newTeacher->only(['last_name', 'first_name', 'email']))->toBe(['last_name' => 'Ramírez Díaz', 'first_name' => 'Ana', 'email' => 'aramirez@ucss.edu.pe'])
        ->and(Course::query()->where('subject_id', $newSubject->id)->orderBy('section')->get(['section', 'teacher_id', 'moodle_course_id', 'enrolled_students'])->toArray())->toBe([
            ['section' => '520B', 'teacher_id' => $newTeacher->id, 'moodle_course_id' => '4321', 'enrolled_students' => 25],
            ['section' => '520C', 'teacher_id' => $newTeacher->id, 'moodle_course_id' => null, 'enrolled_students' => 0],
        ]);
});

test('nothing is imported when a row has errors and every problem is reported by row', function () {
    Program::factory()->create(['code' => 'II']);

    $file = coursesSpreadsheet([
        ['2026-II', 'NC', 'IS', 'ALG1', null, null, null, '101A', null, null, null, null, 10, null, null],
        ['2030-I', 'LIM', 'II', 'XYZ', null, null, null, '102A', null, null, null, null, 'muchos', null, null],
        ['2026-II', 'NC', 'IS', 'ALG1', null, null, null, '101A', '99999999', null, null, null, null, null, 'no-es-url'],
    ]);

    $this->actingAs($this->admin)
        ->post(route('admin.courses.import'), ['file' => $file])
        ->assertSessionHasErrors([
            'file' => 'No se importó nada: corrige las 2 filas con error y vuelve a subir el archivo.',
            'fila_3' => 'Fila 3: el semestre «2030-I» no existe; la sede «LIM» no existe; matriculados debe ser un número entre 0 y 1000; la asignatura XYZ no existe en el programa: indica su nombre y ciclo para registrarla.',
            'fila_4',
        ]);

    expect(Course::query()->count())->toBe(0)
        ->and(session('errors')->get('fila_4')[0])
        ->toContain('el enlace del aula no es una dirección web válida')
        ->toContain('el docente con DNI 99999999 no existe')
        ->toContain('el aula está repetida (también en la fila 2)');
});

test('a spreadsheet without the template columns is rejected', function () {
    $content = Excel::raw(new ReportSheet('Hoja', ['Nombre', 'Correo'], [['A', 'B']]), ExcelWriter::XLSX);

    $this->actingAs($this->admin)
        ->post(route('admin.courses.import'), ['file' => UploadedFile::fake()->createWithContent('otro.xlsx', $content)])
        ->assertSessionHasErrors(['file' => 'No se encontró la fila de encabezados. Usa la plantilla de importación.']);
});

test('the classroom export can be imported again without changes', function () {
    Excel::fake();
    Course::factory()->create([
        'academic_period_id' => $this->period->id,
        'campus_id' => $this->campus->id,
        'program_id' => $this->program->id,
        'subject_id' => $this->subject->id,
        'teacher_id' => $this->teacher->id,
        'section' => '386C',
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.courses.export', ['academic_period_id' => $this->period->id]))
        ->assertOk();

    Excel::assertDownloaded(
        'aulas-digitales-2026-ii-'.now()->format('Y-m-d').'.xlsx',
        fn (ReportSheet $sheet): bool => array_slice($sheet->headings(), 0, 15) === array_values(ImportCourses::COLUMNS)
            && array_slice($sheet->array()[0], 0, 4) === ['2026-II', 'NC', 'IS', 'ALG1']
            && $sheet->array()[0][7] === '386C'
            && $sheet->array()[0][8] === '41234567',
    );
});

test('the import template has the columns, the instructions and the catalog codes', function () {
    Excel::fake();

    $this->actingAs($this->admin)->get(route('admin.courses.import-template'))->assertOk();

    Excel::assertDownloaded('plantilla-importacion-aulas.xlsx', function (MonitoringWorkbook $workbook): bool {
        [$courses, , $codes] = $workbook->sheets();

        return $courses->headings() === array_values(ImportCourses::COLUMNS)
            && collect($codes->array())->contains(fn (array $row): bool => $row[0] === 'Sede' && $row[1] === 'NC' && $row[3] === 'Programas: IS');
    });
});

test('teachers and subjects are exported with the list filters', function () {
    Excel::fake();
    Teacher::factory()->create(['last_name' => 'Zúñiga']);
    Subject::factory()->create(['code' => 'OTRO']);

    $this->actingAs($this->admin)->get(route('admin.teachers.export', ['search' => '41234567']))->assertOk();
    $this->actingAs($this->admin)->get(route('admin.subjects.export', ['program_id' => $this->program->id]))->assertOk();

    Excel::assertDownloaded('docentes-'.now()->format('Y-m-d').'.xlsx', fn (ReportSheet $sheet): bool => count($sheet->array()) === 1
        && $sheet->array()[0][0] === '41234567'
        && $sheet->array()[0][7] === 'Sin cuenta');
    Excel::assertDownloaded('asignaturas-'.now()->format('Y-m-d').'.xlsx', fn (ReportSheet $sheet): bool => $sheet->array() === [
        ['Ingeniería de Sistemas', 'ALG1', 'Algoritmos I', $this->subject->cycle, $this->subject->credits, 'Activa', 0],
    ]);
});

test('reviewers cannot import nor export the academic catalogs', function () {
    $reviewer = User::factory()->reviewer()->create();

    $this->actingAs($reviewer)->post(route('admin.courses.import'), ['file' => coursesSpreadsheet([])])->assertForbidden();
    $this->actingAs($reviewer)->get(route('admin.courses.export'))->assertForbidden();
    $this->actingAs($reviewer)->get(route('admin.teachers.export'))->assertForbidden();
    $this->actingAs($reviewer)->get(route('admin.subjects.export'))->assertForbidden();
});
