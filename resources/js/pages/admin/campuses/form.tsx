import { Form, Head, Link } from '@inertiajs/react';
import CampusController from '@/actions/App/Http/Controllers/Admin/CampusController';
import ProgramController from '@/actions/App/Http/Controllers/Admin/ProgramController';
import FormActions from '@/components/admin/form-actions';
import FormField from '@/components/admin/form-field';
import PageHeader from '@/components/admin/page-header';
import ToggleField from '@/components/admin/toggle-field';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import type { Campus, Program } from '@/types';

type ReviewerOption = {
    id: number;
    name: string;
    email: string;
    is_active: boolean;
};

export default function CampusForm({
    campus,
    programs,
    reviewers,
}: {
    campus: Campus | null;
    programs: Program[];
    reviewers: ReviewerOption[];
}) {
    const title = campus ? 'Editar sede' : 'Nueva sede';
    const selected = new Set(campus?.program_ids ?? []);
    const selectedReviewers = new Set(campus?.reviewer_ids ?? []);

    return (
        <>
            <Head title={title} />
            <div className="flex max-w-2xl flex-col gap-6 p-4">
                <PageHeader title={title} />
                <Form
                    {...(campus
                        ? CampusController.update.form(campus.id)
                        : CampusController.store.form())}
                    className="grid gap-5"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-5 sm:grid-cols-[10rem_1fr]">
                                <FormField
                                    id="code"
                                    label="Código"
                                    error={errors.code}
                                    required
                                >
                                    <Input
                                        id="code"
                                        name="code"
                                        defaultValue={campus?.code}
                                        required
                                        maxLength={20}
                                    />
                                </FormField>
                                <FormField
                                    id="name"
                                    label="Nombre"
                                    error={errors.name}
                                    required
                                >
                                    <Input
                                        id="name"
                                        name="name"
                                        defaultValue={campus?.name}
                                        required
                                        placeholder="Nueva Cajamarca"
                                    />
                                </FormField>
                            </div>

                            <fieldset className="grid gap-2">
                                <legend className="mb-2 text-sm font-medium">
                                    Programas de estudio que se dictan en la
                                    sede
                                    <span className="text-destructive">*</span>
                                </legend>
                                {programs.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        Primero registra los programas en{' '}
                                        <Link
                                            href={ProgramController.create()}
                                            className="underline"
                                        >
                                            Programas de estudio
                                        </Link>
                                        .
                                    </p>
                                ) : (
                                    <div className="grid gap-2 sm:grid-cols-2">
                                        {programs.map((program) => (
                                            <label
                                                key={program.id}
                                                className="flex items-center gap-3 rounded-lg border p-3 text-sm"
                                            >
                                                <input
                                                    type="checkbox"
                                                    name="program_ids[]"
                                                    value={program.id}
                                                    defaultChecked={selected.has(
                                                        program.id,
                                                    )}
                                                    className="size-4 accent-primary"
                                                />
                                                <span>
                                                    {program.name}
                                                    {!program.is_active && (
                                                        <span className="ml-1 text-xs text-muted-foreground">
                                                            (inactivo)
                                                        </span>
                                                    )}
                                                </span>
                                            </label>
                                        ))}
                                    </div>
                                )}
                                <InputError message={errors.program_ids} />
                            </fieldset>

                            <fieldset className="grid gap-2">
                                <legend className="mb-1 text-sm font-medium">
                                    Revisores de la sede
                                </legend>
                                <p className="mb-1 text-sm text-muted-foreground">
                                    Los revisores marcados pueden revisar todas
                                    las aulas de esta sede. Comparten una sola
                                    revisión por aula y etapa.
                                </p>
                                {reviewers.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        No hay usuarios con el rol revisor.
                                        Regístralos en Usuarios.
                                    </p>
                                ) : (
                                    <div className="grid gap-2 sm:grid-cols-2">
                                        {reviewers.map((reviewer) => (
                                            <label
                                                key={reviewer.id}
                                                className="flex items-center gap-3 rounded-lg border p-3 text-sm"
                                            >
                                                <input
                                                    type="checkbox"
                                                    name="reviewer_ids[]"
                                                    value={reviewer.id}
                                                    defaultChecked={selectedReviewers.has(
                                                        reviewer.id,
                                                    )}
                                                    className="size-4 accent-primary"
                                                />
                                                <span className="grid">
                                                    <span>
                                                        {reviewer.name}
                                                        {!reviewer.is_active && (
                                                            <span className="ml-1 text-xs text-muted-foreground">
                                                                (inactivo)
                                                            </span>
                                                        )}
                                                    </span>
                                                    <span className="text-xs text-muted-foreground">
                                                        {reviewer.email}
                                                    </span>
                                                </span>
                                            </label>
                                        ))}
                                    </div>
                                )}
                                <InputError message={errors.reviewer_ids} />
                            </fieldset>

                            <ToggleField
                                name="is_active"
                                label="Sede activa"
                                defaultChecked={campus?.is_active ?? true}
                            />
                            <FormActions
                                cancelHref={CampusController.index()}
                                processing={processing}
                            />
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

CampusForm.layout = {
    breadcrumbs: [
        { title: 'Sedes', href: CampusController.index() },
        { title: 'Formulario', href: CampusController.create() },
    ],
};
