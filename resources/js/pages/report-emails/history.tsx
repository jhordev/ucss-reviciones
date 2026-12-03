import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, CheckCircle2, Eye, XCircle } from 'lucide-react';
import ReportMailingController from '@/actions/App/Http/Controllers/Reviews/ReportMailingController';
import DataTable from '@/components/admin/data-table';
import ListFilters from '@/components/admin/list-filters';
import PageHeader from '@/components/admin/page-header';
import Pagination from '@/components/admin/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import type { Paginated } from '@/types';

type SelectOption = { value: number | string; label: string };

type EmailRow = {
    id: number;
    review_id: number | null;
    sent_at: string;
    teacher: string;
    recipient: string;
    course: string;
    stage: string | null;
    sender_email: string;
    sent_by: string | null;
    subject: string;
    body: string;
    attachment: string;
    status: 'sent' | 'failed';
    error: string | null;
};

function formatDate(value: string): string {
    return new Date(value).toLocaleString('es-PE', {
        dateStyle: 'short',
        timeStyle: 'short',
    });
}

function StatusBadge({ status }: { status: EmailRow['status'] }) {
    return status === 'sent' ? (
        <Badge className="bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
            <CheckCircle2 /> Enviado
        </Badge>
    ) : (
        <Badge variant="destructive">
            <XCircle /> Fallido
        </Badge>
    );
}

function EmailDetail({ email }: { email: EmailRow }) {
    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button size="sm" variant="outline">
                    <Eye /> Ver
                </Button>
            </DialogTrigger>
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>{email.subject}</DialogTitle>
                    <DialogDescription>
                        {formatDate(email.sent_at)} · {email.course}
                        {email.stage ? ` · ${email.stage}` : ''}
                    </DialogDescription>
                </DialogHeader>
                <dl className="grid grid-cols-[8rem_1fr] gap-x-3 gap-y-1.5 text-sm">
                    <dt className="text-muted-foreground">Estado</dt>
                    <dd>
                        <StatusBadge status={email.status} />
                    </dd>
                    <dt className="text-muted-foreground">Para</dt>
                    <dd>
                        {email.teacher} &lt;{email.recipient || 'sin correo'}
                        &gt;
                    </dd>
                    <dt className="text-muted-foreground">Desde</dt>
                    <dd>{email.sender_email}</dd>
                    <dt className="text-muted-foreground">Enviado por</dt>
                    <dd>{email.sent_by ?? '—'}</dd>
                    <dt className="text-muted-foreground">Adjunto</dt>
                    <dd>{email.attachment || '—'}</dd>
                    {email.error && (
                        <>
                            <dt className="text-muted-foreground">Error</dt>
                            <dd className="text-destructive">{email.error}</dd>
                        </>
                    )}
                </dl>
                <div className="rounded-lg border bg-muted/30 p-4 text-sm whitespace-pre-line">
                    {email.body}
                </div>
            </DialogContent>
        </Dialog>
    );
}

export default function ReportEmailsHistory({
    emails,
    periods,
    stages,
    statuses,
    senders,
    filters,
    totals,
    isAdmin,
}: {
    emails: Paginated<EmailRow>;
    periods: SelectOption[];
    stages: SelectOption[];
    statuses: SelectOption[];
    senders: SelectOption[];
    filters: {
        search: string;
        status: string | null;
        period: number | null;
        stage: number | null;
        sender: number | null;
    };
    totals: { sent: number; failed: number };
    isAdmin: boolean;
}) {
    return (
        <>
            <Head title="Historial de envíos" />
            <div className="flex flex-col gap-6 p-4">
                <PageHeader
                    title="Historial de envíos"
                    description={`${isAdmin ? 'Registro de cada informe enviado a los docentes por todos los revisores' : 'Registro de los informes que enviaste a los docentes'}: ${totals.sent} enviado(s) y ${totals.failed} fallido(s).`}
                    actions={
                        <Button variant="outline" asChild>
                            <Link href={ReportMailingController.index()}>
                                <ArrowLeft /> Envío de informes
                            </Link>
                        </Button>
                    }
                />

                <ListFilters
                    search={filters.search}
                    placeholder="Buscar docente, correo o asignatura..."
                    selects={[
                        {
                            name: 'period',
                            label: 'Semestre',
                            value: filters.period,
                            options: periods,
                        },
                        ...(stages.length > 0
                            ? [
                                  {
                                      name: 'stage',
                                      label: 'Etapa',
                                      value: filters.stage,
                                      options: stages,
                                  },
                              ]
                            : []),
                        ...(isAdmin
                            ? [
                                  {
                                      name: 'sender',
                                      label: 'Enviado por',
                                      value: filters.sender,
                                      options: senders,
                                  },
                              ]
                            : []),
                        {
                            name: 'status',
                            label: 'Estado',
                            value: filters.status,
                            options: statuses,
                        },
                    ]}
                />

                <DataTable
                    rows={emails.data}
                    empty="Todavía no se ha enviado ningún informe."
                    columns={[
                        {
                            header: 'Fecha',
                            cell: (row) => (
                                <span className="whitespace-nowrap">
                                    {formatDate(row.sent_at)}
                                </span>
                            ),
                        },
                        {
                            header: 'Docente',
                            cell: (row) => (
                                <div className="grid gap-0.5">
                                    <span className="font-medium">
                                        {row.teacher}
                                    </span>
                                    <span className="text-xs text-muted-foreground">
                                        {row.recipient || 'Sin correo'}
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
                                        {row.stage}
                                    </span>
                                </div>
                            ),
                        },
                        {
                            header: 'Enviado por',
                            cell: (row) => row.sent_by ?? '—',
                        },
                        {
                            header: 'Estado',
                            cell: (row) => (
                                <div className="grid max-w-72 gap-0.5">
                                    <StatusBadge status={row.status} />
                                    {row.error && (
                                        <span className="text-xs text-destructive">
                                            {row.error}
                                        </span>
                                    )}
                                </div>
                            ),
                        },
                        {
                            header: 'Detalle',
                            className: 'text-right',
                            cell: (row) => <EmailDetail email={row} />,
                        },
                    ]}
                />
                <Pagination paginator={emails} />
            </div>
        </>
    );
}

ReportEmailsHistory.layout = {
    breadcrumbs: [
        { title: 'Envío de informes', href: ReportMailingController.index() },
        { title: 'Historial', href: ReportMailingController.history() },
    ],
};
