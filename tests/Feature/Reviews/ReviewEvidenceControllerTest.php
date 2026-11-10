<?php

use App\Enums\ReviewStatus;
use App\Models\Course;
use App\Models\Evidence;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');

    $this->reviewer = User::factory()->reviewer()->create();
    $course = Course::factory()->reviewedBy($this->reviewer)->create();
    $this->review = Review::factory()->create([
        'course_id' => $course->id,
        'reviewer_id' => $this->reviewer->id,
        'status' => ReviewStatus::InProgress,
    ]);
});

test('the reviewer attaches a file to the private disk and can download it', function () {
    $this->actingAs($this->reviewer)
        ->post(route('reviews.evidences.store', $this->review), [
            'file' => UploadedFile::fake()->create('captura.pdf', 200, 'application/pdf'),
            'description' => 'Captura del foro',
            'week_number' => 3,
        ])
        ->assertSessionHasNoErrors();

    $evidence = $this->review->evidences()->sole();
    Storage::disk('local')->assertExists($evidence->file_path);

    expect($evidence->original_name)->toBe('captura.pdf')
        ->and($evidence->week_number)->toBe(3);

    $this->actingAs($this->reviewer)
        ->get(route('reviews.evidences.download', [$this->review, $evidence]))
        ->assertDownload('captura.pdf');
});

test('pdf and image evidence is shown inline for the viewer', function (string $name, string $mimeType) {
    $this->actingAs($this->reviewer)->post(route('reviews.evidences.store', $this->review), [
        'file' => UploadedFile::fake()->create($name, 20, $mimeType),
    ]);
    $evidence = $this->review->evidences()->sole();

    $response = $this->actingAs($this->reviewer)
        ->get(route('reviews.evidences.download', [$this->review, $evidence, 'inline' => 1]))
        ->assertOk()
        ->assertHeader('Content-Type', $mimeType)
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->headers->get('Content-Disposition'))->toStartWith('inline');
})->with([
    'pdf' => ['captura.pdf', 'application/pdf'],
    'image' => ['captura.png', 'image/png'],
]);

test('other file types are always downloaded even when asked inline', function () {
    $this->actingAs($this->reviewer)->post(route('reviews.evidences.store', $this->review), [
        'file' => UploadedFile::fake()->create('acta.docx', 20, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
    ]);
    $evidence = $this->review->evidences()->sole();

    $this->actingAs($this->reviewer)
        ->get(route('reviews.evidences.download', [$this->review, $evidence, 'inline' => 1]))
        ->assertDownload('acta.docx');
});

test('a link can be attached instead of a file', function () {
    $this->actingAs($this->reviewer)
        ->post(route('reviews.evidences.store', $this->review), ['url' => 'https://auladigital.ucss.edu.pe/mod/forum/view.php?id=1'])
        ->assertSessionHasNoErrors();

    expect($this->review->evidences()->sole()->url)->toBe('https://auladigital.ucss.edu.pe/mod/forum/view.php?id=1');
});

test('an evidence needs a file or a link and rejects executable files', function () {
    $this->actingAs($this->reviewer)
        ->post(route('reviews.evidences.store', $this->review), ['description' => 'Sin nada'])
        ->assertSessionHasErrors(['file', 'url']);

    $this->actingAs($this->reviewer)
        ->post(route('reviews.evidences.store', $this->review), ['file' => UploadedFile::fake()->create('virus.exe', 10)])
        ->assertSessionHasErrors(['file']);
});

test('evidence cannot be attached to a closed review', function () {
    $this->review->update(['status' => ReviewStatus::Completed]);

    $this->actingAs($this->reviewer)
        ->post(route('reviews.evidences.store', $this->review), ['url' => 'https://example.com'])
        ->assertForbidden();
});

test('evidence of another review cannot be downloaded through this review', function () {
    $foreign = Evidence::factory()->create([
        'evidenceable_type' => (new Review)->getMorphClass(),
        'evidenceable_id' => Review::factory()->create()->id,
        'file_path' => 'reviews/x/file.pdf',
    ]);

    $this->actingAs($this->reviewer)
        ->get(route('reviews.evidences.download', [$this->review, $foreign]))
        ->assertNotFound();
});

test('other reviewers cannot download evidence', function () {
    $this->actingAs($this->reviewer)->post(route('reviews.evidences.store', $this->review), [
        'file' => UploadedFile::fake()->create('captura.pdf', 10, 'application/pdf'),
    ]);

    $this->actingAs(User::factory()->reviewer()->create())
        ->get(route('reviews.evidences.download', [$this->review, $this->review->evidences()->sole()]))
        ->assertForbidden();
});

test('the uploader removes an evidence and its file while the review is open', function () {
    $this->actingAs($this->reviewer)->post(route('reviews.evidences.store', $this->review), [
        'file' => UploadedFile::fake()->create('captura.pdf', 10, 'application/pdf'),
    ]);
    $evidence = $this->review->evidences()->sole();

    $this->actingAs($this->reviewer)
        ->delete(route('reviews.evidences.destroy', [$this->review, $evidence]))
        ->assertRedirect();

    $this->assertModelMissing($evidence);
    Storage::disk('local')->assertMissing($evidence->file_path);
});
