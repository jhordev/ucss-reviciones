<?php

use App\Actions\Imports\ImportSubjects;
use App\Actions\Imports\ImportTeachers;
use App\Exports\MonitoringWorkbook;
use App\Exports\ReportSheet;
use App\Models\Program;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

/**
 * @param  list<string>  $headings
 * @param  list<list<mixed>>  $rows
 */
function catalogSpreadsheet(array $headings, array $rows): UploadedFile
{
    return UploadedFile::fake()->createWithContent('catalogo.xlsx', Excel::raw(new ReportSheet('Hoja', $headings, $rows), ExcelWriter::XLSX));
}

test('teachers are registered or updated by their document number', function () {
    $existing = Teacher::factory()->create(['document_number' => '41234567', 'phone' => '999111222', 'is_active' => true]);

    $this->actingAs($this->admin)
        ->post(route('admin.teachers.import'), ['file' => catalogSpreadsheet(array_values(ImportTeachers::COLUMNS), [
            ['41234567', 'Torres Vega', 'Rosa', null, null, 'Inactivo'],
            ['47654321', 'Ramírez Díaz', 'Ana', 'aramirez@ucss.edu.pe', '987654321', null],
        ])])
        ->assertSessionHasNoErrors();

    expect($existing->fresh()->only(['last_name', 'first_name', 'phone', 'is_active']))
        ->toBe(['last_name' => 'Torres Vega', 'first_name' => 'Rosa', 'phone' => '999111222', 'is_active' => false])
        ->and(Teacher::query()->where('document_number', '47654321')->sole()->only(['last_name', 'email', 'phone', 'is_active']))
        ->toBe(['last_name' => 'Ramírez Díaz', 'email' => 'aramirez@ucss.edu.pe', 'phone' => '987654321', 'is_active' => true]);
});

test('no teacher is saved when a row has errors', function () {
    Teacher::factory()->create(['document_number' => '40000000', 'email' => 'ocupado@ucss.edu.pe']);

    $this->actingAs($this->admin)
        ->post(route('admin.teachers.import'), ['file' => catalogSpreadsheet(array_values(ImportTeachers::COLUMNS), [
            ['47654321', 'Ramírez Díaz', 'Ana', null, null, null],
            ['47654321', null, 'Luis', 'ocupado@ucss.edu.pe', null, 'Tal vez'],
        ])])
        ->assertSessionHasErrors([
            'file' => 'No se importó nada: corrige la fila con error y vuelve a subir el archivo.',
            'fila_3' => 'Fila 3: falta apellidos; el DNI 47654321 está repetido (también en la fila 2); el correo ocupado@ucss.edu.pe ya pertenece a otro docente; el estado debe ser Activo o Inactivo.',
        ]);

    expect(Teacher::query()->count())->toBe(1);
});

test('subjects are registered or updated by program and code, accepting the program code or name', function () {
    $program = Program::factory()->create(['code' => 'IS', 'name' => 'Ingeniería de Sistemas']);
    $existing = Subject::factory()->for($program)->create(['code' => 'ALG1', 'name' => 'Algoritmos', 'credits' => 3]);

    $this->actingAs($this->admin)
        ->post(route('admin.subjects.import'), ['file' => catalogSpreadsheet(array_values(ImportSubjects::COLUMNS), [
            ['IS', 'ALG1', 'Algoritmos I', 'II', null, 'Inactiva'],
            ['Ingeniería de Sistemas', 'BD1', 'Base de Datos I', 'V', 4, null],
        ])])
        ->assertSessionHasNoErrors();

    expect($existing->fresh()->only(['name', 'cycle', 'credits', 'is_active']))
        ->toBe(['name' => 'Algoritmos I', 'cycle' => 'II', 'credits' => 3, 'is_active' => false])
        ->and(Subject::query()->where('code', 'BD1')->sole()->only(['program_id', 'name', 'cycle', 'credits', 'is_active']))
        ->toBe(['program_id' => $program->id, 'name' => 'Base de Datos I', 'cycle' => 'V', 'credits' => 4, 'is_active' => true]);
});

test('no subject is saved when a row has errors', function () {
    Program::factory()->create(['code' => 'IS']);

    $this->actingAs($this->admin)
        ->post(route('admin.subjects.import'), ['file' => catalogSpreadsheet(array_values(ImportSubjects::COLUMNS), [
            ['IS', 'ALG1', 'Algoritmos I', 'II', 4, null],
            ['IS', 'alg1', 'Algoritmos', 'II', 40, null],
            ['XX', 'RED', 'Redes', 'VII', null, null],
        ])])
        ->assertSessionHasErrors([
            'fila_3' => 'Fila 3: créditos debe ser un número entre 0 y 30; la asignatura alg1 está repetida en el programa (también en la fila 2).',
            'fila_4' => 'Fila 4: el programa «XX» no existe.',
        ]);

    expect(Subject::query()->count())->toBe(0);
});

test('the exported teachers and subjects can be imported again', function () {
    $program = Program::factory()->create(['code' => 'IS']);
    Subject::factory()->for($program)->create(['code' => 'ALG1']);
    Teacher::factory()->create(['document_number' => '41234567']);

    Excel::fake();
    $this->actingAs($this->admin)->get(route('admin.teachers.export'))->assertOk();
    $this->actingAs($this->admin)->get(route('admin.subjects.export'))->assertOk();

    $teachers = null;
    $subjects = null;
    Excel::assertDownloaded('docentes-'.now()->format('Y-m-d').'.xlsx', function (ReportSheet $sheet) use (&$teachers): bool {
        $teachers = $sheet;

        return true;
    });
    Excel::assertDownloaded('asignaturas-'.now()->format('Y-m-d').'.xlsx', function (ReportSheet $sheet) use (&$subjects): bool {
        $subjects = $sheet;

        return true;
    });

    app()->forgetInstance('excel');
    Excel::clearResolvedInstance('excel');

    $this->actingAs($this->admin)
        ->post(route('admin.teachers.import'), ['file' => catalogSpreadsheet($teachers->headings(), $teachers->array())])
        ->assertSessionHasNoErrors();
    $this->actingAs($this->admin)
        ->post(route('admin.subjects.import'), ['file' => catalogSpreadsheet($subjects->headings(), $subjects->array())])
        ->assertSessionHasNoErrors();

    expect(Teacher::query()->count())->toBe(1)
        ->and(Subject::query()->count())->toBe(1);
});

test('the teacher and subject templates are downloaded', function () {
    Excel::fake();
    Program::factory()->create(['code' => 'IS']);

    $this->actingAs($this->admin)->get(route('admin.teachers.import-template'))->assertOk();
    $this->actingAs($this->admin)->get(route('admin.subjects.import-template'))->assertOk();

    Excel::assertDownloaded('plantilla-importacion-docentes.xlsx', fn (MonitoringWorkbook $workbook): bool => $workbook->sheets()[0]->headings() === array_values(ImportTeachers::COLUMNS));
    Excel::assertDownloaded('plantilla-importacion-asignaturas.xlsx', fn (MonitoringWorkbook $workbook): bool => $workbook->sheets()[0]->headings() === array_values(ImportSubjects::COLUMNS)
        && $workbook->sheets()[2]->array()[0][1] === 'IS');
});

test('reviewers cannot import teachers nor subjects', function () {
    $reviewer = User::factory()->reviewer()->create();
    $file = catalogSpreadsheet(array_values(ImportTeachers::COLUMNS), []);

    $this->actingAs($reviewer)->post(route('admin.teachers.import'), ['file' => $file])->assertForbidden();
    $this->actingAs($reviewer)->post(route('admin.subjects.import'), ['file' => $file])->assertForbidden();
});
