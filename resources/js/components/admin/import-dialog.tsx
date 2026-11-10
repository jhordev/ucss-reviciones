import { Form } from '@inertiajs/react';
import { FileDown, FileUp } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import FormField from '@/components/admin/form-field';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import type { RouteFormDefinition } from '@/wayfinder';

/**
 * Upload a spreadsheet made from an import template. Every row is checked
 * first: if one has errors nothing is imported and each problem is listed by row.
 */
export default function ImportDialog({
    title,
    description,
    templateUrl,
    form,
}: {
    title: string;
    description: ReactNode;
    templateUrl: string;
    form: RouteFormDefinition<'post'>;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="outline">
                    <FileUp /> Importar Excel
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-xl">
                <DialogTitle>{title}</DialogTitle>
                <DialogDescription>
                    {description} Si alguna fila tiene errores, no se importa
                    nada.
                </DialogDescription>
                <Button
                    variant="link"
                    className="justify-self-start px-0"
                    asChild
                >
                    <a href={templateUrl}>
                        <FileDown /> Descargar plantilla
                    </a>
                </Button>
                <Form
                    {...form}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    onSuccess={() => setOpen(false)}
                    className="grid gap-4"
                >
                    {({ errors, processing }) => {
                        const rowErrors = Object.entries(errors)
                            .filter(([key]) => key.startsWith('fila_'))
                            .map(([, message]) => message);

                        return (
                            <>
                                <FormField
                                    id="file"
                                    label="Archivo Excel (.xlsx, .xls o .csv)"
                                    error={errors.file}
                                    required
                                >
                                    <Input
                                        id="file"
                                        name="file"
                                        type="file"
                                        accept=".xlsx,.xls,.csv"
                                        required
                                    />
                                </FormField>
                                {rowErrors.length > 0 && (
                                    <ul className="grid max-h-60 gap-1 overflow-y-auto rounded-lg border border-destructive/40 bg-destructive/5 p-3 text-sm text-destructive">
                                        {rowErrors.map((message) => (
                                            <li key={message}>{message}</li>
                                        ))}
                                    </ul>
                                )}
                                <DialogFooter className="gap-2">
                                    <DialogClose asChild>
                                        <Button
                                            type="button"
                                            variant="secondary"
                                        >
                                            Cancelar
                                        </Button>
                                    </DialogClose>
                                    <Button type="submit" disabled={processing}>
                                        {processing
                                            ? 'Importando...'
                                            : 'Importar'}
                                    </Button>
                                </DialogFooter>
                            </>
                        );
                    }}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
