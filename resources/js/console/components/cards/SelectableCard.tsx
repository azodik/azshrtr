import { Ellipsis, type LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { Link } from 'react-router';
import { Checkbox } from '@/components/ui/checkbox';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/cn';

export type CardAction = {
    key: string;
    label: string;
    icon?: LucideIcon;
    destructive?: boolean;
    onSelect?: () => void;
    to?: string;
};

export function SelectableCard({
    to,
    selected,
    onToggleSelect,
    withCheckbox = false,
    title,
    subtitle,
    meta,
    badge,
    actions = [],
    className,
}: {
    to: string;
    selected?: boolean;
    onToggleSelect?: () => void;
    withCheckbox?: boolean;
    title: ReactNode;
    subtitle?: ReactNode;
    meta?: ReactNode;
    badge?: ReactNode;
    actions?: CardAction[];
    className?: string;
}) {
    return (
        <div
            className={cn(
                'group relative flex flex-col gap-3 rounded-xl border border-mist/70 bg-paper-elevated p-4 shadow-card transition hover:border-teal/40 hover:shadow-pop',
                selected && 'border-teal/60 ring-1 ring-teal/30',
                className,
            )}
        >
            <div className="flex items-start justify-between gap-2">
                <div className="flex min-w-0 items-start gap-2">
                    {withCheckbox ? (
                        <Checkbox
                            checked={selected}
                            onCheckedChange={() => onToggleSelect?.()}
                            aria-label="Select"
                            className="mt-0.5"
                        />
                    ) : null}
                    <div className="min-w-0">
                        <Link
                            to={to}
                            className="block truncate text-sm font-semibold text-ink hover:text-teal"
                        >
                            {title}
                        </Link>
                        {subtitle ? (
                            <p className="mt-0.5 line-clamp-2 text-xs text-ink-soft">{subtitle}</p>
                        ) : null}
                    </div>
                </div>
                {actions.length > 0 ? (
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <button
                                type="button"
                                className="inline-flex size-7 shrink-0 items-center justify-center rounded-md text-ink-soft hover:bg-fog hover:text-ink"
                                aria-label="Actions"
                            >
                                <Ellipsis className="size-4" />
                            </button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end">
                            {actions.map((action) => {
                                const Icon = action.icon;
                                const content = (
                                    <>
                                        {Icon ? (
                                            <Icon className="size-4 shrink-0" aria-hidden="true" />
                                        ) : null}
                                        {action.label}
                                    </>
                                );
                                return action.to ? (
                                    <DropdownMenuItem key={action.key} asChild>
                                        <Link to={action.to}>{content}</Link>
                                    </DropdownMenuItem>
                                ) : (
                                    <DropdownMenuItem
                                        key={action.key}
                                        className={action.destructive ? 'text-danger' : undefined}
                                        onSelect={() => action.onSelect?.()}
                                    >
                                        {content}
                                    </DropdownMenuItem>
                                );
                            })}
                        </DropdownMenuContent>
                    </DropdownMenu>
                ) : null}
            </div>
            {badge ? <div className="flex flex-wrap items-center gap-2">{badge}</div> : null}
            {meta ? (
                <div className="mt-auto flex flex-wrap items-center gap-x-3 gap-y-1 border-t border-mist/50 pt-3 text-[0.7rem] text-ink-soft">
                    {meta}
                </div>
            ) : null}
        </div>
    );
}
