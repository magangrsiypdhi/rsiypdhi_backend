'use client'

import {
    ChartBarIcon,
    ChevronRightIcon,
    ClipboardListIcon,
    FileTextIcon,
    FlaskConicalIcon,
    FolderIcon,
    LayoutDashboardIcon,
    PillIcon,
    Settings2Icon,
    StethoscopeIcon,
    type LucideIcon,
} from 'lucide-react'
import { useEffect, useState } from 'react'
import { Link, usePage } from '@inertiajs/react'
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '~/components/ui/collapsible'
import {
    SidebarGroup,
    SidebarGroupContent,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
} from '~/components/ui/sidebar'
import { cn } from '~/lib/utils'
import type { DashboardRsMenu } from '~/lib/types'
import { Skeleton } from '~/components/ui/skeleton'

const iconByMenuPrefix: Record<string, LucideIcon> = {
    DASH: LayoutDashboardIcon,
    REG: ClipboardListIcon,
    APO: PillIcon,
    MED: StethoscopeIcon,
    PEN: FlaskConicalIcon,
    SYS: Settings2Icon,
}

const iconByMenuImage: Record<string, LucideIcon> = {
    dashboard: LayoutDashboardIcon,
    registration: ClipboardListIcon,
    medical: StethoscopeIcon,
    laboratory: FlaskConicalIcon,
    settings: Settings2Icon,
    report: ChartBarIcon,
}

function getMenuIcon(menu: DashboardRsMenu): LucideIcon {
    const prefix = Object.keys(iconByMenuPrefix).find((key) => menu.menu_id.startsWith(key))

    if (prefix) {
        return iconByMenuPrefix[prefix]
    }

    const image = String(menu.menu_image ?? '').toLowerCase()

    if (iconByMenuImage[image]) {
        return iconByMenuImage[image]
    }

    return menu.children.length > 0 ? FolderIcon : FileTextIcon
}

function normalizeUrl(url: string | null | undefined): string | null {
    if (!url || url === '#') {
        return null
    }

    return url
}

function isMenuActive(menu: DashboardRsMenu, pathname: string): boolean {
    const url = normalizeUrl(menu.menu_url)

    if (url && (url === '/' ? pathname === '/' : pathname === url || pathname.startsWith(`${url}/`))) {
        return true
    }

    return menu.children.some((child) => isMenuActive(child, pathname))
}

function MenuLink({ menu, active, nested = false }: { menu: DashboardRsMenu; active: boolean; nested?: boolean }) {
    const url = normalizeUrl(menu.menu_url)

    if (nested) {
        return (
            <SidebarMenuSubItem>
                <SidebarMenuSubButton
                    isActive={active}
                    className="gap-1.5"
                    render={url ? <Link href={url} /> : <button type="button" />}
                >
                    <span className="text-sm">{menu.menu_name}</span>
                </SidebarMenuSubButton>
            </SidebarMenuSubItem>
        )
    }

    const Icon = getMenuIcon(menu)

    return (
        <SidebarMenuItem>
            <SidebarMenuButton
                isActive={active}
                tooltip={menu.menu_name}
                className="gap-1.5"
                render={url ? <Link href={url} /> : <button type="button" />}
            >
                <Icon className="size-3!" />
                <span className="text-sm">{menu.menu_name}</span>
            </SidebarMenuButton>
        </SidebarMenuItem>
    )
}

function SubMenuItems({ items, pathname }: { items: DashboardRsMenu[]; pathname: string }) {
    return (
        <SidebarMenuSub className="w-max min-w-full gap-0.5">
            {items.map((item) => (
                <SubMenuItem key={item.menu_id} menu={item} pathname={pathname} />
            ))}
        </SidebarMenuSub>
    )
}

function SubMenuItem({ menu, pathname }: { menu: DashboardRsMenu; pathname: string }) {
    const active = isMenuActive(menu, pathname)
    const [open, setOpen] = useState(active)

    useEffect(() => {
        if (active) {
            setOpen(true)
        }
    }, [active, pathname])

    if (menu.children.length === 0) {
        return <MenuLink menu={menu} active={active} nested />
    }

    return (
        <Collapsible open={open} onOpenChange={setOpen} render={<SidebarMenuSubItem />}>
            <CollapsibleTrigger render={<SidebarMenuSubButton className="gap-1.5" render={<button type="button" />} />}>
                <ChevronRightIcon
                    className={cn(
                        'size-3! shrink-0 transition-transform duration-200 group-data-[collapsible=icon]:hidden',
                        open && 'rotate-90',
                    )}
                />
                <span className="text-sm">{menu.menu_name}</span>
            </CollapsibleTrigger>
            <CollapsibleContent>
                <SubMenuItems items={menu.children} pathname={pathname} />
            </CollapsibleContent>
        </Collapsible>
    )
}

function MenuItem({ menu, pathname }: { menu: DashboardRsMenu; pathname: string }) {
    const active = isMenuActive(menu, pathname)
    const [open, setOpen] = useState(active)

    useEffect(() => {
        if (active) {
            setOpen(true)
        }
    }, [active, pathname])

    const Icon = getMenuIcon(menu)

    if (menu.children.length === 0) {
        return <MenuLink menu={menu} active={active} />
    }

    return (
        <Collapsible open={open} onOpenChange={setOpen} render={<SidebarMenuItem />}>
            <CollapsibleTrigger render={<SidebarMenuButton tooltip={menu.menu_name} className="gap-1.5" />}>
                <ChevronRightIcon
                    className={cn(
                        'size-3! shrink-0 transition-transform duration-200 group-data-[collapsible=icon]:hidden',
                        open && 'rotate-90',
                    )}
                />
                <Icon className="size-3!" />
                <span className="text-sm">{menu.menu_name}</span>
            </CollapsibleTrigger>
            <CollapsibleContent>
                <SubMenuItems items={menu.children} pathname={pathname} />
            </CollapsibleContent>
        </Collapsible>
    )
}

export function NavMenu({ items }: { items: DashboardRsMenu[] }) {
    const { url } = usePage()
    const pathname = url.split('?')[0]

    return (
        <SidebarGroup>
            <SidebarGroupLabel>Daftar Halaman</SidebarGroupLabel>
            <SidebarGroupContent className="min-w-0 overflow-x-auto">
                {items.length === 0 ? (
                    <p className="px-2 py-1.5 text-xs text-muted-foreground">Menu belum tersedia.</p>
                ) : (
                    <SidebarMenu className="w-max min-w-full [&_[data-sidebar=menu-button]>span:last-child]:overflow-visible [&_[data-sidebar=menu-button]>span:last-child]:text-clip [&_[data-sidebar=menu-button]>span:last-child]:whitespace-nowrap [&_[data-sidebar=menu-sub-button]>span:last-child]:overflow-visible [&_[data-sidebar=menu-sub-button]>span:last-child]:text-clip [&_[data-sidebar=menu-sub-button]>span:last-child]:whitespace-nowrap">
                        {items.map((item) => (
                            <MenuItem key={item.menu_id} menu={item} pathname={pathname} />
                        ))}
                    </SidebarMenu>
                )}
            </SidebarGroupContent>
        </SidebarGroup>
    )
}

export function NavMenuSkeleton() {
    return (
        <SidebarGroup>
            <SidebarGroupLabel>Daftar Halaman</SidebarGroupLabel>
            <SidebarMenu>
                {Array.from({ length: 6 }).map((_, index) => (
                    <SidebarMenuItem key={index}>
                        <div className="flex h-7 items-center gap-1.5 rounded-md px-2">
                            <Skeleton className="size-3 rounded-md" />
                            <Skeleton className="h-3 flex-1" />
                        </div>
                    </SidebarMenuItem>
                ))}
            </SidebarMenu>
        </SidebarGroup>
    )
}
