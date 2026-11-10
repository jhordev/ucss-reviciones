import { Badge } from '@/components/ui/badge';

export default function ActiveBadge({ active }: { active: boolean }) {
    return active ? (
        <Badge className="border-transparent bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300">
            Activo
        </Badge>
    ) : (
        <Badge variant="secondary">Inactivo</Badge>
    );
}
