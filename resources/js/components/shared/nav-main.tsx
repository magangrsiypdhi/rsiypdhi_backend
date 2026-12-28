import { ChevronRightIcon } from 'lucide-react'
import * as React from 'react'
import { Link } from '~/lib/router'
import { cn } from '~/lib/utils'
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '~/components/ui/collapsible'
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
} from '~/components/ui/sidebar'

export type NavItem = {
    id?: string
    title: string
    url?: string
    icon?: React.ReactNode
    isActive?: boolean
    items?: NavItem[]
}

function getItemKey(item: NavItem): string {
    return item.id ?? item.title
}

function hasChildren(item: NavItem): item is NavItem & { items: NavItem[] } {
    return !!item.items && item.items.length > 0
}

function renderMenuLink(url?: string) {
    if (!url || url === '#') {
        return <button type="button" />
    }

    if (url.startsWith('http')) {
        return <a href={url} target="_blank" rel="noreferrer" />
    }

    return <Link to={url} />
}

type NavTreeItemProps = {
    item: NavItem
    depth: number
}

/**
 * Recursively render a menu item and all of its descendants.
 *
 * Every item that has children owns its own Collapsible state, so any depth
 * of the sidebar tree can collapse and expand independently.
 */
function NavTreeItem({ item, depth }: NavTreeItemProps) {
    const isActive = item.isActive ?? false
    const [open, setOpen] = React.useState(isActive)

    React.useEffect(() => {
        setOpen(isActive)
    }, [isActive])

    if (!hasChildren(item)) {
        if (depth === 0) {
            return (
                <SidebarMenuItem>
                    <SidebarMenuButton isActive={isActive} tooltip={item.title} render={renderMenuLink(item.url)}>
                        {item.icon}
                        <span className="text-[13.5px] tracking-tighter text-sidebar-foreground">{item.title}</span>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            )
        }

        return (
            <SidebarMenuSubItem>
                <SidebarMenuSubButton isActive={isActive} render={renderMenuLink(item.url)}>
                    <span className="text-[13.5px] tracking-tighter text-foreground">{item.title}</span>
                </SidebarMenuSubButton>
            </SidebarMenuSubItem>
        )
    }

    const triggerContent = (
        <>
            {depth === 0 ? item.icon : null}
            <span className="text-[13.5px] tracking-tighter text-sidebar-foreground">{item.title}</span>
            <ChevronRightIcon
                className={cn(
                    'ml-auto size-4 shrink-0 text-sidebar-foreground transition-transform duration-200',
                    open && 'rotate-90',
                )}
            />
        </>
    )

    const children = item.items.map((child) => <NavTreeItem key={getItemKey(child)} item={child} depth={depth + 1} />)

    if (depth === 0) {
        return (
            <Collapsible open={open} onOpenChange={setOpen} className="group/collapsible" render={<SidebarMenuItem />}>
                <CollapsibleTrigger render={<SidebarMenuButton isActive={isActive} tooltip={item.title} />}>
                    {triggerContent}
                </CollapsibleTrigger>
                <CollapsibleContent>
                    <SidebarMenuSub>{children}</SidebarMenuSub>
                </CollapsibleContent>
            </Collapsible>
        )
    }

    return (
        <Collapsible open={open} onOpenChange={setOpen} className="group/collapsible" render={<SidebarMenuSubItem />}>
            <CollapsibleTrigger render={<SidebarMenuSubButton isActive={isActive} render={<button type="button" />} />}>
                {triggerContent}
            </CollapsibleTrigger>
            <CollapsibleContent>
                <SidebarMenuSub>{children}</SidebarMenuSub>
            </CollapsibleContent>
        </Collapsible>
    )
}

export function NavMain({ items }: { items: NavItem[] }) {
    return (
        <SidebarGroup>
            <SidebarGroupLabel className="text-[13.5px] tracking-tighter text-sidebar-foreground/60">Menu Utama</SidebarGroupLabel>
            <SidebarMenu>
                {items.map((item) => (
                    <NavTreeItem key={getItemKey(item)} item={item} depth={0} />
                ))}
            </SidebarMenu>
        </SidebarGroup>
    )
}
