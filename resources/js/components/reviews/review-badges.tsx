import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import type { ObservationStatusValue, ReviewStatusValue } from '@/types';

const statusStyles: Record<ReviewStatusValue, string> = {
    pending: 'border-transparent bg-muted text-muted-foreground',
    in_progress:
        'border-transparent bg-sky-100 text-sky-800 dark:bg-sky-500/15 dark:text-sky-300',
    completed:
        'border-transparent bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300',
};

const statusLabels: Record<ReviewStatusValue, string> = {
    pending: 'Pendiente',
    in_progress: 'En proceso',
    completed: 'Finalizada',
};

export function ReviewStatusBadge({ status }: { status: ReviewStatusValue }) {
    return (
        <Badge className={statusStyles[status]}>{statusLabels[status]}</Badge>
    );
}

/**
 * Text color for a compliance percentage: green ≥ 80, amber ≥ 60, red below.
 */
export function complianceTone(value: number | null): string {
    if (value === null) {
        return 'text-muted-foreground';
    }

    if (value >= 80) {
        return 'text-emerald-700 dark:text-emerald-400';
    }

    if (value >= 60) {
        return 'text-amber-700 dark:text-amber-400';
    }

    return 'text-red-700 dark:text-red-400';
}

export function ComplianceValue({
    value,
    className,
}: {
    value: number | null;
    className?: string;
}) {
    return (
        <span
            className={cn(
                'font-semibold tabular-nums',
                complianceTone(value),
                className,
            )}
        >
            {value === null ? '—' : `${Number(value).toFixed(1)}%`}
        </span>
    );
}

const observationStyles: Record<ObservationStatusValue, string> = {
    pending:
        'border-transparent bg-amber-100 text-amber-900 dark:bg-amber-500/15 dark:text-amber-300',
    in_progress:
        'border-transparent bg-sky-100 text-sky-800 dark:bg-sky-500/15 dark:text-sky-300',
    partially_resolved:
        'border-transparent bg-violet-100 text-violet-800 dark:bg-violet-500/15 dark:text-violet-300',
    resolved:
        'border-transparent bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300',
    not_resolved:
        'border-transparent bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-300',
};

export function ObservationStatusBadge({
    status,
    label,
}: {
    status: ObservationStatusValue;
    label: string;
}) {
    return <Badge className={observationStyles[status]}>{label}</Badge>;
}
