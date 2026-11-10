import { Form } from '@inertiajs/react';
import { Download, Eye, File, FileText, Link2, Paperclip } from 'lucide-react';
import { useState } from 'react';
import ReviewEvidenceController from '@/actions/App/Http/Controllers/Reviews/ReviewEvidenceController';
import DeleteButton from '@/components/admin/delete-button';
import FormField from '@/components/admin/form-field';
import EvidenceViewerDialog from '@/components/reviews/evidence-viewer-dialog';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { formatDateTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { ReviewEvidence } from '@/types';

const formatSize = (bytes: number | null) => {
    if (!bytes) {
        return '';
    }

    return bytes >= 1024 * 1024
        ? `${(bytes / 1024 / 1024).toFixed(1)} MB`
        : `${Math.ceil(bytes / 1024)} KB`;
};

export default function ReviewEvidencePanel({
    reviewId,
    evidences,
    editable,
    rules,
}: {
    reviewId: number;
    evidences: ReviewEvidence[];
    editable: boolean;
    rules: { max_kilobytes: number; mimes: string[]; total_weeks: number };
}) {
    const accept = rules.mimes.map((ext) => `.${ext}`).join(',');
    const previewable = evidences.filter(
        (evidence) => evidence.type === 'file' && evidence.preview !== null,
    );
    const [viewingIndex, setViewingIndex] = useState<number | null>(null);

    const openViewer = (evidence: ReviewEvidence) => {
        setViewingIndex(
            previewable.findIndex((candidate) => candidate.id === evidence.id),
        );
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    <Paperclip className="size-4" /> Evidencias
                </CardTitle>
                <CardDescription>
                    Capturas, informes o enlaces que respaldan la revisión.
                    Máximo {Math.round(rules.max_kilobytes / 1024)} MB por
                    archivo. Los PDF y las imágenes se pueden ver sin
                    descargarlos.
                </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-4">
                {editable && (
                    <Form
                        {...ReviewEvidenceController.store.form(reviewId)}
                        options={{ preserveScroll: true }}
                        resetOnSuccess
                        className="grid gap-3 rounded-lg border border-dashed p-3"
                    >
                        {({ errors, processing, progress }) => (
                            <>
                                <FormField
                                    id="evidence_file"
                                    label="Archivo"
                                    error={errors.file}
                                >
                                    <Input
                                        id="evidence_file"
                                        name="file"
                                        type="file"
                                        accept={accept}
                                    />
                                </FormField>
                                <FormField
                                    id="evidence_url"
                                    label="O enlace"
                                    error={errors.url}
                                >
                                    <Input
                                        id="evidence_url"
                                        name="url"
                                        type="url"
                                        placeholder="https://auladigital.ucss.edu.pe/..."
                                    />
                                </FormField>
                                <div className="grid grid-cols-[1fr_6rem] gap-2">
                                    <FormField
                                        id="evidence_description"
                                        label="Descripción"
                                        error={errors.description}
                                    >
                                        <Input
                                            id="evidence_description"
                                            name="description"
                                            placeholder="Captura del foro de la semana 3"
                                        />
                                    </FormField>
                                    <FormField
                                        id="evidence_week"
                                        label="Semana"
                                        error={errors.week_number}
                                    >
                                        <Input
                                            id="evidence_week"
                                            name="week_number"
                                            type="number"
                                            min={1}
                                            max={rules.total_weeks}
                                        />
                                    </FormField>
                                </div>
                                {progress && (
                                    <progress
                                        value={progress.percentage}
                                        max={100}
                                        className="w-full"
                                    />
                                )}
                                <Button
                                    type="submit"
                                    size="sm"
                                    disabled={processing}
                                >
                                    {processing
                                        ? 'Subiendo...'
                                        : 'Adjuntar evidencia'}
                                </Button>
                            </>
                        )}
                    </Form>
                )}

                {evidences.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Sin evidencias adjuntas.
                    </p>
                ) : (
                    <ul className="grid gap-2">
                        {evidences.map((evidence) => {
                            const canPreview =
                                evidence.type === 'file' &&
                                evidence.preview !== null;
                            const downloadUrl =
                                ReviewEvidenceController.download([
                                    reviewId,
                                    evidence.id,
                                ]).url;

                            return (
                                <li
                                    key={evidence.id}
                                    className="flex items-start gap-3 rounded-lg border p-3 text-sm transition-colors hover:border-primary/30"
                                >
                                    <EvidenceThumbnail
                                        evidence={evidence}
                                        src={
                                            ReviewEvidenceController.download(
                                                [reviewId, evidence.id],
                                                { query: { inline: 1 } },
                                            ).url
                                        }
                                        onOpen={() => openViewer(evidence)}
                                    />
                                    <div className="grid min-w-0 flex-1 gap-0.5">
                                        {evidence.type === 'file' ? (
                                            canPreview ? (
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        openViewer(evidence)
                                                    }
                                                    className="truncate text-left font-medium hover:text-primary hover:underline"
                                                >
                                                    {evidence.original_name}
                                                </button>
                                            ) : (
                                                <a
                                                    href={downloadUrl}
                                                    className="truncate font-medium hover:text-primary hover:underline"
                                                >
                                                    {evidence.original_name}
                                                </a>
                                            )
                                        ) : (
                                            <a
                                                href={evidence.url ?? '#'}
                                                target="_blank"
                                                rel="noreferrer noopener"
                                                className="truncate font-medium hover:text-primary hover:underline"
                                            >
                                                {evidence.url}
                                            </a>
                                        )}
                                        {evidence.description && (
                                            <span>{evidence.description}</span>
                                        )}
                                        <span className="text-xs text-muted-foreground">
                                            {[
                                                evidence.week_number &&
                                                    `Semana ${evidence.week_number}`,
                                                formatSize(evidence.size),
                                                evidence.uploaded_by,
                                                formatDateTime(
                                                    evidence.created_at,
                                                ),
                                            ]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </span>
                                    </div>
                                    <div className="flex shrink-0 items-center gap-1">
                                        {canPreview && (
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                className="size-8 text-primary"
                                                onClick={() =>
                                                    openViewer(evidence)
                                                }
                                                aria-label="Ver evidencia"
                                                title="Ver"
                                            >
                                                <Eye />
                                            </Button>
                                        )}
                                        {evidence.type === 'file' && (
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                className="size-8"
                                                asChild
                                            >
                                                <a
                                                    href={downloadUrl}
                                                    aria-label="Descargar evidencia"
                                                    title="Descargar"
                                                >
                                                    <Download />
                                                </a>
                                            </Button>
                                        )}
                                        {evidence.can_delete && (
                                            <DeleteButton
                                                action={ReviewEvidenceController.destroy(
                                                    [reviewId, evidence.id],
                                                )}
                                                title="¿Eliminar esta evidencia?"
                                            />
                                        )}
                                    </div>
                                </li>
                            );
                        })}
                    </ul>
                )}
            </CardContent>

            <EvidenceViewerDialog
                reviewId={reviewId}
                evidences={previewable}
                index={viewingIndex}
                onIndexChange={setViewingIndex}
                onClose={() => setViewingIndex(null)}
            />
        </Card>
    );
}

const thumbnailClassName =
    'flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-md border';

/**
 * Small preview at the left of each evidence: the image itself, or an icon
 * for PDFs, other files and links.
 */
function EvidenceThumbnail({
    evidence,
    src,
    onOpen,
}: {
    evidence: ReviewEvidence;
    src: string;
    onOpen: () => void;
}) {
    if (evidence.type === 'file' && evidence.preview === 'image') {
        return (
            <button
                type="button"
                onClick={onOpen}
                className={cn(
                    thumbnailClassName,
                    'bg-muted transition hover:ring-2 hover:ring-primary/40',
                )}
                aria-label={`Ver ${evidence.original_name ?? 'imagen'}`}
            >
                <img
                    src={src}
                    alt=""
                    loading="lazy"
                    className="size-full object-cover"
                />
            </button>
        );
    }

    if (evidence.type === 'file' && evidence.preview === 'pdf') {
        return (
            <button
                type="button"
                onClick={onOpen}
                className={cn(
                    thumbnailClassName,
                    'border-red-200 bg-red-50 text-red-600 transition hover:ring-2 hover:ring-red-300 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-400',
                )}
                aria-label={`Ver ${evidence.original_name ?? 'PDF'}`}
            >
                <FileText className="size-5" />
            </button>
        );
    }

    if (evidence.type === 'file') {
        return (
            <span
                className={cn(
                    thumbnailClassName,
                    'bg-muted text-muted-foreground',
                )}
            >
                <File className="size-5" />
            </span>
        );
    }

    return (
        <span className={cn(thumbnailClassName, 'bg-primary/10 text-primary')}>
            <Link2 className="size-5" />
        </span>
    );
}
