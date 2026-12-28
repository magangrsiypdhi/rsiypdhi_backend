import { Skeleton } from '~/components/ui/skeleton'

const SKELETON_ROWS = 6

export function RiwayatKunjunganSkeleton() {
    return (
        <div className="divide-y" aria-busy="true" aria-label="Memuat riwayat kunjungan">
            {Array.from({ length: SKELETON_ROWS }).map((_, index) => (
                <div key={index} className="flex items-start gap-3 border-l-11 border-l-muted py-3 pr-4 pl-3">
                    <div className="min-w-0 flex-1 space-y-1.5">
                        <Skeleton className="h-3.5 w-32" />
                        <Skeleton className="h-3.5 w-44" />
                    </div>
                    <Skeleton className="h-5 w-14 shrink-0 rounded-full" />
                </div>
            ))}
        </div>
    )
}
