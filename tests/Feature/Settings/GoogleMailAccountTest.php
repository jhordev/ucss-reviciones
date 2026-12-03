<?php

use App\Http\Controllers\Settings\GoogleMailAccountController;
use App\Mail\Transport\GmailApiTransport;
use App\Models\MailSetting;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config()->set('services.google', ['client_id' => 'client-123', 'client_secret' => 'secret-456', 'redirect_uri' => 'http://localhost']);
    $this->reviewer = User::factory()->reviewer()->create(['name' => 'Jhordy Mondragón', 'email' => 'jmondragons@ucss.edu.pe']);
});

function fakeGoogle(array $token = []): void
{
    Http::fake([
        GmailApiTransport::TOKEN_URL => Http::response([
            'access_token' => 'access-xyz',
            'expires_in' => 3599,
            'refresh_token' => 'refresh-abc',
            'scope' => 'openid https://www.googleapis.com/auth/userinfo.email https://www.googleapis.com/auth/gmail.send',
            ...$token,
        ]),
        GoogleMailAccountController::USERINFO_URL => Http::response(['email' => 'JMondragonS@ucss.edu.pe']),
        GmailApiTransport::SEND_URL => Http::response(['id' => 'msg-1']),
        GoogleMailAccountController::REVOKE_URL => Http::response([]),
    ]);
}

test('the google button only exists when the oauth client is configured', function () {
    $response = $this->actingAs($this->reviewer)->get(route('mail-settings.google.redirect'));

    $response->assertRedirect();
    expect($response->headers->get('Location'))
        ->toStartWith(GoogleMailAccountController::AUTH_URL)
        ->toContain('gmail.send')
        ->toContain('access_type=offline')
        ->toContain('login_hint=jmondragons%40ucss.edu.pe');

    config()->set('services.google.client_id', null);
    $this->actingAs($this->reviewer)->get(route('mail-settings.google.redirect'))->assertNotFound();
    $this->actingAs($this->reviewer)->get(route('mail-settings.edit'))->assertInertia(fn ($page) => $page->where('google.available', false));
});

test('pasting the returned address connects the google account and keeps the message', function () {
    fakeGoogle();
    MailSetting::create([
        'user_id' => $this->reviewer->id, 'username' => 'personal@gmail.com', 'password' => 'abcdefghijklmnop',
        'from_name' => 'Jhordy', 'subject_template' => 'Asunto propio', 'body_template' => 'Cuerpo propio',
    ]);

    $this->actingAs($this->reviewer)
        ->withSession(['google_mail_oauth_state' => 'estado-1'])
        ->post(route('mail-settings.google.connect'), ['callback_url' => 'http://localhost/?state=estado-1&code=4%2F0Abc&scope=email'])
        ->assertRedirect(route('mail-settings.edit'));

    Http::assertSent(fn (Request $request) => $request->url() === GmailApiTransport::TOKEN_URL
        && $request['code'] === '4/0Abc'
        && $request['redirect_uri'] === 'http://localhost');

    $settings = MailSetting::forUser($this->reviewer);
    expect($settings->driver)->toBe('google')
        ->and($settings->username)->toBe('jmondragons@ucss.edu.pe')
        ->and($settings->google_refresh_token)->toBe('refresh-abc')
        ->and($settings->getRawOriginal('google_refresh_token'))->not->toContain('refresh-abc')
        ->and($settings->subject_template)->toBe('Asunto propio')
        ->and($settings->isReady())->toBeTrue();
});

test('a reviewer without settings gets the default message when connecting', function () {
    fakeGoogle();

    $this->actingAs($this->reviewer)
        ->withSession(['google_mail_oauth_state' => 'estado-1'])
        ->post(route('mail-settings.google.connect'), ['callback_url' => '4/0SoloElCodigo']);

    expect(MailSetting::forUser($this->reviewer))
        ->driver->toBe('google')
        ->from_name->toBe('Jhordy Mondragón')
        ->body_template->toBe(MailSetting::DEFAULT_BODY);
});

test('wrong, denied or incomplete authorizations are explained', function (string $url, array $token, string $message) {
    fakeGoogle($token);

    $this->actingAs($this->reviewer)
        ->withSession(['google_mail_oauth_state' => 'estado-1'])
        ->post(route('mail-settings.google.connect'), ['callback_url' => $url])
        ->assertSessionHasErrors(['callback_url' => $message]);

    expect(MailSetting::query()->count())->toBe(0);
})->with([
    'other attempt' => ['http://localhost/?state=otro&code=abc', [], 'Esa dirección corresponde a otro intento. Vuelve a pulsar «Abrir Google» y copia la nueva dirección.'],
    'denied' => ['http://localhost/?error=access_denied&state=estado-1', [], 'No se otorgó el permiso en Google. Si la cuenta es institucional, es posible que la universidad no permita esta aplicación.'],
    'send permission unchecked' => ['http://localhost/?state=estado-1&code=abc', ['scope' => 'openid email'], 'No marcaste el permiso «Enviar correo electrónico en tu nombre». Vuelve a intentarlo y acéptalo.'],
]);

test('mail is sent through the gmail api with the stored authorization', function () {
    fakeGoogle();
    MailSetting::create([
        'user_id' => $this->reviewer->id, 'driver' => 'google', 'username' => 'jmondragons@ucss.edu.pe',
        'google_refresh_token' => 'refresh-abc', 'from_name' => 'Jhordy Mondragón',
        'subject_template' => MailSetting::DEFAULT_SUBJECT, 'body_template' => MailSetting::DEFAULT_BODY,
    ]);

    $this->actingAs($this->reviewer)
        ->post(route('mail-settings.test'), ['email' => 'docente@gmail.com'])
        ->assertSessionHasNoErrors();

    Http::assertSent(fn (Request $request) => $request->url() === GmailApiTransport::TOKEN_URL
        && $request['grant_type'] === 'refresh_token'
        && $request['refresh_token'] === 'refresh-abc');

    Http::assertSent(function (Request $request): bool {
        if ($request->url() !== GmailApiTransport::SEND_URL) {
            return false;
        }

        $mime = base64_decode(strtr($request['raw'], '-_', '+/'));

        return $request->hasHeader('Authorization', 'Bearer access-xyz')
            && str_contains($mime, 'To: docente@gmail.com')
            && str_contains($mime, 'From: Jhordy =?utf-8?Q?Mondrag=C3=B3n?= <jmondragons@ucss.edu.pe>');
    });
});

test('an expired google authorization is explained in plain words', function () {
    Http::fake([GmailApiTransport::TOKEN_URL => Http::response(['error' => 'invalid_grant'], 400)]);
    MailSetting::create([
        'user_id' => $this->reviewer->id, 'driver' => 'google', 'username' => 'jmondragons@ucss.edu.pe',
        'google_refresh_token' => 'revocado', 'from_name' => 'Jhordy',
        'subject_template' => 'a', 'body_template' => 'b',
    ]);

    $this->actingAs($this->reviewer)
        ->post(route('mail-settings.test'), ['email' => 'docente@gmail.com'])
        ->assertInertiaFlash('toast.type', 'error')
        ->assertInertiaFlash('toast.message', 'No se pudo enviar: El permiso de Google caducó o fue retirado. Vuelve a conectar tu cuenta de Google en «Correo de envío».');
});

test('with google the form only edits the message and disconnecting revokes the permission', function () {
    fakeGoogle();
    MailSetting::create([
        'user_id' => $this->reviewer->id, 'driver' => 'google', 'username' => 'jmondragons@ucss.edu.pe',
        'google_refresh_token' => 'refresh-abc', 'from_name' => 'Jhordy',
        'subject_template' => 'a', 'body_template' => 'b',
    ]);

    $this->actingAs($this->reviewer)
        ->put(route('mail-settings.update'), ['from_name' => 'J. Mondragón', 'subject_template' => 'Informe {curso}', 'body_template' => 'Hola {docente}', 'is_active' => 1])
        ->assertSessionHasNoErrors();

    expect(MailSetting::forUser($this->reviewer))->from_name->toBe('J. Mondragón')->driver->toBe('google');

    $this->actingAs($this->reviewer)->delete(route('mail-settings.google.disconnect'))->assertRedirect(route('mail-settings.edit'));

    Http::assertSent(fn (Request $request) => $request->url() === GoogleMailAccountController::REVOKE_URL && $request['token'] === 'refresh-abc');
    expect(MailSetting::forUser($this->reviewer))
        ->driver->toBe('smtp')
        ->google_refresh_token->toBeNull()
        ->isReady()->toBeFalse();
});
