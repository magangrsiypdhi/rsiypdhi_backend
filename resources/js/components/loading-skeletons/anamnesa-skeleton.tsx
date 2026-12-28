import { Card, CardContent, CardHeader } from '~/components/ui/card'
import { Separator } from '~/components/ui/separator'
import { Skeleton } from '~/components/ui/skeleton'

export function AnamnesaSkeleton() {
    return (
        <div className="space-y-3 p-px text-xs" aria-busy="true" aria-label="Memuat data anamnesa">
            <div className="mr-4 flex justify-end">
                <Skeleton className="h-8 w-28 rounded-md" />
            </div>

            {/* Card 1: Subyektif (Anamnesa) */}
            <Card className="gap-3 bg-background p-3 shadow-none">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0">
                    <div className="flex items-center gap-2">
                        <Skeleton className="size-4 rounded-md" />
                        <Skeleton className="h-4 w-40" />
                    </div>
                    <Skeleton className="h-5 w-16 rounded-full" />
                </CardHeader>

                <Separator />

                <CardContent className="space-y-3 p-0">
                    <div className="grid grid-cols-1 gap-3 lg:grid-cols-2">
                        {Array.from({ length: 2 }).map((_, index) => (
                            <div key={index} className="flex flex-col gap-1.5">
                                <Skeleton className="h-3.5 w-36" />
                                <Skeleton className="h-20 w-full" />
                            </div>
                        ))}
                    </div>

                    <Separator />

                    <div className="grid grid-cols-1 gap-3 lg:grid-cols-2">
                        {Array.from({ length: 2 }).map((_, index) => (
                            <div key={index} className="flex flex-col gap-1.5">
                                <Skeleton className="h-3.5 w-40" />
                                <Skeleton className="h-20 w-full" />
                            </div>
                        ))}
                    </div>

                    <Separator />

                    <div className="grid grid-cols-1 gap-3 lg:grid-cols-2">
                        {Array.from({ length: 2 }).map((_, index) => (
                            <div key={index} className="space-y-2">
                                <div className="flex items-center justify-between">
                                    <Skeleton className="h-3.5 w-44" />
                                    <Skeleton className="h-6 w-20 rounded-md" />
                                </div>
                                <Skeleton className="h-16 w-full" />
                            </div>
                        ))}
                    </div>
                </CardContent>
            </Card>

            {/* Card 2: Obyektif (Pemeriksaan Fisik) */}
            <Card className="gap-3 bg-background p-3 shadow-none">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0">
                    <div className="flex items-center gap-2">
                        <Skeleton className="size-4 rounded-md" />
                        <Skeleton className="h-4 w-44" />
                    </div>
                    <Skeleton className="h-5 w-16 rounded-full" />
                </CardHeader>

                <Separator />

                <CardContent className="p-0">
                    <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                        {Array.from({ length: 6 }).map((_, index) => (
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
