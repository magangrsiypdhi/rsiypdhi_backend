import { Card, CardContent, CardHeader } from '~/components/ui/card'
import { Separator } from '~/components/ui/separator'
import { Skeleton } from '~/components/ui/skeleton'

export function VitalSignSkeleton() {
    return (
        <div className="space-y-3 p-px text-xs" aria-busy="true" aria-label="Memuat data vital sign">
            <div className="mr-4 flex justify-end">
                <Skeleton className="h-8 w-28 rounded-md" />
            </div>

            {/* Card 1: Tanda-Tanda Vital */}
            <Card className="gap-3 bg-background p-3 shadow-none">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0">
                    <div className="flex items-center gap-2">
                        <Skeleton className="size-4 rounded-md" />
                        <Skeleton className="h-4 w-36" />
                    </div>
                    <Skeleton className="h-5 w-20 rounded-full" />
                </CardHeader>

                <Separator />

                <CardContent className="p-0">
                    <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2 md:grid-cols-4">
                        <div className="flex flex-col gap-1.5">
                            <Skeleton className="h-3.5 w-28" />
                            <Skeleton className="h-8 w-full" />
                        </div>
                        <div className="flex flex-col gap-1.5">
                            <Skeleton className="h-3.5 w-20" />
                            <Skeleton className="h-8 w-full" />
                        </div>
                        <div className="flex flex-col gap-1.5 sm:col-span-2">
                            <Skeleton className="h-3.5 w-28" />
                            <div className="flex items-center gap-2">
                                <Skeleton className="h-8 flex-1" />
                                <Skeleton className="h-8 flex-1" />
                            </div>
                        </div>
                        {Array.from({ length: 4 }).map((_, index) => (
                            <div key={index} className="flex flex-col gap-1.5">
                                <Skeleton className="h-3.5 w-24" />
                                <Skeleton className="h-8 w-full" />
                            </div>
                        ))}
                    </div>
                </CardContent>
            </Card>

            {/* Card 2: Antropometri & Nyeri */}
            <Card className="gap-3 bg-background p-3 shadow-none">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0">
                    <div className="flex items-center gap-2">
                        <Skeleton className="size-4 rounded-md" />
                        <Skeleton className="h-4 w-40" />
                    </div>
                    <Skeleton className="h-5 w-24 rounded-full" />
                </CardHeader>

                <Separator />

                <CardContent className="p-0">
                    <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2 md:grid-cols-4">
                        {Array.from({ length: 4 }).map((_, index) => (
                            <div key={index} className="flex flex-col gap-1.5">
                                <Skeleton className="h-3.5 w-24" />
                                <Skeleton className="h-8 w-full" />
                            </div>
                        ))}
                    </div>
                </CardContent>
            </Card>
        </div>
    )
}
