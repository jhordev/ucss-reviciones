import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    FileText,
    History,
    Mail,
    Send,
    Settings,
    XCircle,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { toast } from 'sonner';
import MailSettingController from '@/actions/App/Http/Controllers/Settings/MailSettingController';
import ReportMailingController from '@/actions/App/Http/Controllers/Reviews/ReportMailingController';
import ReviewReportController from '@/actions/App/Http/Controllers/Reviews/ReviewReportController';
import DataTable from '@/components/admin/data-table';
import ListFilters from '@/components/admin/list-filters';
import PageHeader from '@/components/admin/page-header';
import PdfViewerDialog from '@/components/reports/pdf-viewer-dialog';
import { ComplianceValue } from '@/components/reviews/review-badges';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

type SelectOption = { value: number; label: string };

type LastEmail = {
    status: 'sent' | 'failed';
    sent_at: string;
    recipient: string;
    sent_by?: string | null;
    error: string | null;
};

type Row = {
    id: number;
    course: string;
    campus: string | null;
    teacher: string | null;
    email: string | null;
    email_valid: boolean;
    reviewer: string | null;
    compliance_percentage: number | null;
    sent_count: number;
    last_email: LastEmail | null;
};

type SendResult = {
    review_id: number;
    ok: boolean;
    recipient: string;
    error: string | null;
    sent_at: string;
};

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

function formatDate(value: string): string {
    return new Date(value).toLocaleString('es-PE', {
        dateStyle: 'short',
        timeStyle: 'short',
    });
}

function SendStatus({ row }: { row: Row }) {
    if (!row.last_email) {
        return <Badge variant="outline">Sin enviar</Badge>;
    }

    if (row.last_email.status === 'sent') {
        return (
            <div className="grid gap-0.5">
                <Badge className="w-fit bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                    <CheckCircle2 /> Enviado
                    {row.sent_count > 1 ? ` ×${row.sent_count}` : ''}
                </Badge>
                <span className="text-xs text-muted-foreground">
                    {formatDate(row.last_email.sent_at)}
                    {row.last_email.sent_by
                        ? ` · ${row.last_email.sent_by}`
                        : ''}
                </span>
            </div>
        );
    }

    return (
        <div className="grid max-w-64 gap-0.5">
            <Badge variant="destructive" className="w-fit">
                <XCircle /> Falló
            </Badge>
            <span className="text-xs text-destructive">
                {row.last_email.error}
            </span>
        </div>
    );
}

export default function ReportEmailsIndex({
    periods,
    stages,
    campuses,
    programs,
    reviewers,
    filters,
    stage,
    pendingReviews,
    reviews,
    mail,
    isAdmin,
    batchSize,
}: {
    periods: SelectOption[];
    stages: SelectOption[];
    campuses: SelectOption[];
    programs: SelectOption[];
    reviewers: SelectOption[];
    filters: {
        period: number | null;
        stage: number | null;
        campus: number | null;
        program: number | null;
        reviewer: number | null;
        search: string;
    };
    stage: { id: number; number: number; name: string } | null;
    pendingReviews: number;
    reviews: Row[];
    mail: { configured: boolean; active: boolean; sender: string | null };
    isAdmin: boolean;
    batchSize: number;
}) {
    const [selected, setSelected] = useState<Set<number>>(new Set());
    const [updates, setUpdates] = useState<Record<number, SendResult>>({});
    const [progress, setProgress] = useState<{
        done: number;
        total: number;
    } | null>(null);

    // Rows with the results of this session applied over the server data.
    const rows = useMemo<Row[]>(
        () =>
            reviews.map((row) => {
                const result = updates[row.id];

                if (!result) {
                    return row;
                }

                return {
                    ...row,
                    sent_count: row.sent_count + (result.ok ? 1 : 0),
                    last_email: {
                        status: result.ok ? 'sent' : 'failed',
                        sent_at: result.sent_at,
                        recipient: result.recipient,
                        error: result.error,
                    },
                };
            }),
        [reviews, updates],
    );

    const sendable = rows.filter((row) => row.email_valid);
    const notSent = sendable.filter(
        (row) => row.sent_count === 0 || row.last_email?.status === 'failed',
    );
    const withoutEmail = rows.length - sendable.length;
    const sentTotal = rows.filter((row) => row.sent_count > 0).length;
    const canSend = mail.configured && mail.active && progress === null;

    const toggle = (id: number) =>
        setSelected((current) => {
            const next = new Set(current);

            if (next.has(id)) {
                next.delete(id);
            } else {
                next.add(id);
            }

            return next;
        });

    const send = async () => {
        const ids = rows
            .filter((row) => selected.has(row.id) && row.email_valid)
            .map((row) => row.id);

        if (ids.length === 0) {
            return;
        }

        const resent = rows.filter(
            (row) => ids.includes(row.id) && row.sent_count > 0,
        ).length;

        if (
            !window.confirm(
                `Se enviará el informe de la etapa ${stage?.number} a ${ids.length} docente(s)` +
                    (resent > 0
                        ? `. ${resent} ya lo recibieron antes y lo recibirán otra vez`
                        : '') +
                    '. ¿Continuar?',
            )
        ) {
            return;
        }

        setProgress({ done: 0, total: ids.length });
        let ok = 0;
        let failed = 0;

        for (let start = 0; start < ids.length; start += batchSize) {
            const batch = ids.slice(start, start + batchSize);

            try {
                const response = await fetch(
                    ReportMailingController.send().url,
                    {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-XSRF-TOKEN': xsrfToken(),
                        },
                        body: JSON.stringify({ reviews: batch }),
                    },
                );
                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.message ?? `Error ${response.status}`);
                }

                const results = data.results as SendResult[];
                ok += results.filter((result) => result.ok).length;
                failed += results.filter((result) => !result.ok).length;
                setUpdates((current) => ({
                    ...current,
                    ...Object.fromEntries(
                        results.map((result) => [result.review_id, result]),
                    ),
                }));
            } catch (error) {
                failed += batch.length;
                toast.error(
                    `No se pudo enviar un lote: ${error instanceof Error ? error.message : 'error desconocido'}`,
                );
            }

            setProgress({
                done: Math.min(start + batch.length, ids.length),
                total: ids.length,
            });
        }

        setProgress(null);
        setSelected(new Set());

        if (failed === 0) {
            toast.success(`${ok} informe(s) enviados correctamente.`);
        } else {
            toast.warning(
                `${ok} enviados y ${failed} con error. Revisa el detalle en la tabla.`,
            );
        }

        router.reload({
            only: ['reviews'],
            onSuccess: () => setUpdates({}),
        });
    };

    return (
        <>
            <Head title="Envío de informes" />
            <div className="flex flex-col gap-6 p-4">
                <PageHeader
                    title="Envío de informes a docentes"
                    description={
                        isAdmin
                            ? 'Elige el semestre y la etapa de revisión: cada docente recibe por correo el informe en PDF de su aula. Como administrador ves las revisiones de todos los revisores; los correos salen desde tu cuenta.'
                            : 'Elige el semestre y la etapa de revisión: los docentes de las aulas que revisaste reciben por correo su informe en PDF, enviado desde tu cuenta.'
                    }
                    actions={
                        <>
                            <Button variant="outline" asChild>
                                <Link href={ReportMailingController.history()}>
                                    <History /> Historial de envíos
                                </Link>
                            </Button>
                            <Button variant="outline" asChild>
                                <Link href={MailSettingController.edit()}>
                                    <Settings /> Mi correo de envío
                                </Link>
                            </Button>
                        </>
                    }
                />

                {!mail.configured ? (
                    <Alert variant="destructive">
                        <AlertTriangle />
                        <AlertTitle>Falta configurar tu correo</AlertTitle>
                        <AlertDescription>
                            <p>
                                Registra tu cuenta de Gmail y su contraseña de
                                aplicación en{' '}
                                <Link
                                    href={MailSettingController.edit()}
                                    className="font-medium underline"
                                >
                                    Configuración → Correo de envío
                                </Link>{' '}
                                antes de enviar los informes.
                            </p>
                        </AlertDescription>
                    </Alert>
                ) : !mail.active ? (
                    <Alert variant="destructive">
                        <AlertTriangle />
                        <AlertTitle>Tu envío está desactivado</AlertTitle>
                        <AlertDescription>
                            <p>
                                Actívalo en{' '}
                                <Link
                                    href={MailSettingController.edit()}
                                    className="font-medium underline"
                                >
                                    Correo de envío
                                </Link>
                                .
                            </p>
                        </AlertDescription>
                    </Alert>
                ) : (
                    <p className="flex items-center gap-2 text-sm text-muted-foreground">
                        <Mail className="size-4" /> Se enviará desde{' '}
                        <span className="font-medium text-foreground">
                            {mail.sender}
                        </span>
                    </p>
                )}

                <ListFilters
                    search={filters.search}
                    placeholder="Buscar docente, correo o asignatura..."
                    selects={[
                        {
                            name: 'period',
                            label: 'Semestre',
                            value: filters.period,
                            options: periods,
                            allowEmpty: false,
                        },
                        {
                            name: 'stage',
                            label: 'Etapa',
                            value: filters.stage,
                            options: stages,
                            allowEmpty: false,
                        },
                        {
                            name: 'campus',
                            label: 'Sede',
                            value: filters.campus,
                            options: campuses,
                        },
                        {
                            name: 'program',
                            label: 'Programa',
                            value: filters.program,
                            options: programs,
                        },
                        ...(isAdmin
                            ? [
                                  {
                                      name: 'reviewer',
                                      label: 'Par observador',
                                      value: filters.reviewer,
                                      options: reviewers,
                                  },
                              ]
                            : []),
                    ]}
                />

                {stage && (
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        {[
                            {
                                label: 'Revisiones finalizadas',
                                value: rows.length,
                            },
                            { label: 'Informes ya enviados', value: sentTotal },
                            {
                                label: 'Por enviar',
                                value: notSent.length,
                            },
                            {
                                label: 'Docentes sin correo válido',
                                value: withoutEmail,
                            },
                        ].map((item) => (
                            <div
                                key={item.label}
                                className="rounded-xl border p-4"
                            >
                                <div className="text-2xl font-semibold">
                                    {item.value}
                                </div>
                                <div className="text-sm text-muted-foreground">
                                    {item.label}
                                </div>
                            </div>
                        ))}
                    </div>
                )}

                {pendingReviews > 0 && (
                    <p className="text-sm text-muted-foreground">
                        {pendingReviews} revisión(es) de esta etapa aún no están
                        finalizadas: aparecerán aquí cuando se cierren.
                    </p>
                )}

                <div className="flex flex-col gap-3 rounded-xl border bg-muted/30 p-3 sm:flex-row sm:items-center sm:justify-between">
                    <div className="flex flex-wrap gap-2">
                        <Button
                            size="sm"
                            variant="outline"
                            disabled={progress !== null}
                            onClick={() =>
                                setSelected(
                                    new Set(notSent.map((row) => row.id)),
                                )
                            }
                        >
                            Seleccionar por enviar ({notSent.length})
                        </Button>
                        <Button
                            size="sm"
                            variant="outline"
                            disabled={progress !== null}
                            onClick={() =>
                                setSelected(
                                    new Set(sendable.map((row) => row.id)),
                                )
                            }
                        >
                            Seleccionar todos ({sendable.length})
                        </Button>
                        <Button
                            size="sm"
                            variant="ghost"
                            disabled={progress !== null || selected.size === 0}
                            onClick={() => setSelected(new Set())}
                        >
                            Quitar selección
                        </Button>
                    </div>
                    <Button
                        disabled={!canSend || selected.size === 0}
                        onClick={send}
                    >
                        <Send />
                        {progress
                            ? `Enviando ${progress.done}/${progress.total}...`
                            : `Enviar ${selected.size} informe(s)`}
                    </Button>
                </div>

                {progress && (
                    <div className="grid gap-1">
                        <div className="h-2 overflow-hidden rounded-full bg-muted">
                            <div
                                className="h-full bg-primary transition-all"
                                style={{
                                    width: `${(progress.done / progress.total) * 100}%`,
                                }}
                            />
                        </div>
                        <p className="text-xs text-muted-foreground">
                            No cierres esta página hasta que termine el envío.
                        </p>
                    </div>
                )}

                <DataTable
                    rows={rows}
                    empty={
                        stage
                            ? 'No hay revisiones finalizadas en esta etapa con estos filtros.'
                            : 'El semestre no tiene etapas de revisión.'
                    }
                    columns={[
                        {
                            header: 'Enviar',
                            className: 'w-12',
                            cell: (row) => (
                                <input
                                    type="checkbox"
                                    aria-label={`Seleccionar ${row.teacher ?? row.course}`}
                                    className="size-4 accent-primary"
                                    checked={selected.has(row.id)}
                                    disabled={
                                        !row.email_valid || progress !== null
                                    }
                                    onChange={() => toggle(row.id)}
                                />
                            ),
                        },
                        {
                            header: 'Docente',
                            cell: (row) => (
                                <div className="grid gap-0.5">
                                    <span className="font-medium">
                                        {row.teacher ?? 'Sin docente'}
                                    </span>
                                    <span
                                        className={
                                            row.email_valid
                                                ? 'text-xs text-muted-foreground'
                                                : 'text-xs text-destructive'
                                        }
                                    >
                                        {row.email_valid
                                            ? row.email
                                            : row.email
                                              ? `Correo inválido: ${row.email}`
                                              : 'Sin correo registrado'}
                                    </span>
                                </div>
                            ),
                        },
                        {
                            header: 'Aula',
                            cell: (row) => (
                                <div className="grid gap-0.5">
                                    <span>{row.course}</span>
                                    <span className="text-xs text-muted-foreground">
                                        {row.campus}
                                    </span>
                                </div>
                            ),
                        },
                        ...(isAdmin
                            ? [
                                  {
                                      header: 'Par observador',
                                      cell: (row: Row) => row.reviewer ?? '—',
                                  },
                              ]
                            : []),
                        {
                            header: 'Cumplimiento',
                            cell: (row) => (
                                <ComplianceValue
                                    value={row.compliance_percentage}
                                />
                            ),
                        },
                        {
                            header: 'Estado del envío',
                            cell: (row) => <SendStatus row={row} />,
                        },
                        {
                            header: 'Informe',
                            className: 'text-right',
                            cell: (row) => (
                                <PdfViewerDialog
                                    title={`Informe para el docente · ${row.course} · Etapa ${stage?.number}`}
                                    previewUrl={
                                        ReviewReportController(row.id, {
                                            query: { inline: 1 },
                                        }).url
                                    }
                                    downloadUrl={
                                        ReviewReportController(row.id).url
                                    }
                                    trigger={
                                        <Button size="sm" variant="outline">
                                            <FileText /> Ver
                                        </Button>
                                    }
                                />
                            ),
                        },
                    ]}
                />
            </div>
        </>
    );
}

ReportEmailsIndex.layout = {
    breadcrumbs: [
        { title: 'Envío de informes', href: ReportMailingController.index() },
    ],
};
