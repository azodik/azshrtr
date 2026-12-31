import { Search, SlidersHorizontal, X } from 'lucide-react';
import { type FormEvent, type ReactNode, useEffect, useState } from 'react';
import { DateRangePicker } from '@/components/DateRangePicker';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useI18n } from '@/i18n/useI18n';
import { cn } from '@/lib/cn';
import { isSortDirection, type ListQueryState, type SortDirection } from '@/lib/listQuery';

export type SortOption = {
    value: string;
    label: string;
};

type ListControlsProps = {
    state: ListQueryState;
    onQueryChange: (q: string) => void;
    onSortChange: (sort: string) => void;
    onDirectionChange: (direction: SortDirection) => void;
    onDateChange: (next: { from: string; to: string }) => void;
    onApply: () => void;
    onClear?: () => void;
    sortOptions: SortOption[];
    searchPlaceholder?: string;
    children?: ReactNode;
    trailing?: ReactNode;
    defaultOpen?: boolean;
};

export function ListControls({
    state,
    onQueryChange,
    onSortChange,
    onDirectionChange,
    onDateChange,
    onApply,
    onClear,
    sortOptions,
    searchPlaceholder,
    children,
    trailing,
    defaultOpen = false,
}: ListControlsProps) {
    const { t } = useI18n();
    const hasDateFilter = state.from !== '' || state.to !== '';
    const hasActiveFilters = state.q !== '' || hasDateFilter;
    const [open, setOpen] = useState(defaultOpen || hasDateFilter);

    useEffect(() => {
        if (hasDateFilter) {
            setOpen(true);
        }
    }, [hasDateFilter]);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        onApply();
    };

    return (
        <div className="space-y-3">
            <form
                onSubmit={submit}
                className="console-panel flex flex-col gap-2 p-2.5 sm:flex-row sm:items-center"
            >
                <div className="relative min-w-0 flex-1">
                    <Search
                        className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-ink-soft/70"
                        aria-hidden="true"
                    />
                    <Input
                        type="search"
                        value={state.q}
                        onChange={(e) => onQueryChange(e.target.value)}
                        placeholder={searchPlaceholder ?? t('common.search')}
                        className="border-0 bg-transparent pl-9 shadow-none focus-visible:ring-0"
                        aria-label={searchPlaceholder ?? t('common.search')}
                    />
                </div>
                <div className="flex shrink-0 items-center gap-2">
                    <Button
                        type="button"
                        variant={open ? 'secondary' : 'outline'}
                        size="sm"
                        className="gap-2"
                        aria-expanded={open}
                        aria-controls="console-list-filters"
                        onClick={() => setOpen((value) => !value)}
                    >
                        <SlidersHorizontal className="size-3.5 shrink-0" />
                        <span>{t('common.filters')}</span>
                        {hasDateFilter ? (
                            <span className="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-teal px-1.5 text-[0.65rem] font-semibold text-paper-elevated">
                                1
                            </span>
                        ) : null}
                    </Button>
                    <Button type="submit" size="sm">
                        {t('common.apply_filters')}
                    </Button>
                    {trailing}
                </div>
            </form>

            {hasActiveFilters ? (
                <div className="flex flex-wrap items-center gap-2 text-xs text-ink-soft">
                    {state.q !== '' ? (
                        <span className="inline-flex items-center gap-1 rounded-full border border-mist bg-fog px-2.5 py-1">
                            “{state.q}”
                            <button
                                type="button"
                                aria-label={t('common.clear_filters')}
                                onClick={() => onQueryChange('')}
                                className="text-ink-soft/60 hover:text-ink"
                            >
                                <X className="size-3" />
                            </button>
                        </span>
                    ) : null}
                    {hasDateFilter ? (
                        <span className="inline-flex items-center gap-1 rounded-full border border-mist bg-fog px-2.5 py-1">
                            {state.from || '…'} → {state.to || '…'}
                        </span>
                    ) : null}
                    {onClear ? (
                        <button
                            type="button"
                            onClick={onClear}
                            className="font-medium text-teal hover:underline"
                        >
                            {t('common.clear_filters')}
                        </button>
                    ) : null}
                </div>
            ) : null}

            {open ? (
                <div
                    id="console-list-filters"
                    className={cn(
                        'console-panel grid grid-cols-1 gap-3 p-4 sm:p-5 min-[720px]:grid-cols-2 min-[1100px]:grid-cols-3',
                    )}
                >
                    <div className="min-w-0 space-y-1.5">
                        <Label>{t('common.date_range.label')}</Label>
                        <DateRangePicker from={state.from} to={state.to} onChange={onDateChange} />
                    </div>
                    <div className="min-w-0 space-y-1.5">
                        <Label>{t('common.sort_by')}</Label>
                        <Select value={state.sort} onValueChange={onSortChange}>
                            <SelectTrigger className="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {sortOptions.map((option) => (
                                    <SelectItem key={option.value} value={option.value}>
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>
                    <div className="min-w-0 space-y-1.5">
                        <Label>{t('common.sort_direction')}</Label>
                        <Select
                            value={state.direction}
                            onValueChange={(value) => {
                                if (isSortDirection(value)) {
                                    onDirectionChange(value);
                                }
                            }}
                        >
                            <SelectTrigger className="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="desc">{t('common.sort_desc')}</SelectItem>
                                <SelectItem value="asc">{t('common.sort_asc')}</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    {children}
                </div>
            ) : null}
        </div>
    );
}
