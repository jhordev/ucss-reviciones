import {
    ChevronLeft,
    ChevronRight,
    Download,
    ExternalLink,
    ZoomIn,
    ZoomOut,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import ReviewEvidenceController from '@/actions/App/Http/Controllers/Reviews/ReviewEvidenceController';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import type { ReviewEvidence } from '@/types';

/**
 * In-app viewer for the PDF and image evidences of a review. PDFs use the
 * browser's built-in viewer; images can be zoomed. The arrows (or the
 * keyboard's left/right keys) move between the previewable evidences.
 */
export default function EvidenceViewerDialog({
    reviewId,
    evidences,
    index,
    onIndexChange,
    onClose,
}: {
    reviewId: number;
    evidences: ReviewEvidence[];
    index: number | null;
    onIndexChange: (index: number) => void;
    onClose: () => void;
}) {
    const evidence = index === null ? null : (evidences[index] ?? null);
    const [loading, setLoading] = useState(true);
    const [zoomed, setZoomed] = useState(false);
    const hasMany = evidences.length > 1;

    useEffect(() => {
        setLoading(true);
        setZoomed(false);
    }, [evidence?.id]);

    const move = (step: number) => {
        if (index === null || !hasMany) {
            return;
        }

        onIndexChange((index + step + evidences.length) % evidences.length);
    };

    const previewUrl = evidence
        ? ReviewEvidenceController.download([reviewId, evidence.id], {
              query: { inline: 1 },
          }).url
        : '';
    const downloadUrl = evidence
        ? ReviewEvidenceController.download([reviewId, evidence.id]).url
        : '';

    return (
        <Dialog
            open={evidence !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent
                className="flex h-[92vh] w-full flex-col gap-3 p-4 sm:max-w-5xl"
                onKeyDown={(event) => {
                    if (event.key === 'ArrowLeft') {
                        move(-1);
                    }

                    if (event.key === 'ArrowRight') {
                        move(1);
                    }
                }}
            >
                {evidence && (
                    <>
                        <div className="flex flex-wrap items-start justify-between gap-3 pr-8">
                            <div className="grid min-w-0 gap-1">
                                <DialogTitle className="truncate">
                                    {evidence.original_name}
                                </DialogTitle>
                                <DialogDescription>
                                    {[
                                        evidence.description,
                                        evidence.week_number &&
                                            `Semana ${evidence.week_number}`,
                                        evidence.uploaded_by,
                                    ]
                                        .filter(Boolean)
                                        .join(' · ') ||
                                        'Evidencia adjunta a la revisión.'}
                                </DialogDescription>
                            </div>
                            <div className="flex flex-wrap gap-2">
                                {evidence.preview === 'image' && (
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() => setZoomed(!zoomed)}
                                    >
                                        {zoomed ? <ZoomOut /> : <ZoomIn />}
                                        {zoomed ? 'Ajustar' : 'Tamaño real'}
                                    </Button>
                                )}
                                <Button variant="outline" size="sm" asChild>
                                    <a
                                        href={previewUrl}
                                        target="_blank"
                                        rel="noreferrer noopener"
                                    >
                                        <ExternalLink /> Abrir en otra pestaña
                                    </a>
                                </Button>
                                <Button size="sm" asChild>
                                    <a href={downloadUrl}>
                                        <Download /> Descargar
                                    </a>
                                </Button>
                            </div>
                        </div>

                        <div className="relative min-h-0 flex-1 overflow-hidden rounded-md border bg-muted">
                            {loading && (
                                <div className="absolute inset-0 grid place-items-center text-sm text-muted-foreground">
                                    <span className="flex items-center gap-2">
                                        <Spinner /> Cargando la evidencia...
                                    </span>
                                </div>
                            )}
                            {evidence.preview === 'pdf' ? (
                                <iframe
                                    key={evidence.id}
                                    src={previewUrl}
                                    title={
                                        evidence.original_name ?? 'Evidencia'
                                    }
                                    className="size-full"
                                    onLoad={() => setLoading(false)}
                                />
                            ) : (
                                <div
                                    className={cn(
                                        'size-full',
                                        zoomed
                                            ? 'overflow-auto'
                                            : 'grid place-items-center p-2',
                                    )}
                                >
                                    <img
                                        key={evidence.id}
                                        src={previewUrl}
                                        alt={
                                            evidence.description ??
                                            evidence.original_name ??
                                            'Evidencia'
                                        }
                                        onLoad={() => setLoading(false)}
                                        onError={() => setLoading(false)}
                                        onClick={() => setZoomed(!zoomed)}
                                        className={cn(
                                            'rounded-sm',
                                            zoomed
                                                ? 'max-w-none cursor-zoom-out'
                                                : 'max-h-full max-w-full cursor-zoom-in object-contain',
                                        )}
                                    />
                                </div>
                            )}

                            {hasMany && (
                                <>
                                    <Button
                                        variant="secondary"
                                        size="icon"
                                        className="absolute top-1/2 left-2 -translate-y-1/2 rounded-full shadow-md"
                                        onClick={() => move(-1)}
                                        aria-label="Evidencia anterior"
                                    >
                                        <ChevronLeft />
                                    </Button>
                                    <Button
                                        variant="secondary"
                                        size="icon"
                                        className="absolute top-1/2 right-2 -translate-y-1/2 rounded-full shadow-md"
                                        onClick={() => move(1)}
                                        aria-label="Evidencia siguiente"
                                    >
                                        <ChevronRight />
                                    </Button>
                                </>
                            )}
                        </div>

                        <div className="flex items-center justify-between gap-2 text-xs text-muted-foreground">
                            <span>
                                {hasMany && index !== null
                                    ? `${index + 1} de ${evidences.length} · usa las flechas para pasar de una a otra`
                                    : 'Si tu dispositivo no muestra el archivo aquí, usa “Descargar”.'}
                            </span>
                            <DialogClose asChild>
                                <Button variant="secondary" size="sm">
                                    Cerrar
                                </Button>
                            </DialogClose>
                        </div>
                    </>
                )}
            </DialogContent>
        </Dialog>
    );
}
