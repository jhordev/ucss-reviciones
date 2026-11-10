import { Form, Head } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import CourseController from '@/actions/App/Http/Controllers/Admin/CourseController';
import FormActions from '@/components/admin/form-actions';
import FormField from '@/components/admin/form-field';
import NativeSelect from '@/components/admin/native-select';
import PageHeader from '@/components/admin/page-header';
import { Input } from '@/components/ui/input';
import type { Course } from '@/types';

type Props = {
    course: Course | null;
    periods: { id: number; code: string; name: string }[];
    campuses: { id: number; name: string; program_ids: number[] }[];
    programs: { id: number; name: string }[];
    subjects: {
        id: number;
        program_id: number;
        code: string;
        name: string;
        cycle: string;
    }[];
    teachers: { id: number; full_name: string }[];
};

export default function CourseForm({
    course,
    periods,
    campuses,
    programs,
    subjects,
    teachers,
}: Props) {
    const title = course ? 'Editar aula digital' : 'Nueva aula digital';
    const [campusId, setCampusId] = useState<string>(
        course ? String(course.campus_id) : '',
    );
    const [programId, setProgramId] = useState<string>(
        course ? String(course.program_id) : '',
    );

    const availablePrograms = useMemo(() => {
        const campus = campuses.find((item) => String(item.id) === campusId);

        return campus
            ? programs.filter((program) =>
                  campus.program_ids.includes(program.id),
              )
            : [];
    }, [campusId, campuses, programs]);

    const availableSubjects = useMemo(
        () =>
            subjects.filter(
                (subject) => String(subject.program_id) === programId,
            ),
        [programId, subjects],
    );

    return (
        <>
            <Head title={title} />
            <div className="flex max-w-3xl flex-col gap-6 p-4">
                <PageHeader
                    title={title}
                    description="Un aula corresponde a una asignatura dictada en un semestre, sede y sección."
                />
                <Form
                    {...(course
                        ? CourseController.update.form(course.id)
                        : CourseController.store.form())}
                    className="grid gap-5"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-5 sm:grid-cols-3">
                                <FormField
                                    id="academic_period_id"
                                    label="Semestre"
                                    error={errors.academic_period_id}
                                    required
                                >
                                    <NativeSelect
                                        id="academic_period_id"
                                        name="academic_period_id"
                                        defaultValue={
                                            course?.academic_period_id ??
                                            periods[0]?.id ??
                                            ''
                                        }
                                        required
                                    >
                                        {periods.map((period) => (
                                            <option
                                                key={period.id}
                                                value={period.id}
                                            >
                                                {period.code}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </FormField>
                                <FormField
                                    id="campus_id"
                                    label="Sede"
                                    error={errors.campus_id}
                                    required
                                >
                                    <NativeSelect
                                        id="campus_id"
                                        name="campus_id"
                                        value={campusId}
                                        onChange={(event) => {
                                            setCampusId(event.target.value);
                                            setProgramId('');
                                        }}
                                        required
                                    >
                                        <option value="" disabled>
                                            Selecciona la sede
                                        </option>
                                        {campuses.map((campus) => (
                                            <option
                                                key={campus.id}
                                                value={campus.id}
                                            >
                                                {campus.name}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </FormField>
                                <FormField
                                    id="program_id"
                                    label="Programa de estudios"
                                    error={errors.program_id}
                                    required
                                >
                                    <NativeSelect
                                        id="program_id"
                                        name="program_id"
                                        value={programId}
                                        onChange={(event) =>
                                            setProgramId(event.target.value)
                                        }
                                        disabled={campusId === ''}
                                        required
                                    >
                                        <option value="" disabled>
                                            {campusId === ''
                                                ? 'Primero elige la sede'
                                                : 'Selecciona el programa'}
                                        </option>
                                        {availablePrograms.map((program) => (
                                            <option
                                                key={program.id}
                                                value={program.id}
                                            >
                                                {program.name}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </FormField>
                            </div>

                            <div className="grid gap-5 sm:grid-cols-[1fr_10rem]">
                                <FormField
                                    id="subject_id"
                                    label="Asignatura"
                                    error={errors.subject_id}
                                    required
                                >
                                    <NativeSelect
                                        key={programId}
                                        id="subject_id"
                                        name="subject_id"
                                        defaultValue={
                                            course &&
                                            String(course.program_id) ===
                                                programId
                                                ? course.subject_id
                                                : ''
                                        }
                                        disabled={programId === ''}
                                        required
                                    >
                                        <option value="" disabled>
                                            {programId === ''
                                                ? 'Primero elige el programa'
                                                : 'Selecciona la asignatura'}
                                        </option>
                                        {availableSubjects.map((subject) => (
                                            <option
                                                key={subject.id}
                                                value={subject.id}
                                            >
                                                {subject.name} ({subject.code})
                                                · Ciclo {subject.cycle}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </FormField>
                                <FormField
                                    id="section"
                                    label="Sección"
                                    error={errors.section}
                                    required
                                >
                                    <Input
                                        id="section"
                                        name="section"
                                        defaultValue={course?.section}
                                        required
                                        placeholder="386C"
                                    />
                                </FormField>
                            </div>

                            <div className="grid gap-5 sm:grid-cols-2">
                                <FormField
                                    id="teacher_id"
                                    label="Docente"
                                    error={errors.teacher_id}
                                >
                                    <NativeSelect
                                        id="teacher_id"
                                        name="teacher_id"
                                        defaultValue={course?.teacher_id ?? ''}
                                    >
                                        <option value="">Sin asignar</option>
                                        {teachers.map((teacher) => (
                                            <option
                                                key={teacher.id}
                                                value={teacher.id}
                                            >
                                                {teacher.full_name}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </FormField>
                                <p className="self-end pb-2 text-sm text-muted-foreground">
                                    Los revisores se asignan por sede: todos los
                                    revisores de la sede pueden revisar esta
                                    aula.
                                </p>
                            </div>

                            <div className="grid gap-5 sm:grid-cols-[12rem_10rem_1fr]">
                                <FormField
                                    id="enrolled_students"
                                    label="Estudiantes matriculados"
                                    error={errors.enrolled_students}
                                    required
                                >
                                    <Input
                                        id="enrolled_students"
                                        type="number"
                                        min={0}
                                        name="enrolled_students"
                                        defaultValue={
                                            course?.enrolled_students ?? 0
                                        }
                                        required
                                    />
                                </FormField>
                                <FormField
                                    id="moodle_course_id"
                                    label="ID en Moodle"
                                    error={errors.moodle_course_id}
                                >
                                    <Input
                                        id="moodle_course_id"
                                        name="moodle_course_id"
                                        defaultValue={
                                            course?.moodle_course_id ?? ''
                                        }
                                    />
                                </FormField>
                                <FormField
                                    id="moodle_url"
                                    label="Enlace del aula en Moodle"
                                    error={errors.moodle_url}
                                >
                                    <Input
                                        id="moodle_url"
                                        type="url"
                                        name="moodle_url"
                                        defaultValue={course?.moodle_url ?? ''}
                                        placeholder="https://auladigital.ucss.edu.pe/course/view.php?id=..."
                                    />
                                </FormField>
                            </div>

                            <FormActions
                                cancelHref={CourseController.index()}
                                processing={processing}
                            />
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

CourseForm.layout = {
    breadcrumbs: [
        { title: 'Aulas digitales', href: CourseController.index() },
        { title: 'Formulario', href: CourseController.create() },
    ],
};
