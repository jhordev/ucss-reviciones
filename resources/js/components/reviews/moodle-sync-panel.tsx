import { router } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    LogOut,
    RefreshCw,
    Server,
} from 'lucide-react';
import { useState } from 'react';
import MoodleAccountController from '@/actions/App/Http/Controllers/Reviews/MoodleAccountController';
import MoodleSyncController from '@/actions/App/Http/Controllers/Reviews/MoodleSyncController';
import MoodleAccountDialog from '@/components/reviews/moodle-account-dialog';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { formatDateTime } from '@/lib/format';
import type { MoodleReviewInfo } from '@/types';

/**
 * Reads the classroom in Moodle and stores a preliminary result per criterion.
 * Shows the last runs, including how many attempts a failure used.
 */
export default function MoodleSyncPanel({
    reviewId,
    moodle,
    editable,
}: {
    reviewId: number;
    moodle: MoodleReviewInfo;
    editable: boolean;
}) {
    const [syncing, setSyncing] = useState(false);
    const lastRun = moodle.runs[0];
    const blocker = !moodle.configured
        ? null
        : moodle.course_id === null
          ? 'El aula no tiene el ID de curso de Moodle. Complétalo en Aulas digitales → Editar.'
          : moodle.checks === 0
            ? 'Ningún criterio de esta etapa tiene verificación en Moodle.'
            : null;

    const sync = () =>
        router.visit(MoodleSyncController(reviewId), {
            preserveScroll: true,
            onStart: () => setSyncing(true),
            onFinish: () => setSyncing(false),
        });

    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    <Server className="size-4" /> Análisis en Moodle
                </CardTitle>
                <CardDescription>
                    Lee el aula
                    {moodle.course_id !== null &&
                        ` (curso ${moodle.course_id})`}{' '}
                    y propone un resultado preliminar para cada criterio. Tú
                    confirmas o corriges la calificación.
                </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-3 text-sm">
                {moodle.account ? (
                    <div className="flex items-center justify-between gap-2 rounded-md border p-2.5 text-xs">
                        <span>
                            Conectado como{' '}
                            <strong>{moodle.account.fullname}</strong>
                            <span className="block text-muted-foreground">
                                Usuario {moodle.account.username}
                            </span>
                        </span>
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={() =>
                                router.visit(
                                    MoodleAccountController.destroy(),
                                    {
                                        preserveScroll: true,
                                    },
                                )
                            }
                        >
                            <LogOut /> Desconectar
                        </Button>
                    </div>
                ) : (
                    editable && (
                        <div className="grid gap-2">
                            <p className="text-xs text-muted-foreground">
                                {moodle.configured
                                    ? 'Se usará el acceso institucional. También puedes conectar tu propia cuenta de Moodle.'
                                    : 'Para leer el aula, conecta tu cuenta de Moodle (la misma con la que entras al Aula Digital).'}
                            </p>
                            <MoodleAccountDialog />
                        </div>
                    )
                )}

                {!moodle.configured ? null : blocker ? (
                    <p className="rounded-md bg-muted p-3 text-xs text-muted-foreground">
                        {blocker}
                    </p>
                ) : (
                    editable && (
                        <Button onClick={sync} disabled={syncing}>
                            <RefreshCw
                                className={syncing ? 'animate-spin' : undefined}
                            />
                            {syncing
                                ? 'Leyendo el aula...'
                                : lastRun
                                  ? 'Volver a analizar'
                                  : 'Analizar aula en Moodle'}
                        </Button>
                    )
                )}

                {lastRun && (
                    <ul className="grid gap-2">
                        {moodle.runs.map((run) => (
                            <li
                                key={run.id}
                                className="grid gap-1 rounded-md border p-2.5 text-xs"
                            >
                                <span className="flex items-center gap-1.5 font-medium">
                                    {run.status === 'failed' ? (
                                        <AlertTriangle className="size-3.5 text-red-600" />
                                    ) : (
                                        <CheckCircle2 className="size-3.5 text-emerald-600" />
                                    )}
                                    {run.status_label} ·{' '}
                                    {formatDateTime(run.started_at)}
                                </span>
                                {run.status === 'failed' ? (
                                    <span className="text-red-700 dark:text-red-400">
                                        {run.attempts > 1 &&
                                            `${run.attempts} intentos. `}
                                        {run.error}
                                    </span>
                                ) : (
                                    run.summary && (
                                        <span className="text-muted-foreground">
                                            {run.summary.course_name && (
                                                <span className="block font-medium text-foreground">
                                                    {run.summary.course_name}
                                                </span>
                                            )}
                                            {(run.summary.teachers?.length ??
                                                0) > 0 &&
                                                `Docente: ${(run.summary.teachers ?? []).join(', ')} · `}
                                            {run.summary.students != null &&
                                                `${run.summary.students} estudiantes matriculados · `}
                                            {run.summary.modules} recursos y
                                            actividades en{' '}
                                            {run.summary.sections} secciones ·{' '}
                                            {run.summary.proposed} criterio(s)
                                            con resultado
                                            {run.summary.weeks_reached.length >
                                                0 &&
                                                ` · semanas evaluadas: ${run.summary.weeks_reached.join(', ')}`}
                                            {run.summary.weeks_pending.length >
                                                0 &&
                                                ` · aún no alcanzadas: ${run.summary.weeks_pending.join(', ')}`}
                                        </span>
                                    )
                                )}
                                {run.triggered_by && (
                                    <span className="text-muted-foreground">
                                        Por {run.triggered_by}
                                    </span>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}
