import { router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import NativeSelect from '@/components/admin/native-select';
import { Input } from '@/components/ui/input';

type SelectFilter = {
    name: string;
    label: string;
    value: number | string | null;
    options: { value: number | string; label: string }[];
    allowEmpty?: boolean;
};

/**
 * Search box and select filters that update the current URL query string.
 */
export default function ListFilters({
    search,
    placeholder = 'Buscar...',
    selects = [],
    showSearch = true,
}: {
    search?: string;
    showSearch?: boolean;
    placeholder?: string;
    selects?: SelectFilter[];
}) {
    const [term, setTerm] = useState(search ?? '');
    const isFirstRender = useRef(true);

    const visit = (changes: Record<string, string | number | null>) => {
        const params = new URLSearchParams(window.location.search);

        Object.entries(changes).forEach(([key, value]) => {
            if (value === null || value === '') {
                params.delete(key);
            } else {
                params.set(key, String(value));
            }
        });

        params.delete('page');

        router.get(
            `${window.location.pathname}?${params.toString()}`,
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    useEffect(() => {
        if (isFirstRender.current) {
            isFirstRender.current = false;

            return;
        }

        const timeout = setTimeout(() => visit({ search: term }), 350);

        return () => clearTimeout(timeout);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [term]);

    return (
        <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
            {showSearch && (
                <div className="relative w-full sm:max-w-xs">
                    <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        type="search"
                        value={term}
                        onChange={(event) => setTerm(event.target.value)}
                        placeholder={placeholder}
                        className="pl-8"
                        aria-label={placeholder}
                    />
                </div>
            )}
            {selects.map((filter) => (
                <NativeSelect
                    key={filter.name}
                    aria-label={filter.label}
                    className="sm:w-56"
                    value={filter.value ?? ''}
                    onChange={(event) =>
                        visit({ [filter.name]: event.target.value })
                    }
                >
                    {filter.allowEmpty !== false && (
                        <option value="">{filter.label}: todos</option>
                    )}
                    {filter.options.map((option) => (
                        <option key={option.value} value={option.value}>
                            {option.label}
                        </option>
                    ))}
                </NativeSelect>
            ))}
        </div>
    );
}
