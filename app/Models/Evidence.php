<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Enums\EvidenceType;
use Database\Factories\EvidenceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * File, link or note attached to a review, review item or observation.
 *
 * @property int $id
 * @property string $evidenceable_type
 * @property int $evidenceable_id
 * @property EvidenceType $type
 * @property string|null $file_path
 * @property string|null $original_name
 * @property string|null $url
 * @property int|null $uploaded_by
 */
#[Table('evidences')]
#[Fillable([
    'evidenceable_type',
    'evidenceable_id',
    'type',
    'file_path',
    'original_name',
    'mime_type',
    'size',
    'url',
    'description',
    'week_number',
    'uploaded_by',
])]
class Evidence extends Model
{
    /** @use HasFactory<EvidenceFactory> */
    use Auditable, HasFactory;

    /**
     * @return MorphTo<Model, $this>
     */
    public function evidenceable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Content types that can be shown inside the in-app viewer, keyed by the
     * extension the server assigned when storing the file.
     *
     * @var array<string, string>
     */
    private const PREVIEWABLE_TYPES = [
        'pdf' => 'application/pdf',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
    ];

    /**
     * Content type to serve inline, or null when the file must be downloaded.
     */
    public function previewMimeType(): ?string
    {
        if ($this->file_path === null) {
            return null;
        }

        $extension = strtolower(pathinfo($this->file_path, PATHINFO_EXTENSION));

        return self::PREVIEWABLE_TYPES[$extension] ?? null;
    }

    /**
     * How the viewer shows the file: "pdf", "image" or null (download only).
     */
    public function previewKind(): ?string
    {
        $mimeType = $this->previewMimeType();

        return match (true) {
            $mimeType === null => null,
            $mimeType === 'application/pdf' => 'pdf',
            default => 'image',
        };
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => EvidenceType::class,
            'size' => 'integer',
            'week_number' => 'integer',
        ];
    }
}
