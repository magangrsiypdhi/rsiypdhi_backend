import { useEffect, type ReactNode } from "react";
import { useReduceQueryParams } from "~/lib/use-reduce-query-params";
import SuratLeftSide from "../components/surat-leftside";

function SuratLayout({ children }: { children: ReactNode }) {
    const { searchParams, setSearchParams } = useReduceQueryParams();

    useEffect(() => {
        setSearchParams((old) => ({
            ...Object.fromEntries(old),
            tab: "surat_keterangan_sakit",
        }));
    }, []);

    return (
        <div className="grid h-full min-h-0 grid-cols-[250px_minmax(0,1fr)] gap-x-3">
            {/* Sidebar */}
            <SuratLeftSide
                searchParams={searchParams}
                setSearchParams={setSearchParams}
            />

            {/* Main Content */}
            {children}
        </div>
    );
}

export default SuratLayout;
