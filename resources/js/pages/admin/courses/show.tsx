import { Head, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import {
    BookOpen,
    CalendarDays,
    ExternalLink,
    Pencil,
    Plus,
} from 'lucide-react';
import CourseController from '@/actions/App/Http/Controllers/Admin/CourseController';
import LearningUnitController from '@/actions/App/Http/Controllers/Admin/LearningUnitController';
import WeeklyContentController from '@/actions/App/Http/Controllers/Admin/WeeklyContentController';
import DeleteButton from '@/components/admin/delete-button';
import PageHeader from '@/components/admin/page-header';
import LearningUnitDialog from '@/components/courses/learning-unit-dialog';
import ReadPlanningButton from '@/components/courses/read-planning-button';
import SyllabusPanel from '@/components/courses/syllabus-panel';
import WeeklyContentDialog from '@/components/courses/weekly-content-dialog';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import type { CourseDetail, CurrentSyllabus, SyllabusVersion } from '@/types';

type Props = {
    course: CourseDetail;
    syllabi: SyllabusVersion[];
    currentSyllabus: CurrentSyllabus | null;
    uploadRules: { extensions: string[]; max_kilobytes: number };
};

function Detail({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="grid gap-0.5">
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="text-sm font-medium">{children}</dd>
        </div>
    );
}

export default function CourseShow({
    course,
    syllabi,
    currentSyllabus,
    uploadRules,
}: Props) {
    const totalWeeks = course.academic_period.total_weeks;
    const units = currentSyllabus?.learning_units ?? [];
    const contents = currentSyllabus?.weekly_contents ?? [];
    const nextNumber =
        units.reduce((max, unit) => Math.max(max, unit.number), 0) + 1;
    const plannedWeeks = new Set(
        contents.map((content) => content.week_number),
    );
    const firstMissingWeek = Array.from(
        { length: totalWeeks },
        (_, index) => index + 1,
    ).find((week) => !plannedWeeks.has(week));

    return (
        <>
            <Head title={`${course.subject.name} (${course.section})`} />
            <div className="flex flex-col gap-6 p-4">
                <PageHeader
                    title={`${course.subject.name} · Sección ${course.section}`}
                    description={`${course.academic_period.code} · ${course.campus.name} · ${course.program.name}`}
                    actions={
                        <>
                            {course.moodle_url && (
                                <Button variant="outline" asChild>
                                    <a
                                        href={course.moodle_url}
                                        target="_blank"
                                        rel="noreferrer"
                                    >
                                        <ExternalLink /> Abrir en Moodle
                                    </a>
                                </Button>
                            )}
                            <Button variant="outline" asChild>
                                <Link href={CourseController.edit(course.id)}>
                                    <Pencil /> Editar aula
                                </Link>
                            </Button>
                        </>
                    }
                />

                <Card>
                    <CardContent>
                        <dl className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <Detail label="Asignatura">
                                {course.subject.code} · Ciclo{' '}
                                {course.subject.cycle}
                            </Detail>
                            <Detail label="Docente">
                                {course.teacher?.full_name ?? 'Sin asignar'}
                            </Detail>
                            <Detail label="Revisores de la sede">
                                {course.campus.reviewers &&
                                course.campus.reviewers.length > 0
                                    ? course.campus.reviewers
                                          .map((reviewer) => reviewer.name)
                                          .join(', ')
                                    : 'Sin revisores'}
                            </Detail>
                            <Detail label="Estudiantes matriculados">
                                {course.enrolled_students}
                            </Detail>
                        </dl>
                    </CardContent>
                </Card>

                <SyllabusPanel
                    courseId={course.id}
                    syllabi={syllabi}
                    uploadRules={uploadRules}
                />

                {currentSyllabus && (
                    <>
                        <Card>
                            <CardHeader className="flex flex-row items-start justify-between gap-4">
                                <div className="grid gap-1.5">
                                    <CardTitle className="flex items-center gap-2">
                                        <BookOpen className="size-4" /> Unidades
                                        didácticas
                                    </CardTitle>
                                    <CardDescription>
                                        Unidades y resultados de aprendizaje de
                                        la versión {currentSyllabus.version} del
                                        sílabo.
                                    </CardDescription>
                                </div>
                                <div className="flex flex-wrap justify-end gap-2">
                                    <ReadPlanningButton
                                        syllabusId={currentSyllabus.id}
                                        replaces={units.length > 0}
                                    />
                                    <LearningUnitDialog
                                        syllabusId={currentSyllabus.id}
                                        totalWeeks={totalWeeks}
                                        nextNumber={nextNumber}
                                        trigger={
                                            <Button size="sm">
                                                <Plus /> Nueva unidad
                                            </Button>
                                        }
                                    />
                                </div>
                            </CardHeader>
                            <CardContent>
                                {units.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        Aún no hay unidades registradas.
                                    </p>
                                ) : (
                                    <ul className="divide-y rounded-lg border">
                                        {units.map((unit) => (
                                            <li
                                                key={unit.id}
                                                className="flex items-start justify-between gap-4 p-3"
                                            >
                                                <div className="grid gap-1">
                                                    <p className="font-medium">
                                                        Unidad {unit.number}:{' '}
                                                        {unit.name}
                                                    </p>
                                                    <p className="text-xs text-muted-foreground">
                                                        Semanas{' '}
                                                        {unit.start_week} a{' '}
                                                        {unit.end_week}
                                                    </p>
                                                    {unit.learning_outcome && (
                                                        <p className="text-sm">
                                                            {
                                                                unit.learning_outcome
                                                            }
                                                        </p>
                                                    )}
                                                </div>
                                                <div className="flex shrink-0 gap-1">
                                                    <LearningUnitDialog
                                                        syllabusId={
                                                            currentSyllabus.id
                                                        }
                                                        unit={unit}
                                                        totalWeeks={totalWeeks}
                                                        nextNumber={nextNumber}
                                                        trigger={
                                                            <Button
                                                                variant="ghost"
                                                                size="icon"
                                                                aria-label="Editar unidad"
                                                            >
                                                                <Pencil className="size-4" />
                                                            </Button>
                                                        }
                                                    />
                                                    <DeleteButton
                                                        action={LearningUnitController.destroy(
                                                            unit.id,
                                                        )}
                                                        title={`¿Eliminar la unidad ${unit.number}?`}
                                                        description="Los contenidos semanales asociados quedarán sin unidad."
                                                    />
                                                </div>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader className="flex flex-row items-start justify-between gap-4">
                                <div className="grid gap-1.5">
                                    <CardTitle className="flex items-center gap-2">
                                        <CalendarDays className="size-4" />{' '}
                                        Contenidos semanales
                                    </CardTitle>
                                    <CardDescription>
                                        {plannedWeeks.size} de {totalWeeks}{' '}
                                        semanas planificadas.
                                    </CardDescription>
                                </div>
                                <WeeklyContentDialog
                                    syllabusId={currentSyllabus.id}
                                    units={units}
                                    totalWeeks={totalWeeks}
                                    defaultWeek={firstMissingWeek}
                                    trigger={
                                        <Button
                                            size="sm"
                                            disabled={
                                                firstMissingWeek === undefined
                                            }
                                        >
                                            <Plus /> Nueva semana
                                        </Button>
                                    }
                                />
                            </CardHeader>
                            <CardContent>
                                {contents.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        Aún no hay contenidos semanales
                                        registrados.
                                    </p>
                                ) : (
                                    <div className="overflow-x-auto rounded-lg border">
                                        <table className="w-full text-sm">
                                            <thead className="bg-muted/50 text-left text-xs text-muted-foreground uppercase">
                                                <tr>
                                                    <th className="px-3 py-2 font-medium">
                                                        Semana
                                                    </th>
                                                    <th className="px-3 py-2 font-medium">
                                                        Tema
                                                    </th>
                                                    <th className="px-3 py-2 font-medium">
                                                        Unidad
                                                    </th>
                                                    <th className="px-3 py-2 font-medium">
                                                        Actividades
                                                    </th>
                                                    <th className="px-3 py-2 font-medium">
                                                        Recursos esperados
                                                    </th>
                                                    <th className="px-3 py-2" />
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y">
                                                {contents.map((content) => (
                                                    <tr
                                                        key={content.id}
                                                        className="align-top"
                                                    >
                                                        <td className="px-3 py-2 font-medium">
                                                            {
                                                                content.week_number
                                                            }
                                                        </td>
                                                        <td className="px-3 py-2">
                                                            {content.topic}
                                                        </td>
                                                        <td className="px-3 py-2 whitespace-nowrap">
                                                            {content.learning_unit
                                                                ? `U${content.learning_unit.number}`
                                                                : '—'}
                                                        </td>
                                                        <td className="px-3 py-2 whitespace-pre-line text-muted-foreground">
                                                            {content.planned_activities ??
                                                                '—'}
                                                        </td>
                                                        <td className="px-3 py-2 whitespace-pre-line text-muted-foreground">
                                                            {content.expected_resources ??
                                                                '—'}
                                                        </td>
                                                        <td className="px-3 py-2">
                                                            <div className="flex justify-end gap-1">
                                                                <WeeklyContentDialog
                                                                    syllabusId={
                                                                        currentSyllabus.id
                                                                    }
                                                                    content={
                                                                        content
                                                                    }
                                                                    units={
                                                                        units
                                                                    }
                                                                    totalWeeks={
                                                                        totalWeeks
                                                                    }
                                                                    trigger={
                                                                        <Button
                                                                            variant="ghost"
                                                                            size="icon"
                                                                            aria-label="Editar semana"
                                                                        >
                                                                            <Pencil className="size-4" />
                                                                        </Button>
                                                                    }
                                                                />
                                                                <DeleteButton
                                                                    action={WeeklyContentController.destroy(
                                                                        content.id,
                                                                    )}
                                                                    title={`¿Eliminar el contenido de la semana ${content.week_number}?`}
                                                                />
                                                            </div>
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    </>
                )}
            </div>
        </>
    );
}

CourseShow.layout = {
    breadcrumbs: [
        { title: 'Aulas digitales', href: CourseController.index() },
        { title: 'Detalle del aula', href: CourseController.index() },
    ],
};
