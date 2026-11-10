/**
 * Format an ISO date (YYYY-MM-DD or full timestamp) as dd/mm/yyyy.
 */
export function formatDate(value: string | null | undefined): string {
    if (!value) {
        return '—';
    }

    const [year, month, day] = value.slice(0, 10).split('-');

    return `${day}/${month}/${year}`;
}

/**
 * Format an ISO timestamp as dd/mm/yyyy hh:mm in the browser's local time.
 */
export function formatDateTime(value: string | null | undefined): string {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat('es-PE', {
        dateStyle: 'short',
        timeStyle: 'short',
    }).format(new Date(value));
}
