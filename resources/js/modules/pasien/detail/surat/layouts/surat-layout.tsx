import { useEffect, type ReactNode } from "react";
import { useQueryParams } from "~/hooks/use-query-params";
import SuratLeftSide from "../components/surat-leftside";

function SuratLayout({ children }: { children: ReactNode }) {
    const { searchParams, setQueryParams } = useQueryParams();

    useEffect(() => {
        if (!searchParams.get("tab")) {
            setQueryParams({ tab: "surat_keterangan_sakit" }, { replace: true });
        }
    }, [searchParams, setQueryParams]);

    return (
        <div className="grid h-full min-h-0 grid-cols-[260px_minmax(0,1fr)] gap-x-3">
            {/* Sidebar */}
            <SuratLeftSide />

            {/* Main Content */}
            {children}
        </div>
    );
}

export default SuratLayout;
