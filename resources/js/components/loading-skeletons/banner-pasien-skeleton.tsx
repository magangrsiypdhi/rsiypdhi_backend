import { Card, CardContent } from '~/components/ui/card'
import { Skeleton } from '~/components/ui/skeleton'

export function BannerPasienSkeleton() {
    return (
        <Card className="gap-0 py-2 shadow-none" aria-busy="true" aria-label="Memuat data identitas pasien">
            <CardContent className="flex flex-col justify-between gap-3 px-3 text-xs lg:flex-row lg:items-center">
                {/* Avatar + BB/TB */}
                <div className="flex shrink-0 flex-col items-center gap-1.5">
                    <Skeleton className="size-12 rounded-full" />
                    <div className="flex items-center gap-1">
                        <Skeleton className="h-5 w-10 rounded-md" />
                        <Skeleton className="h-5 w-10 rounded-md" />
                    </div>
                </div>

                {/* Identitas */}
                <div className="flex min-w-0 flex-[1.5] flex-col gap-1.5 xl:max-w-180">
                    <div className="flex flex-wrap items-center gap-2">
                        <Skeleton className="h-4 w-44" />
                        <Skeleton className="h-4 w-20" />
                        <Skeleton className="h-5 w-32 rounded-full" />
                    </div>
                    <div className="flex items-center gap-2">
                        <Skeleton className="h-3.5 w-16" />
                        <Skeleton className="h-3.5 w-36" />
                    </div>
                    <Skeleton className="h-3.5 w-64 max-w-full" />
                </div>

                {/* Penjamin & SEP */}
                <div className="flex shrink-0 flex-col gap-1.5">
                    <Skeleton className="h-4 w-36" />
                    <Skeleton className="h-4 w-40" />
                </div>

                {/* Ringkasan transaksi */}
                <div className="w-full min-w-60 shrink-0 rounded-md border bg-background/60 px-2.5 py-2 lg:w-fit">
                    <div className="flex flex-col gap-1.5">
                        <Skeleton className="h-3.5 w-44" />
                        <Skeleton className="h-3.5 w-48" />
                        <Skeleton className="h-3.5 w-36" />
                    </div>
                </div>
            </CardContent>
        </Card>
    )
}
