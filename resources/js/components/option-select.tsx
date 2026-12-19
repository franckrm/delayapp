import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';

// O Radix não aceita item com valor vazio; este representa "nenhum".
const NONE = 'none';

interface OptionSelectProps {
    id?: string;
    label?: string;
    value: string;
    onChange: (value: string) => void;
    options: { value: string; label: string }[];
    /** Texto da opção vazia. Sem ele, a escolha é obrigatória. */
    emptyLabel?: string;
}

export function OptionSelect({ id, label, value, onChange, options, emptyLabel }: OptionSelectProps) {
    return (
        <Select value={value || (emptyLabel ? NONE : '')} onValueChange={(next) => onChange(next === NONE ? '' : next)}>
            <SelectTrigger id={id} aria-label={label}>
                <SelectValue placeholder="Selecione" />
            </SelectTrigger>
            <SelectContent>
                {emptyLabel && <SelectItem value={NONE}>{emptyLabel}</SelectItem>}
                {options.map((option) => (
                    <SelectItem key={option.value} value={option.value}>
                        {option.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}

export const toOptions = (items: { id: number; name: string }[]) => items.map(({ id, name }) => ({ value: String(id), label: name }));

export const labelsToOptions = (labels: Record<string, string>) => Object.entries(labels).map(([value, label]) => ({ value, label }));
