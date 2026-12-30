import {
    SidebarGroup,
    SidebarGroupContent,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuItem,
} from '~/components/ui/sidebar'
import { Skeleton } from '~/components/ui/skeleton'

const SIDEBAR_SKELETON_ROWS = 6

export function SidebarMenuSkeletonList() {
    return (
        <SidebarGroup aria-busy="true" aria-label="Memuat menu utama">
            <SidebarGroupLabel className="text-2xs font-semibold uppercase tracking-wide text-sidebar-foreground/60">Menu Utama</SidebarGroupLabel>
            <SidebarGroupContent>
                <SidebarMenu>
                    {Array.from({ length: SIDEBAR_SKELETON_ROWS }).map((_, index) => (
                        <SidebarMenuItem key={index}>
                            <div className="flex h-8 items-center gap-2 rounded-md px-2">
                                <Skeleton className="size-4 shrink-0 rounded-md" />
                                <Skeleton className="h-3 flex-1" />
                            </div>
                        </SidebarMenuItem>
                    ))}
                </SidebarMenu>
            </SidebarGroupContent>
        </SidebarGroup>
    )
}

export function NavMenuSkeleton() {
    return (
        <SidebarGroup aria-busy="true" aria-label="Memuat daftar halaman">
            <SidebarGroupLabel>Daftar Halaman</SidebarGroupLabel>
            <SidebarMenu>
                {Array.from({ length: SIDEBAR_SKELETON_ROWS }).map((_, index) => (
                    <SidebarMenuItem key={index}>
                        <div className="flex h-7 items-center gap-1.5 rounded-md px-2">
                            <Skeleton className="size-3 shrink-0 rounded-md" />
                            <Skeleton className="h-3 flex-1" />
                        </div>
                    </SidebarMenuItem>
                ))}
            </SidebarMenu>
        </SidebarGroup>
    )
}
