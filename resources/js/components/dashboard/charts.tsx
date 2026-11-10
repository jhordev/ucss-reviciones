import type { ReactNode } from 'react';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { cn } from '@/lib/utils';

/**
 * Chart colors (reference data-viz palette): one series uses slot 1 (blue);
 * review states use slot 1, slot 2, a neutral gray and the reserved "critical"
 * status red, always with a legend and labels.
 */
export const chartColors = {
    series: 'bg-[#2a78d6] dark:bg-[#3987e5]',
    completed: 'bg-[#2a78d6] dark:bg-[#3987e5]',
    inProgress: 'bg-[#eb6834] dark:bg-[#d95926]',
    pending: 'bg-[#c9c8c2] dark:bg-[#5c5b57]',
    overdue: 'bg-[#d03b3b]',
};

export const COMPLIANCE_GOAL = 80;

export function StatTile({
    label,
    value,
    hint,
    tone,
}: {
    label: string;
    value: ReactNode;
    hint?: ReactNode;
    tone?: 'critical';
}) {
    return (
        <div className="grid content-start gap-1 rounded-xl border p-4">
            <span className="text-xs text-muted-foreground">{label}</span>
            <span
                className={cn(
                    'text-3xl font-semibold tracking-tight tabular-nums',
                    tone === 'critical' && 'text-red-700 dark:text-red-400',
                )}
            >
                {value}
            </span>
            {hint && (
                <span className="text-xs text-muted-foreground">{hint}</span>
            )}
        </div>
    );
}

export type BarRow = {
    key: string;
    label: ReactNode;
    value: number | null;
    detail: string;
};

/**
 * Horizontal bars on a 0–100 % scale with a dashed goal line. Values are
 * labelled in text color; the tooltip repeats the value with its detail.
 */
export function ComplianceBars({
    rows,
    empty = 'Aún no hay revisiones cerradas.',
}: {
    rows: BarRow[];
    empty?: string;
}) {
    if (rows.length === 0) {
        return <p className="text-sm text-muted-foreground">{empty}</p>;
    }

    return (
        <div className="grid gap-3">
            <ul className="grid gap-2.5">
                {rows.map((row) => (
                    <li
                        key={row.key}
                        className="grid grid-cols-[minmax(0,10rem)_1fr_3.5rem] items-center gap-3 text-sm"
                    >
                        <span className="truncate" title={String(row.key)}>
                            {row.label}
                        </span>
                        <Tooltip>
                            <TooltipTrigger asChild>
                                <div
                                    className="relative h-5 cursor-default"
                                    aria-label={`${row.key}: ${row.value === null ? 'sin datos' : `${row.value}%`}`}
                                >
                                    <div className="absolute inset-y-[7px] right-0 left-0 rounded-full bg-muted" />
                                    {row.value !== null && (
                                        <div
                                            className={cn(
                                                'absolute inset-y-[5px] left-0 rounded-r-[4px]',
                                                chartColors.series,
                                            )}
                                            style={{
                                                width: `${Math.max(1, Math.min(100, row.value))}%`,
                                            }}
                                        />
                                    )}
                                    <div
                                        className="absolute inset-y-0 border-l border-dashed border-foreground/40"
                                        style={{ left: `${COMPLIANCE_GOAL}%` }}
                                    />
                                </div>
                            </TooltipTrigger>
                            <TooltipContent>
                                <p className="font-medium">
                                    {row.value === null
                                        ? 'Sin revisiones cerradas'
                                        : `${row.value}% de cumplimiento`}
                                </p>
                                <p>{row.detail}</p>
                            </TooltipContent>
                        </Tooltip>
                        <span className="text-right font-medium tabular-nums">
                            {row.value === null ? '—' : `${row.value}%`}
                        </span>
                    </li>
                ))}
            </ul>
            <p className="flex items-center gap-2 text-xs text-muted-foreground">
                <span className="inline-block h-3 border-l border-dashed border-foreground/40" />
                Meta institucional: {COMPLIANCE_GOAL}% de cumplimiento
            </p>
        </div>
    );
}

export type StateSegment = {
    key: 'completed' | 'inProgress' | 'pending' | 'overdue';
    label: string;
    value: number;
};

/**
 * Stacked bar of review states with 2px gaps between segments.
 */
export function StateBar({
    segments,
    total,
}: {
    segments: StateSegment[];
    total: number;
}) {
    const visible = segments.filter((segment) => segment.value > 0);

    if (total === 0) {
        return <div className="h-3 rounded-full bg-muted" />;
    }

    return (
        <div className="flex h-3 gap-[2px]">
            {visible.map((segment, index) => (
                <Tooltip key={segment.key}>
                    <TooltipTrigger asChild>
                        <div
                            className={cn(
                                'h-full cursor-default',
                                chartColors[segment.key],
                                index === 0 && 'rounded-l-[4px]',
                                index === visible.length - 1 &&
                                    'rounded-r-[4px]',
                            )}
                            style={{
                                width: `${(segment.value / total) * 100}%`,
                            }}
                            aria-label={`${segment.label}: ${segment.value}`}
                        />
                    </TooltipTrigger>
                    <TooltipContent>
                        {segment.label}: {segment.value} de {total} aulas
                    </TooltipContent>
                </Tooltip>
            ))}
        </div>
    );
}

export function StateLegend({ segments }: { segments: StateSegment[] }) {
    return (
        <ul className="flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
            {segments.map((segment) => (
                <li key={segment.key} className="flex items-center gap-1.5">
                    <span
                        className={cn(
                            'inline-block size-2.5 rounded-sm',
                            chartColors[segment.key],
                        )}
                    />
                    {segment.label}
                </li>
            ))}
        </ul>
    );
}
