import { Card, CardContent, CardHeader } from '~/components/ui/card'
import { Separator } from '~/components/ui/separator'
import { Skeleton } from '~/components/ui/skeleton'

export function PermasalahanMedisSkeleton() {
    return (
        <div className="space-y-3 p-px text-xs" aria-busy="true" aria-label="Memuat data permasalahan medis">
            {/* Card 1: Daftar Permasalahan Medis & Sasaran */}
            <Card className="gap-3 bg-background p-3 shadow-none">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0">
                    <div className="flex items-center gap-2">
                        <Skeleton className="size-4 rounded-md" />
                        <Skeleton className="h-4 w-48" />
                    </div>
                    <Skeleton className="h-5 w-20 rounded-full" />
                </CardHeader>

                <Separator />

                <CardContent className="space-y-3 p-0">
                    <div className="grid grid-cols-1 gap-2.5 md:grid-cols-12">
                        <div className="flex flex-col gap-1.5 md:col-span-5">
                            <Skeleton className="h-3.5 w-36" />
                            <Skeleton className="h-8 w-full" />
                        </div>
                        <div className="flex flex-col gap-1.5 md:col-span-5">
                            <Skeleton className="h-3.5 w-32" />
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

            {/* Card 2: Tolak Ukur / Sasaran Keseluruhan */}
            <Card className="gap-3 bg-background p-3 shadow-none">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0">
                    <div className="flex items-center gap-2">
                        <Skeleton className="size-4 rounded-md" />
                        <Skeleton className="h-4 w-52" />
                    </div>
                    <Skeleton className="h-5 w-24 rounded-full" />
                </CardHeader>

                <Separator />

                <CardContent className="p-0">
                    <div className="flex flex-col gap-1.5">
                        <Skeleton className="h-3.5 w-32" />
                        <Skeleton className="h-20 w-full" />
                    </div>
                </CardContent>
            </Card>
        </div>
    )
}
