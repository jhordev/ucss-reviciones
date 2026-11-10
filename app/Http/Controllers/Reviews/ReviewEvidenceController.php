<?php

namespace App\Http\Controllers\Reviews;

use App\Enums\EvidenceType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reviews\ReviewEvidenceRequest;
use App\Models\Evidence;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Files and links attached to a review. Files live on the private disk.
 */
class ReviewEvidenceController extends Controller
{
    public function store(ReviewEvidenceRequest $request, Review $review): RedirectResponse
    {
        $file = $request->file('file');
        $attributes = [
            'description' => $request->validated('description'),
            'week_number' => $request->validated('week_number'),
            'uploaded_by' => $request->user()?->id,
        ];

        if ($file instanceof UploadedFile) {
            $path = $file->store("reviews/{$review->id}", 'local');

            if ($path === false) {
                throw new RuntimeException('No se pudo guardar el archivo.');
            }

            $review->evidences()->create([
                ...$attributes,
                'type' => EvidenceType::File,
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType(),
                'size' => $file->getSize(),
            ]);
        } else {
            $review->evidences()->create([
                ...$attributes,
                'type' => EvidenceType::Link,
                'url' => $request->validated('url'),
            ]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Evidencia adjuntada.']);

        return back();
    }

    /**
     * With ?inline=1, PDFs and images are shown inside the in-app viewer;
     * any other file type is always downloaded.
     */
    public function download(Request $request, Review $review, Evidence $evidence): StreamedResponse
    {
        Gate::authorize('view', $review);
        $this->ensureBelongsTo($evidence, $review);
        abort_if($evidence->file_path === null || ! Storage::disk('local')->exists($evidence->file_path), 404, 'El archivo no está disponible.');

        $previewMimeType = $evidence->previewMimeType();

        if ($request->boolean('inline') && $previewMimeType !== null) {
            return Storage::disk('local')->response($evidence->file_path, $evidence->original_name, [
                'Content-Type' => $previewMimeType,
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return Storage::disk('local')->download($evidence->file_path, $evidence->original_name);
    }

    /**
     * Remove an evidence while the review is open. Only its uploader or an administrator.
     */
    public function destroy(Request $request, Review $review, Evidence $evidence): RedirectResponse
    {
        Gate::authorize('update', $review);
        $this->ensureBelongsTo($evidence, $review);

        /** @var User $user */
        $user = $request->user();
        abort_unless($user->isAdmin() || $evidence->uploaded_by === $user->id, 403);

        $evidence->delete();

        if ($evidence->file_path !== null) {
            Storage::disk('local')->delete($evidence->file_path);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Evidencia eliminada.']);

        return back();
    }

    /**
     * The evidence must be attached to the review in the URL.
     */
    private function ensureBelongsTo(Evidence $evidence, Review $review): void
    {
        abort_unless(
            $evidence->evidenceable_type === $review->getMorphClass() && (int) $evidence->evidenceable_id === $review->id,
            404,
        );
    }
}
