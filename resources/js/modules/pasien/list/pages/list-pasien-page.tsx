import { usePage } from "@inertiajs/react";
import { format, parseISO } from "date-fns";
import { id as idLocale } from "date-fns/locale";
import { ClipboardListIcon } from "lucide-react";
import type { Dokter, UserAuth } from "~/lib/types";
import type { Pasien } from "../components/tables/types";
import { DataTable } from "../components/tables/table";
import { DokterFilter } from "./dokter-filter";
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
    selectedPoliName?: string | null;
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
    const { filters, patients, selectedDokter, selectedPoliName } = props;
    const isPerawat = userAuth.groups
        .map((group) => group.id)
        .includes("perawat");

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
                                    selectedPoliName ||
                                    selectedDokter?.poliklinik?.name ||
                                    userAuth.poliklinik?.name ||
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

                    {!filters.dokter_id && !filters.poli_id && (
                        <div className="flex flex-col items-center justify-center gap-2 rounded-lg border border-dashed px-6 py-12 text-center">
                            <ClipboardListIcon className="size-8 text-muted-foreground" />
                            <p className="text-sm font-medium text-foreground">
                                Belum ada pasien untuk ditampilkan
                            </p>
                            <p className="text-xs text-muted-foreground">
                                Pilih tanggal dan dokter terlebih dahulu pada
                                filter di atas.
                            </p>
                        </div>
                    )}
                </>
            )}

            {!isPerawat && (
                <>
                    <DokterFilter filters={filters} />

                    <PasienHeader
                        dokter={userAuth.dokter?.name || selectedDokter?.name}
                        poliklinik={
                            selectedPoliName ||
                            selectedDokter?.poliklinik?.name ||
                            userAuth.poliklinik?.name ||
                            filters.poli_id
                        }
                        tanggalKunjungan={formatTanggalKunjungan(
                            filters.tanggal,
                        )}
                        expStr={
                            userAuth.dokter?.exp_str || selectedDokter?.exp_str
                        }
                        expSip={
                            userAuth.dokter?.exp_sip || selectedDokter?.exp_sip
                        }
                    />
                    <DataTable patients={patients} filters={filters} />
                </>
            )}
        </div>
    );
}

export default ListPasienPage;
