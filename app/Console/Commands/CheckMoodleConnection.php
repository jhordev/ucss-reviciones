<?php

namespace App\Console\Commands;

use App\Actions\Moodle\CallMoodleWebService;
use App\Actions\Moodle\MoodleException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('moodle:check {course? : ID de un curso de Moodle para probar su lectura}')]
#[Description('Verifica la conexión y el token de Moodle (y opcionalmente la lectura de un curso)')]
class CheckMoodleConnection extends Command
{
    public function handle(CallMoodleWebService $callMoodle): int
    {
        try {
            $site = $callMoodle->handle('core_webservice_get_site_info');

            $this->components->info('Conexión correcta con Moodle.');
            $this->components->twoColumnDetail('Sitio', (string) ($site['sitename'] ?? '—'));
            $this->components->twoColumnDetail('Usuario del token', (string) ($site['fullname'] ?? '—'));
            $this->components->twoColumnDetail('Versión de Moodle', (string) ($site['release'] ?? '—'));

            $functions = collect(is_array($site['functions'] ?? null) ? $site['functions'] : [])->pluck('name');

            if ($functions->isNotEmpty() && ! $functions->contains('core_course_get_contents')) {
                $this->components->warn('El servicio no incluye la función core_course_get_contents; agrégala al servicio web en Moodle.');
            }

            $courseId = $this->argument('course');

            if (is_numeric($courseId)) {
                $sections = $callMoodle->handle('core_course_get_contents', ['courseid' => (int) $courseId]);
                $modules = collect($sections)->sum(fn ($section): int => is_array($section) && is_array($section['modules'] ?? null) ? count($section['modules']) : 0);

                $this->components->info("Curso {$courseId}: ".count($sections)." secciones y {$modules} recursos o actividades.");
            }

            return self::SUCCESS;
        } catch (MoodleException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }
    }
}
