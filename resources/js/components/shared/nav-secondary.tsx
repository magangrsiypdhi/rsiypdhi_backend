'use client'

import * as React from 'react'
import { Link } from '@inertiajs/react'
import {
    SidebarGroup,
    SidebarGroupContent,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '~/components/ui/sidebar'

export type NavSecondaryItem = {
    title: string
    url: string
    icon: React.ReactNode
}

function renderSecondaryLink(url: string) {
    if (url.startsWith('http')) {
        return <a href={url} target="_blank" rel="noreferrer" />
    }

    return <Link href={url} />
}

export function NavSecondary({
    items,
    ...props
}: {
    items: NavSecondaryItem[]
} & React.ComponentPropsWithoutRef<typeof SidebarGroup>) {
    return (
        <SidebarGroup {...props}>
            <SidebarGroupLabel className="text-2xs font-semibold uppercase tracking-wide text-muted-foreground">Pengaturan</SidebarGroupLabel>

            <SidebarGroupContent>
                <SidebarMenu>
                    {items.map((item) => (
                        <SidebarMenuItem key={item.title}>
                            <SidebarMenuButton size="sm" tooltip={item.title} render={renderSecondaryLink(item.url)}>
                                {item.icon}
                                <span className="text-xs font-medium text-foreground">{item.title}</span>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    ))}
                </SidebarMenu>
            </SidebarGroupContent>
        </SidebarGroup>
    )
}
