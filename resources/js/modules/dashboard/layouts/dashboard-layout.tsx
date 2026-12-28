import { Fragment, type ReactNode } from "react";
import { Link, useLocation } from "~/lib/router";
import { AppSidebar } from "~/components/shared/app-sidebar";
import {
    Breadcrumb,
    BreadcrumbItem,
    BreadcrumbLink,
    BreadcrumbList,
    BreadcrumbPage,
    BreadcrumbSeparator,
} from "~/components/ui/breadcrumb";
import {
    SidebarInset,
    SidebarProvider,
    SidebarTrigger,
} from "~/components/ui/sidebar";
import { formatSegment } from "~/lib/utils";

export default function DashboardLayout({ children }: { children: ReactNode }) {
    const { pathname } = useLocation();
    const segments = pathname
        .split("/")
        .filter((path) => path !== "" && path !== "dashboard");

    return (
        <SidebarProvider defaultOpen={!false} className="h-svh overflow-hidden">
            <AppSidebar variant="inset" />

            <SidebarInset className="min-h-0 overflow-hidden shadow-none! border">
                <header className="flex h-8 shrink-0 items-center gap-2 border-b transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12">
                    <div className="flex items-center gap-2 px-4">
                        <SidebarTrigger className="-ml-1" />
                        <Breadcrumb>
                            <BreadcrumbList>
                                <BreadcrumbItem className="hidden md:block">
                                    <BreadcrumbLink
                                        className="text-[12.5px] tracking-tighter"
                                        render={<Link to="/dashboard" />}
                                    >
                                        Dashboard
                                    </BreadcrumbLink>
                                </BreadcrumbItem>

                                {segments.map((segment, index) => {
                                    const isLast =
                                        index === segments.length - 1;

                                    return (
                                        <Fragment key={`${segment}-${index}`}>
                                            <BreadcrumbSeparator className="hidden md:block" />
                                            <BreadcrumbItem
                                                className={
                                                    isLast
                                                        ? undefined
                                                        : "hidden md:block"
                                                }
                                            >
                                                {isLast ? (
                                                    <BreadcrumbPage className="text-[12.5px] tracking-tighter">
                                                        {formatSegment(segment)}
                                                    </BreadcrumbPage>
                                                ) : (
                                                    <BreadcrumbLink
                                                        className="text-[12.5px] tracking-tighter"
                                                        render={
                                                            <Link
                                                                to={`/dashboard/${segments.slice(0, index + 1).join("/")}`}
                                                            />
                                                        }
                                                    >
                                                        {formatSegment(segment)}
                                                    </BreadcrumbLink>
                                                )}
                                            </BreadcrumbItem>
                                        </Fragment>
                                    );
                                })}
                            </BreadcrumbList>
                        </Breadcrumb>
                    </div>
                </header>

                <main className="flex min-h-0 flex-1 flex-col">{children}</main>
            </SidebarInset>
        </SidebarProvider>
    );
}
