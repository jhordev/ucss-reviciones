/**
 * Boolean checkbox that always submits a value (0 or 1) inside an Inertia <Form>.
 */
export default function ToggleField({
    name,
    label,
    defaultChecked = true,
    description,
}: {
    name: string;
    label: string;
    defaultChecked?: boolean;
    description?: string;
}) {
    return (
        <label className="flex items-start gap-3 rounded-lg border p-3">
            <input type="hidden" name={name} value="0" />
            <input
                type="checkbox"
                name={name}
                value="1"
                defaultChecked={defaultChecked}
                className="mt-0.5 size-4 accent-primary"
            />
            <span className="grid gap-0.5">
                <span className="text-sm font-medium">{label}</span>
                {description && (
                    <span className="text-xs text-muted-foreground">
                        {description}
                    </span>
                )}
            </span>
        </label>
    );
}
