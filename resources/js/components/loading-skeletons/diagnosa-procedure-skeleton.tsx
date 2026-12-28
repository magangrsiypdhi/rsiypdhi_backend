import { Card, CardContent, CardHeader } from '~/components/ui/card'
import { Separator } from '~/components/ui/separator'
import { Skeleton } from '~/components/ui/skeleton'

function DiagnosaSectionSkeleton() {
    return (
        <Card className="gap-3 bg-background p-3 shadow-none">
            <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0">
                <div className="flex items-center gap-2">
                    <Skeleton className="size-4 rounded-md" />
                    <Skeleton className="h-4 w-52" />
                </div>
                <div className="flex items-center gap-2">
                    <Skeleton className="h-5 w-20 rounded-full" />
                    <Skeleton className="h-5 w-16 rounded-full" />
                </div>
            </CardHeader>

            <Separator />

            <CardContent className="space-y-3 p-0">
                <div className="grid grid-cols-1 gap-2.5 md:grid-cols-12">
                    <div className="flex flex-col gap-1.5 md:col-span-3">
                        <Skeleton className="h-3.5 w-20" />
                        <Skeleton className="h-8 w-full" />
                    </div>
                    <div className="flex flex-col gap-1.5 md:col-span-7">
                        <Skeleton className="h-3.5 w-28" />
                        <Skeleton className="h-8 w-full" />
                    </div>
                    <div className="flex items-end md:col-span-2">
                        <Skeleton className="h-8 w-full" />
                    </div>
                </div>

                <div className="overflow-hidden rounded-md border p-2.5">
                    <div className="space-y-2.5">
                        <Skeleton className="h-6 w-full" />
                        <Skeleton className="h-8 w-full" />
                        <Skeleton className="h-8 w-full" />
                    </div>
                </div>
            </CardContent>
        </Card>
    )
}

export function DiagnosaProcedureSkeleton() {
    return (
        <div className="space-y-3 p-px text-xs" aria-busy="true" aria-label="Memuat data diagnosa dan prosedur">
            <DiagnosaSectionSkeleton />
            <DiagnosaSectionSkeleton />
        </div>
    )
}
