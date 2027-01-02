import { useEffect, type ReactNode } from "react";
import { useQueryParams } from "~/hooks/use-query-params";
import RekamMedisLeftside from "../components/rekam-medis-leftside";

function RekamMedisLayout({ children }: { children: ReactNode }) {
    const { searchParams, setQueryParams } = useQueryParams();

    useEffect(() => {
        if (!searchParams.get("tab")) {
            setQueryParams({ tab: "riwayat_kunjungan" }, { replace: true });
        }
    }, [searchParams, setQueryParams]);

    return (
        <div className="grid h-full min-h-0 grid-cols-[260px_minmax(0,1fr)] gap-x-3">
            <RekamMedisLeftside />
            {children}
        </div>
    );
}

export default RekamMedisLayout;
