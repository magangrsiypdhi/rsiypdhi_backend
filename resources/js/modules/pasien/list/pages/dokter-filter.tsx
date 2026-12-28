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
    poli_id?: string | null;
    POLI_ID?: string | null;
    poli_name?: string | null;
    POLI_NAME?: string | null;
};

type PoliOption = {
    poliId: string;
    label: string;
};

type DokterFilterProps = {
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

export function DokterFilter({ filters }: DokterFilterProps) {
    const { props } = usePage<{ dokters?: DokterListItem[] }>();
    const [isLoading, setIsLoading] = useState(false);

    const seenPoliIds = new Set<string>();
    const options: PoliOption[] = [];

    for (const dokter of props.dokters ?? []) {
        const poliId = (dokter.POLI_ID ?? dokter.poli_id ?? "").trim();

        if (!poliId || seenPoliIds.has(poliId)) continue;

        const poliName = (dokter.POLI_NAME ?? dokter.poli_name ?? "").trim();

        seenPoliIds.add(poliId);
        options.push({ poliId, label: poliName || poliId });
    }

    const selectedOption =
        options.find((item) => item.poliId === filters.poli_id) ?? null;

    console.log(props.dokters);

    function handleTanggalChange(date: string) {
        router.get(
            "/dashboard/rawat_jalan/pasien/list",
            {
                tanggal: date,
                dokter_id: filters.dokter_id,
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

    function handlePoliChange(selectedPoli: PoliOption | null) {
        router.get(
            "/dashboard/rawat_jalan/pasien/list",
            {
                tanggal: filters.tanggal,
                dokter_id: filters.dokter_id,
                poli_id: selectedPoli?.poliId ?? "",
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
                    Anda login sebagai Dokter
                </p>
                <p className="text-xs text-muted-foreground">
                    Anda bisa memilih tanggal dan poli untuk menampilkan daftar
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
                    onValueChange={handlePoliChange}
                    itemToStringLabel={(item: PoliOption) => item.label}
                >
                    <ComboboxInput
                        placeholder={
                            isLoading ? "Memuat poli..." : "Pilih poli"
                        }
                        disabled={isLoading}
                        className="h-8 w-64 text-xs"
                    />
                    <ComboboxContent>
                        <ComboboxList>
                            {(item: PoliOption) => (
                                <ComboboxItem key={item.poliId} value={item}>
                                    <div className="flex flex-col">
                                        <span className="text-xs font-medium">
                                            {item.label}
                                        </span>
                                    </div>
                                </ComboboxItem>
                            )}
                        </ComboboxList>
                        <ComboboxEmpty>Tidak ada poli.</ComboboxEmpty>
                    </ComboboxContent>
                </Combobox>
            </div>
        </div>
    );
}
