import { Avatar, AvatarFallback, AvatarImage } from '~/components/ui/avatar'
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '~/components/ui/dropdown-menu'
import { SidebarMenu, SidebarMenuButton, SidebarMenuItem, useSidebar } from '~/components/ui/sidebar'
import { toast } from '~/components/ui/toast'
import { getErrorOnCatch, api } from '~/lib/axios'
import { ChevronsUpDownIcon, KeyRoundIcon, LogOutIcon } from 'lucide-react'
import { Link, useNavigate } from '~/lib/router'

function getInitials(name: string): string {
    return (
        name
            .split(' ')
            .filter(Boolean)
            .slice(0, 2)
            .map((part) => part[0])
            .join('')
            .toUpperCase() || 'U'
    )
}

export function NavUser({
    user,
}: {
    user: {
        name: string
        email: string
        avatar: string
    }
}) {
    const { isMobile } = useSidebar()
    const navigate = useNavigate()
    const initials = getInitials(user.name)

    async function handleLogout() {
        try {
            await api.post('/api/auth/logout')
        } catch (error) {
            toast.add({
                type: 'error',
                description: getErrorOnCatch(error).message,
            })
        } finally {
            navigate('/login')
        }
    }

    return (
        <SidebarMenu>
            <SidebarMenuItem>
                <DropdownMenu>
                    <DropdownMenuTrigger render={<SidebarMenuButton size="lg" className="aria-expanded:bg-muted" />}>
                        <Avatar>
                            {user.avatar ? <AvatarImage src={user.avatar} alt={user.name} /> : null}
                            <AvatarFallback>{initials}</AvatarFallback>
                        </Avatar>
                        <div className="grid flex-1 text-left text-[12px] leading-tight">
                            <span className="truncate text-[12px] font-medium text-sidebar-foreground">{user.name}</span>
                            <span className="truncate text-[12px] text-sidebar-foreground/80">{user.email}</span>
                        </div>
                        <ChevronsUpDownIcon className="ml-auto size-4 text-sidebar-foreground" />
                    </DropdownMenuTrigger>
                    <DropdownMenuContent
                        className="min-w-56 rounded-lg"
                        side={isMobile ? 'bottom' : 'right'}
                        align="end"
                        sideOffset={4}
                    >
                        <DropdownMenuGroup>
                            <DropdownMenuLabel className="p-0 font-normal">
                                <div className="flex items-center gap-2 px-1 py-1.5 text-left text-[12px]">
                                    <Avatar>
                                        {user.avatar ? <AvatarImage src={user.avatar} alt={user.name} /> : null}
                                        <AvatarFallback>{initials}</AvatarFallback>
                                    </Avatar>
                                    <div className="grid flex-1 text-left text-[12px] leading-tight">
                                        <span className="truncate text-[12px] font-medium text-popover-foreground">{user.name}</span>
                                        <span className="truncate text-[12px] text-muted-foreground">{user.email}</span>
                                    </div>
                                </div>
                            </DropdownMenuLabel>
                        </DropdownMenuGroup>
                        <DropdownMenuSeparator />
                        <DropdownMenuGroup>
                            <DropdownMenuItem render={<Link to="/ganti_password" />}>
                                <KeyRoundIcon className="text-popover-foreground" />
                                Ganti Password
                            </DropdownMenuItem>
                        </DropdownMenuGroup>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem variant="destructive" onClick={handleLogout}>
                            <LogOutIcon />
                            Keluar
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </SidebarMenuItem>
        </SidebarMenu>
    )
}
