<?php

use App\Actions\Moodle\ParseMoodlePages;
use App\Enums\MoodleSyncStatus;
use App\Enums\ReviewStatus;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\MoodleSyncRun;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Sleep;

beforeEach(function () {
    config()->set('monitoring.moodle.url', 'https://auladigital.ucss.edu.pe');
    config()->set('monitoring.moodle.token', null);
    Sleep::fake();

    $this->reviewer = User::factory()->reviewer()->create();
    RateLimiter::clear("moodle-login:{$this->reviewer->id}");
});

const MOODLE_LOGIN_PAGE = '<html><body><form action="https://auladigital.ucss.edu.pe/login/index.php" method="post" id="login">'
    .'<input type="hidden" name="logintoken" value="tok123"><input name="username"><input name="password"></form></body></html>';

const MOODLE_DASHBOARD = '<html><body><span class="usertext mr-1">Jhordy Mondragón Saucedo</span>'
    .'<a href="https://auladigital.ucss.edu.pe/login/logout.php?sesskey=abc">Salir</a></body></html>';

function moodleCoursePage(): string
{
    return <<<'HTML'
    <html><body>
    <div class="page-header-headings"><h1>ALGORITMICA 1 - 386C</h1></div>
    <a href="https://auladigital.ucss.edu.pe/login/logout.php?sesskey=abc">Salir</a>
    <ul class="topics">
      <li id="section-0" class="section main clearfix"><h3 class="sectionname"><span>General</span></h3>
        <ul class="section img-text">
          <li class="activity label modtype_label" id="module-1"><div class="contentwithoutlink"><p>¡Bienvenidos al curso!</p></div></li>
          <li class="activity resource modtype_resource" id="module-2"><a href="#"><span class="instancename">Sílabo 2026-II<span class="accesshide"> Archivo</span></span></a></li>
          <li class="activity resource modtype_resource" id="module-3"><a class="dimmed" href="#"><span class="instancename">Lineamientos de evaluación<span class="accesshide"> Archivo</span></span></a></li>
        </ul>
      </li>
      <li id="section-1" class="section main clearfix"><h3 class="sectionname"><span>Semana 1</span></h3>
        <ul class="section img-text">
          <li class="activity resource modtype_resource" id="module-4"><a href="#"><span class="instancename">PPT Introducción<span class="accesshide"> Archivo</span></span></a></li>
          <li class="activity assign modtype_assign" id="module-5"><a href="#"><span class="instancename">Tarea 1<span class="accesshide"> Tarea</span></span></a></li>
        </ul>
      </li>
      <li id="section-2" class="section main clearfix hidden"><h3 class="sectionname"><span>Semana 2</span></h3>
        <ul class="section img-text">
          <li class="activity resource modtype_resource" id="module-6"><a href="#"><span class="instancename">PPT oculto</span></a></li>
        </ul>
      </li>
    </ul></body></html>
    HTML;
}

function moodleParticipantsPage(): string
{
    return <<<'HTML'
    <html><body><a href="https://auladigital.ucss.edu.pe/login/logout.php?sesskey=abc">Salir</a>
    <table id="participants"><tbody>
      <tr><th><a href="https://auladigital.ucss.edu.pe/user/view.php?id=9&course=4321">Wilson Huancaruna Cubas</a></th><td>Profesor</td></tr>
      <tr><th><a href="https://auladigital.ucss.edu.pe/user/view.php?id=10&course=4321">Ana Pérez</a></th><td>Estudiante</td></tr>
      <tr><th><a href="https://auladigital.ucss.edu.pe/user/view.php?id=11&course=4321">Luis Díaz</a></th><td>Estudiante</td></tr>
      <tr class="emptyrow"><td></td></tr>
    </tbody></table></body></html>
    HTML;
}

function fakeAulaDigital(bool $validPassword = true): void
{
    Http::fake(function (Request $request) use ($validPassword) {
        $path = parse_url($request->url(), PHP_URL_PATH);

        return match (true) {
            $path === '/login/index.php' && $request->method() === 'GET' => Http::response(MOODLE_LOGIN_PAGE, 200, ['Set-Cookie' => 'MoodleSession=anonima; path=/']),
            $path === '/login/index.php' => Http::response(
                $validPassword ? MOODLE_DASHBOARD : MOODLE_LOGIN_PAGE.'<a id="loginerrormessage">Datos erróneos</a>',
                200,
                $validPassword ? ['Set-Cookie' => 'MoodleSession=sesion-valida; path=/'] : [],
            ),
            $path === '/course/view.php' => Http::response(moodleCoursePage()),
            $path === '/user/index.php' => Http::response(moodleParticipantsPage()),
            default => Http::response('', 404),
        };
    });
}

test('the reviewer signs in through the Aula Digital login form and only the encrypted session is kept', function () {
    fakeAulaDigital();

    $this->actingAs($this->reviewer)
        ->post(route('moodle-account.store'), ['moodle_username' => 'jmondragons', 'moodle_password' => 'ClaveSecreta#1'])
        ->assertSessionHasNoErrors();

    Http::assertSent(fn (Request $request) => $request->url() === 'https://auladigital.ucss.edu.pe/login/index.php'
        && $request->method() === 'POST'
        && $request['username'] === 'jmondragons'
        && $request['logintoken'] === 'tok123');

    $this->reviewer->refresh();
    $storedRow = json_encode(DB::table('users')->where('id', $this->reviewer->id)->first());

    expect($this->reviewer->hasMoodleAccount())->toBeTrue()
        ->and($this->reviewer->moodle_fullname)->toBe('Jhordy Mondragón Saucedo')
        ->and(collect($this->reviewer->moodle_session)->pluck('Value')->all())->toContain('sesion-valida')
        ->and($storedRow)->not->toContain('sesion-valida')
        ->and($storedRow)->not->toContain('ClaveSecreta#1')
        ->and(AuditLog::query()->get()->toJson())->not->toContain('sesion-valida');
});

test('a wrong password reports the remaining attempts and sign-in stops after three failures', function () {
    fakeAulaDigital(validPassword: false);

    foreach ([2, 1] as $remaining) {
        $this->actingAs($this->reviewer)
            ->post(route('moodle-account.store'), ['moodle_username' => 'jmondragons', 'moodle_password' => 'mala'])
            ->assertSessionHasErrors(['moodle_password' => "Usuario o contraseña de Moodle incorrectos. Te quedan {$remaining} intento(s)."]);
    }

    $this->actingAs($this->reviewer)
        ->post(route('moodle-account.store'), ['moodle_username' => 'jmondragons', 'moodle_password' => 'mala'])
        ->assertSessionHasErrors('moodle_password');

    $postsAfterThreeFailures = Http::recorded(fn (Request $request) => $request->method() === 'POST')->count();

    $this->actingAs($this->reviewer)
        ->post(route('moodle-account.store'), ['moodle_username' => 'jmondragons', 'moodle_password' => 'otra'])
        ->assertSessionHasErrors('moodle_password');

    expect($postsAfterThreeFailures)->toBe(3)
        ->and(Http::recorded(fn (Request $request) => $request->method() === 'POST')->count())->toBe(3)
        ->and($this->reviewer->fresh()->hasMoodleAccount())->toBeFalse();
});

test('the course page and participants are read with the reviewer session', function () {
    fakeAulaDigital();
    $this->reviewer->forceFill([
        'moodle_username' => 'jmondragons',
        'moodle_session' => [['Name' => 'MoodleSession', 'Value' => 'sesion-valida', 'Domain' => 'auladigital.ucss.edu.pe', 'Path' => '/']],
        'moodle_fullname' => 'Jhordy',
    ])->save();
    $course = Course::factory()->reviewedBy($this->reviewer)->create(['moodle_course_id' => '4321', 'enrolled_students' => 10]);
    $review = Review::factory()->create(['course_id' => $course->id, 'reviewer_id' => $this->reviewer->id, 'status' => ReviewStatus::InProgress]);

    $this->actingAs($this->reviewer)->post(route('reviews.moodle-sync', $review))->assertRedirect();

    Http::assertSent(fn (Request $request) => str_contains($request->url(), '/course/view.php?id=4321')
        && str_contains($request->header('Cookie')[0] ?? '', 'MoodleSession=sesion-valida'));

    $run = MoodleSyncRun::query()->sole();

    expect($run->status)->toBe(MoodleSyncStatus::Succeeded)
        ->and($run->summary['course_name'])->toBe('ALGORITMICA 1 - 386C')
        ->and($run->summary['teachers'])->toBe(['Wilson Huancaruna Cubas'])
        ->and($run->summary['students'])->toBe(2)
        ->and($run->summary['sections'])->toBe(3)
        ->and($run->summary['modules'])->toBe(4)
        ->and($review->fresh()->enrolled_students)->toBe(2);
});

test('the course page is parsed into sections and visible activities', function () {
    $course = app(ParseMoodlePages::class)->course(moodleCoursePage());

    expect($course['course_name'])->toBe('ALGORITMICA 1 - 386C')
        ->and($course['sections'][0]['modules'])->toBe([
            ['modname' => 'label', 'name' => '¡Bienvenidos al curso!', 'visible' => 1],
            ['modname' => 'resource', 'name' => 'Sílabo 2026-II', 'visible' => 1],
            ['modname' => 'resource', 'name' => 'Lineamientos de evaluación', 'visible' => 0],
        ])
        ->and($course['sections'][1]['name'])->toBe('Semana 1')
        ->and($course['sections'][2]['modules'][0]['visible'])->toBe(0);
});

test('an expired session disconnects the account and asks to sign in again', function () {
    Http::fake(['*' => Http::response(MOODLE_LOGIN_PAGE)]);
    $this->reviewer->forceFill(['moodle_username' => 'jmondragons', 'moodle_session' => [['Name' => 'MoodleSession', 'Value' => 'vencida', 'Domain' => 'auladigital.ucss.edu.pe', 'Path' => '/']], 'moodle_fullname' => 'Jhordy'])->save();
    $course = Course::factory()->reviewedBy($this->reviewer)->create(['moodle_course_id' => '4321']);
    $review = Review::factory()->create(['course_id' => $course->id, 'reviewer_id' => $this->reviewer->id, 'status' => ReviewStatus::InProgress]);

    $this->actingAs($this->reviewer)->post(route('reviews.moodle-sync', $review));

    expect($this->reviewer->fresh()->hasMoodleAccount())->toBeFalse()
        ->and(MoodleSyncRun::query()->sole()->error)->toContain('Vuelve a conectar tu cuenta de Moodle');
});

test('the Aula Digital not answering is retried three times and then reported', function () {
    Http::fake(['*' => Http::response('Error', 502)]);

    $this->actingAs($this->reviewer)
        ->post(route('moodle-account.store'), ['moodle_username' => 'jmondragons', 'moodle_password' => 'clave'])
        ->assertSessionHasErrors(['moodle_password']);

    Http::assertSentCount(3);
    expect(session('errors')->first('moodle_password'))->toContain('Se intentó 3 veces');
});

test('a reviewer can disconnect the Moodle account', function () {
    $this->reviewer->forceFill(['moodle_username' => 'jmondragons', 'moodle_session' => [['Name' => 'MoodleSession', 'Value' => 'x']], 'moodle_fullname' => 'Jhordy'])->save();

    $this->actingAs($this->reviewer)->delete(route('moodle-account.destroy'))->assertRedirect();

    expect($this->reviewer->fresh()->hasMoodleAccount())->toBeFalse();
});

test('teachers cannot connect a Moodle account here', function () {
    Http::fake();

    $this->actingAs(User::factory()->coordinator()->create())
        ->post(route('moodle-account.store'), ['moodle_username' => 'x', 'moodle_password' => 'y'])
        ->assertForbidden();

    Http::assertNothingSent();
});
