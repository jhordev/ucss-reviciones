import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

export type Column<T> = {
    header: string;
    cell: (row: T) => ReactNode;
    className?: string;
};

/**
 * Simple responsive table with an empty state.
 */
export default function DataTable<T extends { id: number }>({
    rows,
    columns,
    empty = 'No hay registros.',
}: {
    rows: T[];
    columns: Column<T>[];
    empty?: string;
}) {
    return (
        <div className="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
            <table className="w-full text-sm">
                <thead className="bg-muted/50 text-left text-xs tracking-wide text-muted-foreground uppercase">
                    <tr>
                        {columns.map((column) => (
                            <th
                                key={column.header}
                                className={cn(
                                    'px-4 py-3 font-medium whitespace-nowrap',
                                    column.className,
                                )}
                            >
                                {column.header}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody className="divide-y">
                    {rows.length === 0 ? (
                        <tr>
                            <td
                                colSpan={columns.length}
                                className="px-4 py-10 text-center text-muted-foreground"
                            >
                                {empty}
                            </td>
                        </tr>
                    ) : (
                        rows.map((row) => (
                            <tr key={row.id} className="hover:bg-muted/30">
                                {columns.map((column) => (
                                    <td
                                        key={column.header}
                                        className={cn(
                                            'px-4 py-3 align-middle',
                                            column.className,
                                        )}
                                    >
                                        {column.cell(row)}
                                    </td>
                                ))}
                            </tr>
                        ))
                    )}
                </tbody>
            </table>
        </div>
    );
}
