import { usePage } from "@inertiajs/react";
import {
    ActivityIcon,
    ChartBarIcon,
    ClipboardCheckIcon,
    ClipboardListIcon,
    FileTextIcon,
    FlaskConicalIcon,
    FolderIcon,
    KeyRoundIcon,
    LayoutDashboardIcon,
    MoonIcon,
    PillIcon,
    Settings2Icon,
    StethoscopeIcon,
    SunIcon,
    type LucideIcon,
} from "lucide-react";
import { useMemo } from "react";
import { Link, useLocation } from "~/lib/router";
import { NavMain, type NavItem } from "~/components/shared/nav-main";
import { NavUser } from "~/components/shared/nav-user";
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarRail,
} from "~/components/ui/sidebar";
import { useTheme } from "~/hooks/use-theme";
import type { DashboardRsMenu, UserAuth } from "~/lib/types";

const iconByMenuPrefix: Record<string, LucideIcon> = {
    DASH: LayoutDashboardIcon,
    REG: ClipboardListIcon,
    APO: PillIcon,
    MED: StethoscopeIcon,
    PEN: FlaskConicalIcon,
    SYS: Settings2Icon,
    FRO: ChartBarIcon,
};

const iconByMenuImage: Record<string, LucideIcon> = {
    dashboard: LayoutDashboardIcon,
    registration: ClipboardListIcon,
    medical: StethoscopeIcon,
    laboratory: FlaskConicalIcon,
    settings: Settings2Icon,
    report: ChartBarIcon,
    assessment: ClipboardCheckIcon,
    vitals: ActivityIcon,
    surat: FileTextIcon,
};

function getMenuIcon(menu: DashboardRsMenu): LucideIcon {
    const prefix = Object.keys(iconByMenuPrefix).find((key) =>
        menu.menu_id.startsWith(key),
    );

    if (prefix) {
        return iconByMenuPrefix[prefix];
    }

    const image = String(menu.menu_image ?? "").toLowerCase();

    if (iconByMenuImage[image]) {
        return iconByMenuImage[image];
    }

    return menu.children.length > 0 ? FolderIcon : FileTextIcon;
}

function normalizeUrl(url: string | null | undefined): string | undefined {
    if (!url || url === "#") {
        return undefined;
    }

    return url;
}

/**
 * Menu urls may contain dynamic segments (e.g. `/dashboard/rawat_jalan/pasien/:p/rekam_medis`).
 * Those are matched as patterns so the menu still highlights on the real page.
 */
function matchesMenuUrl(url: string, pathname: string): boolean {
    if (url === "/") {
        return pathname === "/";
    }

    if (url.includes(":")) {
        const pattern = url
            .split("/")
            .map((segment) =>
                segment.startsWith(":")
                    ? "[^/]+"
                    : segment.replace(/[.*+?^${}()|[\]\\]/g, "\\$&"),
            )
            .join("/");

        return new RegExp(`^${pattern}(/.*)?$`).test(pathname);
    }

    return pathname === url || pathname.startsWith(`${url}/`);
}

/**
 * Only the menu whose own url matches the current pathname is active.
 * Parents must not inherit the active state from their children, otherwise the
 * active background stacks up along the whole branch.
 */
function isMenuActive(menu: DashboardRsMenu, pathname: string): boolean {
    const url = normalizeUrl(menu.menu_url);

    return !!url && matchesMenuUrl(url, pathname);
}

function mapMenuToNavItem(menu: DashboardRsMenu, pathname: string): NavItem {
    const Icon = getMenuIcon(menu);
    const url = normalizeUrl(menu.menu_url);

    return {
        id: menu.menu_id,
        title: menu.menu_name,
        // A url with dynamic segments cannot be visited directly: render it as a
        // plain (non-link) button that still highlights for the current page.
        url: url?.includes(":") ? undefined : url,
        icon: <Icon className="size-4 text-sidebar-foreground" />,
        isActive: isMenuActive(menu, pathname),
        items:
            menu.children.length > 0
                ? menu.children.map((child) =>
                      mapMenuToNavItem(child, pathname),
                  )
                : undefined,
    };
}

const secondaryItems = [
    {
        title: "Dashboard",
        url: "/dashboard",
        icon: (
            <LayoutDashboardIcon className="size-4 text-sidebar-foreground" />
        ),
    },
    {
        title: "Ganti Password",
        url: "/ganti_password",
        icon: <KeyRoundIcon className="size-4 text-sidebar-foreground" />,
    },
];

export function AppSidebar({ ...props }: React.ComponentProps<typeof Sidebar>) {
    const { pathname } = useLocation();
    const { isDark, toggleTheme } = useTheme();
    const { props: pageProps } = usePage<{
        auth?: { user?: UserAuth | null };
        menuItems?: DashboardRsMenu[];
    }>();

    const menuListData = pageProps.menuItems;
    const currentUser = pageProps.auth?.user;

    const navItems = useMemo(() => {
        if (!Array.isArray(menuListData)) return [];
        return menuListData.map((menu) => mapMenuToNavItem(menu, pathname));
    }, [menuListData, pathname]);

    const navUser = {
        name: currentUser?.user_name || currentUser?.username || "Pengguna",
        email: currentUser?.groups?.[0]?.name || "",
        avatar: "",
    };

    return (
        <Sidebar variant="inset" {...props}>
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            render={<Link to="/dashboard" />}
                        >
                            <div className="flex aspect-square size-8 items-center justify-center rounded-lg bg-muted text-sidebar-primary-foreground">
                                <img
                                    src="/rsiy-pdhi-logo-1.png"
                                    alt="Logo RSIY PDHI"
                                    className="size-6 object-contain"
                                />
                            </div>
                            <div className="grid flex-1 text-left text-xs leading-tight text-sidebar-foreground">
                                <span className="truncate font-semibold">
                                    RSIY PDHI
                                </span>
                                <span className="truncate text-2xs font-normal text-sidebar-foreground/75">
                                    SIMRS
                                </span>
                            </div>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>
            <SidebarContent>
                <NavMain items={navItems} />
                {/* <NavSecondary items={secondaryItems} className="mt-auto" /> */}
            </SidebarContent>

            <SidebarFooter>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            onClick={toggleTheme}
                            tooltip={isDark ? "Mode Terang" : "Mode Gelap"}
                        >
                            {isDark ? (
                                <SunIcon className="size-4 text-sidebar-foreground" />
                            ) : (
                                <MoonIcon className="size-4 text-sidebar-foreground" />
                            )}
                            <span className="text-xs font-medium text-sidebar-foreground">
                                {isDark ? "Mode Terang" : "Mode Gelap"}
                            </span>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
                <NavUser user={navUser} />
            </SidebarFooter>
            <SidebarRail />
        </Sidebar>
    );
}
