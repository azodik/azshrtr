import { Skeleton } from '@/components/ui/skeleton';
import { cn } from '@/lib/cn';

export function DashboardSkeleton({ className }: { className?: string }) {
    return (
        <div className={cn('space-y-5', className)} role="status" aria-label="Loading">
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                {Array.from({ length: 4 }, (_, index) => (
                    <div key={index} className="console-panel space-y-3 p-5">
                        <Skeleton className="h-3 w-20" />
                        <Skeleton className="h-7 w-16" />
                        <Skeleton className="h-2 w-full" />
                    </div>
                ))}
            </div>
            <div className="grid gap-4 lg:grid-cols-2">
                {Array.from({ length: 2 }, (_, index) => (
                    <div key={index} className="console-panel space-y-3 p-5">
                        <Skeleton className="h-4 w-32" />
                        <Skeleton className="h-48 w-full" />
                    </div>
                ))}
            </div>
        </div>
    );
}
