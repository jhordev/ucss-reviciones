import { Head } from '@inertiajs/react';
import {
    ClipboardList,
    FileDown,
    FileSpreadsheet,
    FileText,
} from 'lucide-react';
import ReportController from '@/actions/App/Http/Controllers/Reviews/ReportController';
import ReviewReportController from '@/actions/App/Http/Controllers/Reviews/ReviewReportController';
import DataTable from '@/components/admin/data-table';
import ListFilters from '@/components/admin/list-filters';
import PageHeader from '@/components/admin/page-header';
import PdfViewerDialog from '@/components/reports/pdf-viewer-dialog';
import {
    ComplianceValue,
    ReviewStatusBadge,
} from '@/components/reviews/review-badges';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import type { ReviewStatusValue } from '@/types';

type SelectOption = { value: number; label: string };

type Filters = {
    period: number | null;
    stage: number | null;
    campus: number | null;
    program: number | null;
    reviewer: number | null;
};

export default function ReportsIndex({
    periods,
    period,
    stages,
    campuses,
    programs,
    reviewers,
    filters,
    reviews,
}: {
    periods: SelectOption[];
    period: { id: number; code: string; name: string } | null;
    stages: SelectOption[];
    campuses: SelectOption[];
    programs: SelectOption[];
    reviewers: SelectOption[];
    filters: Filters;
    reviews: {
        id: number;
        stage: number;
        course: string;
        campus: string;
        teacher: string | null;
        reviewer: string | null;
        status: ReviewStatusValue;
        compliance_percentage: number | null;
    }[];
}) {
    const query = Object.fromEntries(
        Object.entries(filters).filter(([, value]) => value !== null),
    );

    return (
        <>
            <Head title="Informes" />
            <div className="flex flex-col gap-6 p-4">
                <PageHeader
                    title="Informes"
                    description={`Informes para los docentes y para el análisis del monitoreo${period ? ` del ${period.code}` : ''}. Los filtros se aplican a todas las descargas.`}
                />
                <ListFilters
                    showSearch={false}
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
                        },
                        ...(campuses.length > 0
                            ? [
                                  {
                                      name: 'campus',
                                      label: 'Sede',
                                      value: filters.campus,
                                      options: campuses,
                                  },
                              ]
                            : []),
                        ...(programs.length > 0
                            ? [
                                  {
                                      name: 'program',
                                      label: 'Programa',
                                      value: filters.program,
                                      options: programs,
                                  },
                              ]
                            : []),
                        ...(reviewers.length > 0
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

                {period && (
                    <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2">
                                    <ClipboardList className="size-4" />
                                    Respuestas en formato del formulario
                                </CardTitle>
                                <CardDescription>
                                    Excel con las mismas columnas del Google
                                    Form de monitoreo: una fila por revisión
                                    finalizada. Elige un par observador para
                                    exportar solo sus revisiones.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <Button asChild>
                                    <a
                                        href={
                                            ReportController.responses({
                                                query,
                                            }).url
                                        }
                                    >
                                        <FileDown /> Descargar Excel
                                    </a>
                                </Button>
                            </CardContent>
                        </Card>
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2">
                                    <FileSpreadsheet className="size-4" />
                                    Análisis en Excel
                                </CardTitle>
                                <CardDescription>
                                    Un libro con cinco hojas para filtrar y
                                    hacer tablas dinámicas: revisiones, cada
                                    calificación por criterio, observaciones y
                                    su seguimiento, cumplimiento por docente y
                                    por criterio.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <Button asChild variant="outline">
                                    <a
                                        href={
                                            ReportController.excel({ query })
                                                .url
                                        }
                                    >
                                        <FileDown /> Descargar Excel
                                    </a>
                                </Button>
                            </CardContent>
                        </Card>
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2">
                                    <FileText className="size-4" />
                                    Informe consolidado en PDF
                                </CardTitle>
                                <CardDescription>
                                    Resumen imprimible del semestre: avance por
                                    etapa, cumplimiento por sede, programa,
                                    docente y criterio, avance de revisores y
                                    detalle por aula.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <PdfViewerDialog
                                    title={`Informe consolidado · ${period.code}`}
                                    previewUrl={
                                        ReportController.pdf({
                                            query: { ...query, inline: 1 },
                                        }).url
                                    }
                                    downloadUrl={
                                        ReportController.pdf({ query }).url
                                    }
                                    trigger={
                                        <Button variant="outline">
                                            <FileText /> Ver informe
                                        </Button>
                                    }
                                />
                            </CardContent>
                        </Card>
                    </div>
                )}

                <section className="grid gap-3">
                    <div className="space-y-1">
                        <h2 className="font-semibold">
                            Informes para docentes
                        </h2>
                        <p className="text-sm text-muted-foreground">
                            Un PDF por revisión con lo que el docente cumple, lo
                            que cumple parcialmente y lo que no, las
                            observaciones que debe subsanar y el seguimiento de
                            las anteriores. Las revisiones en proceso salen
                            marcadas como borrador.
                        </p>
                    </div>
                    <DataTable
                        rows={reviews}
                        empty="No hay revisiones iniciadas con estos filtros."
                        columns={[
                            {
                                header: 'Etapa',
                                cell: (row) => `Etapa ${row.stage}`,
                            },
                            {
                                header: 'Aula',
                                cell: (row) => (
                                    <div className="grid gap-0.5">
                                        <span className="font-medium">
                                            {row.course}
                                        </span>
                                        <span className="text-xs text-muted-foreground">
                                            {row.campus}
                                        </span>
                                    </div>
                                ),
                            },
                            {
                                header: 'Docente',
                                cell: (row) => row.teacher ?? '—',
                            },
                            {
                                header: 'Par observador',
                                cell: (row) => row.reviewer ?? '—',
                            },
                            {
                                header: 'Estado',
                                cell: (row) => (
                                    <ReviewStatusBadge status={row.status} />
                                ),
                            },
                            {
                                header: 'Cumplimiento',
                                cell: (row) => (
                                    <ComplianceValue
                                        value={row.compliance_percentage}
                                    />
                                ),
                            },
                            {
                                header: 'Informe',
                                className: 'text-right',
                                cell: (row) => (
                                    <PdfViewerDialog
                                        title={`Informe para el docente · ${row.course} · Etapa ${row.stage}`}
                                        description={
                                            row.status === 'completed'
                                                ? undefined
                                                : 'La revisión sigue en proceso: el informe se muestra como borrador.'
                                        }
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
                                                <FileText /> Ver informe
                                            </Button>
                                        }
                                    />
                                ),
                            },
                        ]}
                    />
                </section>
            </div>
        </>
    );
}

ReportsIndex.layout = {
    breadcrumbs: [{ title: 'Informes', href: ReportController.index() }],
};
