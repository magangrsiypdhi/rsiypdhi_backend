import { Card } from '~/components/ui/card'
import { Separator } from '~/components/ui/separator'
import { Skeleton } from '~/components/ui/skeleton'
import { cn } from '~/lib/utils'

const SKELETON_CARDS = 6

export function RiwayatKunjunganDetailSkeleton() {
    return (
        <div className="grid grid-cols-1 gap-2 lg:grid-cols-2" aria-busy="true" aria-label="Memuat detail kunjungan">
            {Array.from({ length: SKELETON_CARDS }).map((_, index) => (
                <Card key={index} className={cn('gap-2 rounded-md p-3 shadow-none', index === 0 && 'lg:col-span-2')}>
                    <Skeleton className="h-4 w-32" />
                    <Separator />
                    <div className="space-y-2">
                        <Skeleton className="h-3 w-full" />
                        <Skeleton className="h-3 w-5/6" />
                        <Skeleton className="h-3 w-2/3" />
                    </div>
                </Card>
            ))}
        </div>
    )
}
