import { useEffect, type ReactNode } from "react";
import { useReduceQueryParams } from "~/lib/use-reduce-query-params";
import RekamMedisLeftside from "../components/rekam-medis-leftside";

function RekamMedisLayout({ children }: { children: ReactNode }) {
    const { searchParams, setSearchParams } = useReduceQueryParams();

    useEffect(() => {
        setSearchParams((old) => ({
            ...Object.fromEntries(old),
            tab: "riwayat_kunjungan",
        }));
    }, []);

    return (
        <div className="grid h-full min-h-0 grid-cols-[250px_minmax(0,1fr)] gap-x-3">
            <RekamMedisLeftside
                searchParams={searchParams}
                setSearchParams={setSearchParams}
            />
            {children}
        </div>
    );
}

export default RekamMedisLayout;
