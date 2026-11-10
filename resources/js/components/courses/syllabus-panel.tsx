import { Form } from '@inertiajs/react';
import { Download, FileText, Upload } from 'lucide-react';
import SyllabusController from '@/actions/App/Http/Controllers/Admin/SyllabusController';
import SyllabusDownloadController from '@/actions/App/Http/Controllers/SyllabusDownloadController';
import FormField from '@/components/admin/form-field';
import Textarea from '@/components/admin/textarea';
import { Badge } from '@/components/ui/badge';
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
import type { SyllabusVersion } from '@/types';

export default function SyllabusPanel({
    courseId,
    syllabi,
    uploadRules,
}: {
    courseId: number;
    syllabi: SyllabusVersion[];
    uploadRules: { extensions: string[]; max_kilobytes: number };
}) {
    const current = syllabi.find((syllabus) => syllabus.is_current);
    const accept = uploadRules.extensions.map((ext) => `.${ext}`).join(',');
    const maxMb = Math.round(uploadRules.max_kilobytes / 1024);

    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    <FileText className="size-4" /> Sílabo
                </CardTitle>
                <CardDescription>
                    {current
                        ? `Versión vigente: ${current.version}. Al subir un archivo nuevo se crea otra versión y la anterior queda en el historial.`
                        : 'Esta aula todavía no tiene sílabo. Súbelo para registrar sus unidades y contenidos semanales.'}
                </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-6">
                <Form
                    {...SyllabusController.store.form(courseId)}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    className="grid gap-4 rounded-lg border border-dashed p-4"
                >
                    {({ errors, processing, progress }) => (
                        <>
                            <div className="grid gap-4 md:grid-cols-[1fr_1fr_auto] md:items-end">
                                <FormField
                                    id="file"
                                    label={
                                        current
                                            ? 'Nueva versión del sílabo'
                                            : 'Archivo del sílabo'
                                    }
                                    error={errors.file}
                                    hint={`Formatos: ${uploadRules.extensions.join(', ')} · Máximo ${maxMb} MB`}
                                    required
                                >
                                    <Input
                                        id="file"
                                        name="file"
                                        type="file"
                                        accept={accept}
                                        required
                                    />
                                </FormField>
                                <FormField
                                    id="notes"
                                    label={
                                        current
                                            ? 'Motivo del cambio'
                                            : 'Observaciones'
                                    }
                                    error={errors.notes}
                                >
                                    <Textarea
                                        id="notes"
                                        name="notes"
                                        rows={1}
                                        className="min-h-9"
                                        placeholder={
                                            current
                                                ? 'Ej.: se actualizó la unidad 2'
                                                : 'Opcional'
                                        }
                                    />
                                </FormField>
                                <Button
                                    type="submit"
                                    disabled={processing}
                                    className="md:mb-6"
                                >
                                    <Upload />{' '}
                                    {processing ? 'Subiendo...' : 'Subir'}
                                </Button>
                            </div>
                            {progress && (
                                <progress
                                    value={progress.percentage}
                                    max={100}
                                    className="h-1.5 w-full"
                                />
                            )}
                        </>
                    )}
                </Form>

                {syllabi.length > 0 && (
                    <div className="overflow-x-auto rounded-lg border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-xs text-muted-foreground uppercase">
                                <tr>
                                    <th className="px-3 py-2 font-medium">
                                        Versión
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        Archivo
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        Motivo
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        Responsable
                                    </th>
                                    <th className="px-3 py-2 font-medium">
                                        Fecha
                                    </th>
                                    <th className="px-3 py-2" />
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {syllabi.map((syllabus) => (
                                    <tr key={syllabus.id}>
                                        <td className="px-3 py-2 whitespace-nowrap">
                                            v{syllabus.version}{' '}
                                            {syllabus.is_current && (
                                                <Badge className="ml-1">
                                                    Vigente
                                                </Badge>
                                            )}
                                        </td>
                                        <td className="px-3 py-2">
                                            {syllabus.original_name}
                                        </td>
                                        <td className="px-3 py-2 text-muted-foreground">
                                            {syllabus.notes ?? '—'}
                                        </td>
                                        <td className="px-3 py-2">
                                            {syllabus.uploaded_by ?? '—'}
                                        </td>
                                        <td className="px-3 py-2 whitespace-nowrap">
                                            {formatDateTime(
                                                syllabus.created_at,
                                            )}
                                        </td>
                                        <td className="px-3 py-2 text-right">
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                asChild
                                                aria-label="Descargar"
                                            >
                                                <a
                                                    href={SyllabusDownloadController.url(
                                                        {
                                                            course: courseId,
                                                            syllabus:
                                                                syllabus.id,
                                                        },
                                                    )}
                                                >
                                                    <Download className="size-4" />
                                                </a>
                                            </Button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </CardContent>
        </Card>
    );
}
