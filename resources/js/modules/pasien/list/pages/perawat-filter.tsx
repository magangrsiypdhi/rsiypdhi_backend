import { router, usePage } from "@inertiajs/react";
import { useState } from "react";
import {
    Combobox,
    ComboboxContent,
    ComboboxEmpty,
    ComboboxInput,
    ComboboxItem,
    ComboboxList,
} from "~/components/ui/combobox";
import DatePicker from "~/components/ui/date-picker";

type DokterListItem = {
    dr_id?: string;
    name?: string;
    poli_id?: string | null;
    poli_name?: string | null;
};

type DokterOption = {
    dokterId: string;
    label: string;
    poliId: string;
    poliName: string;
};

type PerawatFilterProps = {
    filters: {
        dokter_id: string;
        poli_id: string;
        tanggal: string;
        status_periksa: string;
        search: string;
        page: number;
        per_page: number;
    };
};

export function PerawatFilter({ filters }: PerawatFilterProps) {
    const { props } = usePage<{ dokters?: DokterListItem[] }>();
    const [isLoading, setIsLoading] = useState(false);

    const options: DokterOption[] = (props.dokters ?? [])
        .map((dokter) => ({
            dokterId: dokter.dr_id ?? "",
            label: dokter.name ?? "",
            poliId: dokter.poli_id ?? "",
            poliName: dokter.poli_name ?? "",
        }))

        // _FILTER DOKTER YANG TIDAK MEMILIKI POLI_ID
        .filter((option) => option.poliId !== "");

    console.log(options);

    const selectedOption =
        options.find((item) => item.dokterId === filters.dokter_id) ?? null;

    function handleTanggalChange(date: string) {
        router.get(
            "/dashboard/pasien/list",
            {
                tanggal: date,
                status_periksa: filters.status_periksa,
                page: 1,
                per_page: filters.per_page,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                only: ["dokters", "patients", "filters", "selectedDokter"],
                onStart: () => setIsLoading(true),
                onFinish: () => setIsLoading(false),
            },
        );
    }

    function handleDokterChange(selectedDokter: DokterOption | null) {
        console.log({ selectedDokter });

        router.get(
            "/dashboard/pasien/list",
            {
                tanggal: filters.tanggal,
                dokter_id: selectedDokter?.dokterId ?? "",
                poli_id: selectedDokter?.poliId ?? "",
                status_periksa: filters.status_periksa,
                page: 1,
                per_page: filters.per_page,
                ...(filters.search ? { search: filters.search } : {}),
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                only: ["patients", "filters", "selectedDokter"],
                onStart: () => setIsLoading(true),
                onFinish: () => setIsLoading(false),
            },
        );
    }

    return (
        <div className="flex flex-col gap-3 rounded-lg border p-2">
            <div className="flex flex-col gap-0.5">
                <p className="text-sm font-semibold text-foreground">
                    Anda login sebagai Perawat
                </p>
                <p className="text-xs text-muted-foreground">
                    Mohon pilih tanggal dan dokter untuk menampilkan daftar
                    pasien.
                </p>
            </div>

            <div className="flex flex-wrap items-center gap-2">
                <DatePicker
                    value={filters.tanggal}
                    onChange={handleTanggalChange}
                    className="w-40"
                />

                <Combobox
                    items={options}
                    value={selectedOption}
                    onValueChange={handleDokterChange}
                    itemToStringLabel={(item: DokterOption) => item.label}
                >
                    <ComboboxInput
                        placeholder={
                            isLoading ? "Memuat dokter..." : "Pilih dokter"
                        }
                        disabled={isLoading}
                        className="h-8 w-64 text-xs"
                    />
                    <ComboboxContent>
                        <ComboboxList>
                            {(item: DokterOption) => (
                                <ComboboxItem key={item.dokterId} value={item}>
                                    <div className="flex flex-col">
                                        <span className="text-xs font-medium">
                                            {item.label}
                                        </span>
                                        <span className="text-[10px] text-muted-foreground">
                                            Poli: {item.poliName ?? "-"}
                                        </span>
                                    </div>
                                </ComboboxItem>
                            )}
                        </ComboboxList>
                        <ComboboxEmpty>Tidak ada dokter.</ComboboxEmpty>
                    </ComboboxContent>
                </Combobox>
            </div>
        </div>
    );
}
