import { router } from '@inertiajs/react';
import { FileSearch } from 'lucide-react';
import { useState } from 'react';
import SyllabusController from '@/actions/App/Http/Controllers/Admin/SyllabusController';
import { Button } from '@/components/ui/button';

/**
 * Reads the units and weeks from the PDF of the syllabus (official FA-FOR-01 format).
 */
export default function ReadPlanningButton({
    syllabusId,
    replaces,
}: {
    syllabusId: number;
    replaces: boolean;
}) {
    const [processing, setProcessing] = useState(false);

    const read = () => {
        if (
            replaces &&
            !window.confirm(
                'Se reemplazarán las unidades y semanas registradas por las que se lean del PDF del sílabo. ¿Continuar?',
            )
        ) {
            return;
        }

        router.post(
            SyllabusController.readPlanning.url(syllabusId),
            {},
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
            },
        );
    };

    return (
        <Button
            size="sm"
            variant="outline"
            onClick={read}
            disabled={processing}
        >
            <FileSearch />
            {processing ? 'Leyendo...' : 'Leer del sílabo'}
        </Button>
    );
}
