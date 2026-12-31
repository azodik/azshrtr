import { useCallback, useState } from 'react';

export type ViewMode = 'list' | 'grid';

export function useViewMode(
    storageKey: string,
    initial: ViewMode = 'list',
): [ViewMode, (mode: ViewMode) => void] {
    const key = `azshrtr.view.${storageKey}`;
    const [mode, setMode] = useState<ViewMode>(() => {
        try {
            const stored = localStorage.getItem(key);
            return stored === 'grid' || stored === 'list' ? stored : initial;
        } catch {
            return initial;
        }
    });

    const update = useCallback(
        (next: ViewMode) => {
            setMode(next);
            try {
                localStorage.setItem(key, next);
            } catch {
                // Storage may be unavailable; state still applies.
            }
        },
        [key],
    );

    return [mode, update];
}
