import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { Button } from '@/components/ui/button';

export default function FormActions({
    cancelHref,
    processing,
    submitLabel = 'Guardar',
}: {
    cancelHref: NonNullable<InertiaLinkProps['href']>;
    processing: boolean;
    submitLabel?: string;
}) {
    return (
        <div className="flex items-center justify-end gap-2 border-t pt-4">
            <Button variant="outline" asChild>
                <Link href={cancelHref}>Cancelar</Link>
            </Button>
            <Button type="submit" disabled={processing}>
                {processing ? 'Guardando...' : submitLabel}
            </Button>
        </div>
    );
}
