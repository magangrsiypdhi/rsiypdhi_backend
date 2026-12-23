import { router, usePage } from "@inertiajs/react";
import { format, parseISO } from "date-fns";
import { id as idLocale } from "date-fns/locale";
import DatePicker from "~/components/ui/date-picker";
import type { Dokter, UserAuth } from "~/lib/types";
import type { Pasien } from "../components/tables/types";
import { DataTable } from "../components/tables/table";
import { PasienHeader } from "./pasien-header";
import { PerawatFilter } from "./perawat-filter";

type PasienListFilters = {
    dokter_id: string;
    poli_id: string;
    tanggal: string;
    status_periksa: string;
    search: string;
    page: number;
    per_page: number;
};

type PasienListPageProps = {
    auth: {
        user: UserAuth;
    };
    filters: PasienListFilters;
    selectedDokter?: (Dokter & { poliklinik?: { name?: string } }) | null;
    patients: {
        data: Pasien[];
        meta?: {
            page?: number;
            per_page?: number;
            total?: number;
            last_page?: number;
        };
    };
};

function formatTanggalKunjungan(tanggal?: string): string {
    if (!tanggal) return "-";
    try {
        return format(parseISO(tanggal), "dd MMM yyyy", { locale: idLocale });
    } catch {
        return tanggal;
    }
}

function ListPasienPage() {
    const { props } = usePage<PasienListPageProps>();
    const userAuth = props.auth.user;
    const { filters, patients, selectedDokter } = props;
    const isPerawat = userAuth.groups
        .map((group) => group.id)
        .includes("perawat");

    function handleDateChange(date: string) {
        router.get(
            "/dashboard/pasien/list",
            {
                ...filters,
                tanggal: date,
                page: 1,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                only: ["patients", "filters", "dokters"],
            },
        );
    }

    return (
        <div className="flex min-h-0 w-full flex-1 flex-col gap-3 p-3">
            {isPerawat && (
                <>
                    <PerawatFilter filters={filters} />
                    {(filters.dokter_id || filters.poli_id) && (
                        <>
                            <PasienHeader
                                dokter={
                                    userAuth.dokter?.name ||
                                    selectedDokter?.name
                                }
                                poliklinik={
                                    userAuth.poliklinik?.name ||
                                    selectedDokter?.poliklinik?.name ||
                                    selectedDokter?.name
                                }
                                tanggalKunjungan={formatTanggalKunjungan(
                                    filters.tanggal,
                                )}
                                expStr={
                                    userAuth.dokter?.exp_str ||
                                    selectedDokter?.exp_str
                                }
                                expSip={
                                    userAuth.dokter?.exp_sip ||
                                    selectedDokter?.exp_sip
                                }
                            />
                            <DataTable patients={patients} filters={filters} />
                        </>
                    )}
                </>
            )}

            {!isPerawat && (
                <>
                    <div className="flex items-center gap-2">
                        <DatePicker
                            value={filters.tanggal}
                            onChange={handleDateChange}
                            className="w-40"
                        />
                    </div>

                    <PasienHeader
                        dokter={userAuth.dokter?.name}
                        poliklinik={userAuth.poliklinik?.name}
                        tanggalKunjungan={formatTanggalKunjungan(
                            filters.tanggal,
                        )}
                        expStr={userAuth.dokter?.exp_str}
                        expSip={userAuth.dokter?.exp_sip}
                    />
                    <DataTable patients={patients} filters={filters} />
                </>
            )}
        </div>
    );
}

export default ListPasienPage;
