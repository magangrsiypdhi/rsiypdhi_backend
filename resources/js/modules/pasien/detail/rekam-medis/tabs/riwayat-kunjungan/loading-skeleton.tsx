import { Loader2 } from 'lucide-react'

const SKELETON_ROWS = 6

export function RiwayatKunjunganLoadingSkeleton() {
    return (
        <div className="flex items-center gap-1.5 text-muted-foreground">
            <Loader2 className="size-4 animate-spin" />
            Mengambil data...
        </div>
    )
}
