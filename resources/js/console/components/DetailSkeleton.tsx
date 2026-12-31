import { Skeleton } from '@/components/ui/skeleton';
import { cn } from '@/lib/cn';

export function DetailSkeleton({ className }: { className?: string }) {
    return (
        <div className={cn('space-y-6', className)} role="status" aria-label="Loading">
            <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div className="space-y-2">
                    <Skeleton className="h-7 w-56 max-w-full" />
                    <Skeleton className="h-4 w-72 max-w-full" />
                </div>
                <div className="flex gap-2">
                    <Skeleton className="h-10 w-24" />
                    <Skeleton className="h-10 w-24" />
                </div>
            </div>
            <div className="console-panel space-y-3 p-5">
                <Skeleton className="h-4 w-40" />
                <Skeleton className="h-9 w-full" />
                <Skeleton className="h-9 w-full" />
                <Skeleton className="h-4 w-48" />
                <div className="flex gap-2 pt-2">
                    <Skeleton className="h-10 w-28" />
                    <Skeleton className="h-10 w-24" />
                </div>
            </div>
            <div className="console-panel space-y-3 p-5">
                <Skeleton className="h-4 w-32" />
                <Skeleton className="h-3 w-full" />
                <Skeleton className="h-3 w-5/6" />
            </div>
        </div>
    );
}
