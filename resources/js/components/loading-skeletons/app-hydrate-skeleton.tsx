import { Skeleton } from '~/components/ui/skeleton'

export function AppHydrateSkeleton() {
    return (
        <div
            className="flex min-h-svh flex-col items-center justify-center gap-3 p-6"
            aria-busy="true"
            aria-label="Memuat aplikasi"
        >
            <img src="/rsiy-pdhi-logo-1.png" alt="Logo RSIY PDHI" className="h-14 w-auto object-contain" />
            <Skeleton className="h-1.5 w-36 rounded-full" />
            <p className="text-xs text-muted-foreground">Memuat aplikasi...</p>
        </div>
    )
}
