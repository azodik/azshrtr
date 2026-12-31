import { LayoutGrid, List } from 'lucide-react';
import { Button } from '@/components/ui/button';
import type { ViewMode } from '@/hooks/useViewMode';

export function ViewModeToggle({
    mode,
    onChange,
}: {
    mode: ViewMode;
    onChange: (mode: ViewMode) => void;
}) {
    return (
        <div className="inline-flex items-center rounded-md border border-mist bg-paper-elevated p-0.5">
            <Button
                type="button"
                variant={mode === 'list' ? 'secondary' : 'ghost'}
                size="icon"
                className="size-7"
                aria-label="List view"
                aria-pressed={mode === 'list'}
                onClick={() => onChange('list')}
            >
                <List className="size-3.5" />
            </Button>
            <Button
                type="button"
                variant={mode === 'grid' ? 'secondary' : 'ghost'}
                size="icon"
                className="size-7"
                aria-label="Card view"
                aria-pressed={mode === 'grid'}
                onClick={() => onChange('grid')}
            >
                <LayoutGrid className="size-3.5" />
            </Button>
        </div>
    );
}
