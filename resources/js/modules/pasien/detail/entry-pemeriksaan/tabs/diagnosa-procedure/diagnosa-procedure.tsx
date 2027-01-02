import { router, usePage } from "@inertiajs/react";
import { useEffect, useState } from "react";
import { useParams, useSearchParams } from "~/lib/router";
import { Badge } from "~/components/ui/badge";
import { Button } from "~/components/ui/button";
import {
    Card,
    CardAction,
    CardContent,
    CardHeader,
    CardTitle,
} from "~/components/ui/card";
import { Input } from "~/components/ui/input";
import { Label } from "~/components/ui/label";
import { RadioGroup, RadioGroupItem } from "~/components/ui/radio-group";
import { Separator } from "~/components/ui/separator";
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from "~/components/ui/table";
import { toast } from "~/components/ui/toast";
import type { UserAuth } from "~/lib/types";
import { HARDCODED_PEMERIKSAAN_STATE } from "../persistance/mock-data";
import type {
    DiagnosaJenis,
    GetDiagnosaResponse,
    GetProsedurResponse,
    StatusKasusKey,
} from "./types";

interface MasterDiagnosaItem {
    kode_icd10: string;
    nama: string;
    note?: string;
}

interface MasterProsedurItem {
    kode_icd9: string;
    nama: string;
    note?: string;
}

function formatNowDateTime() {
    const now = new Date();
    const pad = (n: number) => String(n).padStart(2, "0");
    return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
}

export default function DiagnosaProsedur() {
    const { searchParams } = useQueryParams();
    const { props } = usePage<{
        auth: { user: UserAuth };
        pasien_id?: string;
        trx_id?: string;
        banner?: { visit?: { poli_id?: string } } | null;
        diagnosa?: GetDiagnosaResponse;
        prosedur?: GetProsedurResponse;
    }>();

    const poliId =
        props.banner?.visit?.poli_id ?? HARDCODED_PEMERIKSAAN_STATE.poliId;
    const isPoliRehab = ["PO10", "PO17", "PO23", "PO19"].includes(poliId);

    const pasienId = props.pasien_id ?? "";
    const trxId = searchParams.get("trx_id") ?? props.trx_id ?? "";
    const drId = props.auth.user.dr_id ?? props.auth.user.user_id;
    const userId = props.auth.user.user_id;

    // Form state Diagnosa
    const [namaDiagnosa, setNamaDiagnosa] = useState("");
    const [selectedKodeIcd10, setSelectedKodeIcd10] = useState<string | null>(
        null,
    );
    const [jenisDiagnosa, setJenisDiagnosa] = useState<DiagnosaJenis>("primer");
    const [isAddingDiagnosa, setIsAddingDiagnosa] = useState(false);
    const [isUpdatingKasus, setIsUpdatingKasus] = useState(false);
    const [deletingDiagnosa, setDeletingDiagnosa] = useState<string | null>(
        null,
    );

    // Search state Diagnosa
    const [dxSuggestions, setDxSuggestions] = useState<MasterDiagnosaItem[]>(
        [],
    );
    const [isSearchingDx, setIsSearchingDx] = useState(false);
    const [showDxDropdown, setShowDxDropdown] = useState(false);

    // Form state Prosedur
    const [namaProsedur, setNamaProsedur] = useState("");
    const [selectedKodeIcd9, setSelectedKodeIcd9] = useState<string | null>(
        null,
    );
    const [isAddingProsedur, setIsAddingProsedur] = useState(false);
    const [deletingProsedurId, setDeletingProsedurId] = useState<number | null>(
        null,
    );

    // Search state Prosedur
    const [procSuggestions, setProcSuggestions] = useState<
        MasterProsedurItem[]
    >([]);
    const [isSearchingProc, setIsSearchingProc] = useState(false);
    const [showProcDropdown, setShowProcDropdown] = useState(false);

    const diagnosaList = props.diagnosa?.items ?? [];
    const prosedurList = props.prosedur?.items ?? [];
    const statusKasusKey: StatusKasusKey =
        props.diagnosa?.status_kasus_key ?? "baru";
    const statusKasusValue = props.diagnosa?.status_kasus ?? 0;

    // Debounce search Diagnosa (ICD 10)
    useEffect(() => {
        const keyword = namaDiagnosa.trim();
        if (keyword.length < 2 || !showDxDropdown) {
            setDxSuggestions([]);
            return;
        }

        const controller = new AbortController();
        const timer = setTimeout(async () => {
            setIsSearchingDx(true);
            try {
                const url = `/api/rawat_jalan/pasien/${encodeURIComponent(pasienId)}/entry_pemeriksaan/diagnosa/master?q=${encodeURIComponent(keyword)}`;
                const res = await fetch(url, { signal: controller.signal });
                if (!res.ok) return;
                const json = await res.json();
                const items = json?.data?.items ?? json?.items ?? [];
                setDxSuggestions(Array.isArray(items) ? items : []);
            } catch {
                // Abaikan jika request dibatalkan
            } finally {
                setIsSearchingDx(false);
            }
        }, 300);

        return () => {
            clearTimeout(timer);
            controller.abort();
        };
    }, [namaDiagnosa, pasienId, showDxDropdown]);

    // Debounce search Prosedur (ICD 9)
    useEffect(() => {
        const keyword = namaProsedur.trim();
        if (keyword.length < 2 || !showProcDropdown) {
            setProcSuggestions([]);
            return;
        }

        const controller = new AbortController();
        const timer = setTimeout(async () => {
            setIsSearchingProc(true);
            try {
                const url = `/api/rawat_jalan/pasien/${encodeURIComponent(pasienId)}/entry_pemeriksaan/prosedur/master?q=${encodeURIComponent(keyword)}`;
                const res = await fetch(url, { signal: controller.signal });
                if (!res.ok) return;
                const json = await res.json();
                const items = json?.data?.items ?? json?.items ?? [];
                setProcSuggestions(Array.isArray(items) ? items : []);
            } catch {
                // Abaikan jika request dibatalkan
            } finally {
                setIsSearchingProc(false);
            }
        }, 300);

        return () => {
            clearTimeout(timer);
            controller.abort();
        };
    }, [namaProsedur, pasienId, showProcDropdown]);

    const handleChangeStatusKasus = (value: string) => {
        const nextStatus = value === "lama" ? 1 : 0;
        router.post(
            `/dashboard/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/diagnosa/kasus`,
            {
                trx_id: trxId,
                status_kasus: nextStatus,
            },
            {
                preserveScroll: true,
                preserveState: true,
                only: ["diagnosa", "flash"],
                onStart: () => setIsUpdatingKasus(true),
                onFinish: () => setIsUpdatingKasus(false),
                onSuccess: () => {
                    toast.add({
                        type: "success",
                        description: "Status kasus berhasil diperbarui",
                    });
                },
                onError: () => {
                    toast.add({
                        type: "error",
                        description: "Gagal memperbarui status kasus",
                    });
                },
            },
        );
    };

    const handleAddDiagnosa = () => {
        if (!namaDiagnosa.trim()) {
            toast.add({
                type: "error",
                description: "Diagnosa atau kode ICD 10 wajib diisi",
            });
            return;
        }

        const psValue =
            jenisDiagnosa === "primer"
                ? 1
                : jenisDiagnosa === "sekunder"
                  ? 0
                  : 2;

        router.post(
            `/dashboard/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/diagnosa`,
            {
                trx_id: trxId,
                pasien_id: pasienId,
                dr_id: drId,
                user_id: userId,
                perawatan: "RJ",
                kode_icd10: selectedKodeIcd10 ?? undefined,
                diagnosa: namaDiagnosa.trim(),
                jenis: jenisDiagnosa,
                ps: psValue,
                status_kasus: statusKasusValue,
                note: "",
                dt_diagnosa: formatNowDateTime(),
            },
            {
                preserveScroll: true,
                preserveState: true,
                only: ["diagnosa", "flash"],
                onStart: () => setIsAddingDiagnosa(true),
                onFinish: () => setIsAddingDiagnosa(false),
                onSuccess: () => {
                    setNamaDiagnosa("");
                    setSelectedKodeIcd10(null);
                    setDxSuggestions([]);
                    setShowDxDropdown(false);
                    toast.add({
                        type: "success",
                        description: "Berhasil menambahkan diagnosa",
                    });
                },
                onError: () => {
                    toast.add({
                        type: "error",
                        description: "Gagal menambahkan diagnosa",
                    });
                },
            },
        );
    };

    const handleDeleteDiagnosa = (diagnosa: string) => {
        router.post(
            `/dashboard/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/diagnosa/delete`,
            {
                trx_id: trxId,
                diagnosa,
            },
            {
                preserveScroll: true,
                preserveState: true,
                only: ["diagnosa", "flash"],
                onStart: () => setDeletingDiagnosa(diagnosa),
                onFinish: () => setDeletingDiagnosa(null),
                onSuccess: () => {
                    toast.add({
                        type: "success",
                        description: "Berhasil menghapus diagnosa",
                    });
                },
                onError: () => {
                    toast.add({
                        type: "error",
                        description: "Gagal menghapus diagnosa",
                    });
                },
            },
        );
    };

    const handleAddProsedur = () => {
        if (!namaProsedur.trim()) {
            toast.add({
                type: "error",
                description: "Prosedur atau kode ICD 9 wajib diisi",
            });
            return;
        }

        router.post(
            `/dashboard/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/prosedur`,
            {
                trx_id: trxId,
                dr_id: drId,
                kode_icd9: selectedKodeIcd9 ?? undefined,
                nama: namaProsedur.trim(),
            },
            {
                preserveScroll: true,
                preserveState: true,
                only: ["prosedur", "flash"],
                onStart: () => setIsAddingProsedur(true),
                onFinish: () => setIsAddingProsedur(false),
                onSuccess: () => {
                    setNamaProsedur("");
                    setSelectedKodeIcd9(null);
                    setProcSuggestions([]);
                    setShowProcDropdown(false);
                    toast.add({
                        type: "success",
                        description: "Berhasil menambahkan prosedur",
                    });
                },
                onError: () => {
                    toast.add({
                        type: "error",
                        description: "Gagal menambahkan prosedur",
                    });
                },
            },
        );
    };

    const handleDeleteProsedur = (id: number) => {
        router.post(
            `/dashboard/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/prosedur/delete`,
            {
                trx_id: trxId,
                id,
            },
            {
                preserveScroll: true,
                preserveState: true,
                only: ["prosedur", "flash"],
                onStart: () => setDeletingProsedurId(id),
                onFinish: () => setDeletingProsedurId(null),
                onSuccess: () => {
                    toast.add({
                        type: "success",
                        description: "Berhasil menghapus prosedur",
                    });
                },
                onError: () => {
                    toast.add({
                        type: "error",
                        description: "Gagal menghapus prosedur",
                    });
                },
            },
        );
    };

    return (
        <div className="space-y-3 p-px text-xs">
            <Card size="sm">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0">
                    <CardTitle className="flex items-center gap-2">
                        <span>Assesment / Diagnosa (ICD 10)</span>
                    </CardTitle>
                    <CardAction className="flex items-center gap-2">
                        <Badge
                            variant="outline"
                            className="font-mono text-2xs text-primary"
                        >
                            {diagnosaList.length} Diagnosa
                        </Badge>
                        <Badge
                            variant="outline"
                            className="font-mono text-2xs text-primary"
                        >
                            SOAP · A
                        </Badge>
                    </CardAction>
                </CardHeader>

                <Separator />

                <CardContent className="space-y-3">
                    <div className="grid grid-cols-1 gap-2.5 md:grid-cols-12">
                        <div className="relative flex flex-col gap-1 md:col-span-7">
                            <div className="flex items-center justify-between gap-2">
                                <Label
                                    htmlFor="dx-nama"
                                    className="shrink-0 text-xs font-medium"
                                >
                                    Nama Diagnosa / Kode ICD 10
                                </Label>
                                <RadioGroup
                                    value={statusKasusKey}
                                    disabled={isUpdatingKasus}
                                    onValueChange={(value) =>
                                        void handleChangeStatusKasus(value)
                                    }
                                    className="flex items-center gap-3"
                                >
                                    <div className="flex items-center gap-1.5">
                                        <RadioGroupItem
                                            value="baru"
                                            id="status-kasus-baru"
                                            className="size-3"
                                        />
                                        <Label
                                            htmlFor="status-kasus-baru"
                                            className="cursor-pointer text-2xs font-normal"
                                        >
                                            Kasus Baru
                                        </Label>
                                    </div>
                                    <div className="flex items-center gap-1.5">
                                        <RadioGroupItem
                                            value="lama"
                                            id="status-kasus-lama"
                                            className="size-3"
                                        />
                                        <Label
                                            htmlFor="status-kasus-lama"
                                            className="cursor-pointer text-2xs font-normal"
                                        >
                                            Kasus Lama
                                        </Label>
                                    </div>
                                </RadioGroup>
                            </div>
                            <Input
                                id="dx-nama"
                                value={namaDiagnosa}
                                autoComplete="off"
                                onChange={(e) => {
                                    setNamaDiagnosa(e.target.value);
                                    setSelectedKodeIcd10(null);
                                    setShowDxDropdown(true);
                                }}
                                onFocus={() => {
                                    if (namaDiagnosa.trim().length >= 2) {
                                        setShowDxDropdown(true);
                                    }
                                }}
                                onBlur={() => {
                                    setTimeout(
                                        () => setShowDxDropdown(false),
                                        150,
                                    );
                                }}
                                onKeyDown={(e) => {
                                    if (e.key === "Enter") {
                                        e.preventDefault();
                                        void handleAddDiagnosa();
                                    }
                                }}
                                placeholder="Ketik nama penyakit atau kode ICD 10 (misal J06.9)..."
                                className="h-8 text-xs"
                            />
                            {showDxDropdown &&
                                namaDiagnosa.trim().length >= 2 && (
                                    <div className="absolute top-full left-0 z-50 mt-1 max-h-52 w-full overflow-y-auto rounded-md border bg-popover p-1 shadow-md">
                                        {isSearchingDx ? (
                                            <div className="px-2.5 py-2 text-2xs text-muted-foreground">
                                                Mencari diagnosa...
                                            </div>
                                        ) : dxSuggestions.length > 0 ? (
                                            dxSuggestions.map((item) => (
                                                <button
                                                    key={`${item.kode_icd10}-${item.nama}`}
                                                    type="button"
                                                    onMouseDown={(e) => {
                                                        e.preventDefault();
                                                        setNamaDiagnosa(
                                                            item.nama,
                                                        );
                                                        setSelectedKodeIcd10(
                                                            item.kode_icd10,
                                                        );
                                                        setShowDxDropdown(
                                                            false,
                                                        );
                                                    }}
                                                    className="flex w-full items-center gap-2 rounded px-2.5 py-1.5 text-left text-xs hover:bg-accent hover:text-accent-foreground"
                                                >
                                                    <span className="shrink-0 font-mono text-2xs font-semibold text-primary">
                                                        {item.kode_icd10}
                                                    </span>
                                                    <span className="truncate">
                                                        {item.nama}
                                                    </span>
                                                </button>
                                            ))
                                        ) : (
                                            <div className="px-2.5 py-2 text-2xs text-muted-foreground">
                                                Tidak ditemukan di master. Tekan
                                                Diagnosa untuk simpan manual.
                                            </div>
                                        )}
                                    </div>
                                )}
                        </div>

                        <div className="flex flex-col gap-1 md:col-span-3">
                            <Label className="text-xs font-medium">Jenis</Label>
                            <RadioGroup
                                value={jenisDiagnosa}
                                onValueChange={(value) => {
                                    if (
                                        value === "primer" ||
                                        value === "sekunder" ||
                                        value === "banding"
                                    ) {
                                        setJenisDiagnosa(value);
                                    }
                                }}
                                className="flex h-8 flex-wrap items-center gap-x-2.5 gap-y-1"
                            >
                                <div className="flex items-center gap-1">
                                    <RadioGroupItem
                                        value="primer"
                                        id="jenis-diagnosa-primer"
                                        className="size-3"
                                    />
                                    <Label
                                        htmlFor="jenis-diagnosa-primer"
                                        className="cursor-pointer text-2xs font-normal"
                                    >
                                        Primer
                                    </Label>
                                </div>
                                <div className="flex items-center gap-1">
                                    <RadioGroupItem
                                        value="sekunder"
                                        id="jenis-diagnosa-sekunder"
                                        className="size-3"
                                    />
                                    <Label
                                        htmlFor="jenis-diagnosa-sekunder"
                                        className="cursor-pointer text-2xs font-normal"
                                    >
                                        Sekunder
                                    </Label>
                                </div>
                                <div className="flex items-center gap-1">
                                    <RadioGroupItem
                                        value="banding"
                                        id="jenis-diagnosa-banding"
                                        className="size-3"
                                    />
                                    <Label
                                        htmlFor="jenis-diagnosa-banding"
                                        className="cursor-pointer text-2xs font-normal"
                                    >
                                        {isPoliRehab ? "Fungsi" : "Banding"}
                                    </Label>
                                </div>
                            </RadioGroup>
                        </div>

                        <div className="flex items-end md:col-span-2">
                            <Button
                                type="button"
                                size="xs"
                                disabled={isAddingDiagnosa}
                                onClick={() => void handleAddDiagnosa()}
                                className="h-8 w-full gap-1 bg-primary text-xs font-medium text-primary-foreground hover:bg-primary/90"
                            >
                                <span>
                                    {isAddingDiagnosa
                                        ? "Menyimpan..."
                                        : "Diagnosa"}
                                </span>
                            </Button>
                        </div>
                    </div>

                    <div className="overflow-hidden rounded-md border">
                        <Table>
                            <TableHeader className="bg-muted/40">
                                <TableRow className="hover:bg-transparent">
                                    <TableHead className="h-8 w-24 px-2.5 text-xs font-semibold">
                                        Jenis
                                    </TableHead>
                                    <TableHead className="h-8 w-24 px-2.5 text-xs font-semibold">
                                        ICD 10
                                    </TableHead>
                                    <TableHead className="h-8 px-2.5 text-xs font-semibold">
                                        Diagnosa
                                    </TableHead>
                                    {diagnosaList.length > 0 && (
                                        <TableHead className="h-8 w-12 px-2 text-center text-xs font-semibold">
                                            Aksi
                                        </TableHead>
                                    )}
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {diagnosaList.length > 0 ? (
                                    diagnosaList.map((dx) => (
                                        <TableRow
                                            key={`${dx.seq_no}-${dx.diagnosa}`}
                                        >
                                            <TableCell className="px-2.5 py-1.5">
                                                <Badge
                                                    variant={
                                                        dx.jenis === "primer"
                                                            ? "default"
                                                            : "secondary"
                                                    }
                                                    className={
                                                        dx.jenis === "primer"
                                                            ? "bg-primary text-2xs"
                                                            : "text-2xs"
                                                    }
                                                >
                                                    {dx.jenis_label}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="px-2.5 py-1.5 font-mono text-xs">
                                                {dx.icd10}
                                            </TableCell>
                                            <TableCell className="px-2.5 py-1.5 text-xs font-medium">
                                                {dx.diagnosa}
                                            </TableCell>
                                            <TableCell className="px-2 py-1.5 text-center">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="xs"
                                                    disabled={
                                                        deletingDiagnosa ===
                                                        dx.diagnosa
                                                    }
                                                    onClick={() =>
                                                        void handleDeleteDiagnosa(
                                                            dx.diagnosa,
                                                        )
                                                    }
                                                    aria-label={`Hapus diagnosa ${dx.diagnosa}`}
                                                    className="text-destructive hover:bg-destructive/10 hover:text-destructive"
                                                >
                                                    Hapus
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                ) : (
                                    <TableRow className="hover:bg-transparent">
                                        <TableCell
                                            colSpan={3}
                                            className="h-16 text-center text-xs text-muted-foreground"
                                        >
                                            Belum ada diagnosa diinput.
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                    </div>
                </CardContent>
            </Card>

            <Card size="sm">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0">
                    <CardTitle className="flex items-center gap-2">
                        <span>
                            {isPoliRehab
                                ? "Tata Laksana KFR (ICD 9 CM)"
                                : "Prosedur Medis (ICD 9 CM)"}
                        </span>
                    </CardTitle>
                    <CardAction>
                        <Badge
                            variant="outline"
                            className="font-mono text-2xs text-primary"
                        >
                            {prosedurList.length} Prosedur
                        </Badge>
                    </CardAction>
                </CardHeader>

                <Separator />

                <CardContent className="space-y-3">
                    <div className="grid grid-cols-1 gap-2.5 md:grid-cols-12">
                        <div className="relative flex flex-col gap-1 md:col-span-10">
                            <Label
                                htmlFor="proc-nama"
                                className="text-xs font-medium"
                            >
                                Nama Prosedur / Kode ICD 9
                            </Label>
                            <Input
                                id="proc-nama"
                                value={namaProsedur}
                                autoComplete="off"
                                onChange={(e) => {
                                    setNamaProsedur(e.target.value);
                                    setSelectedKodeIcd9(null);
                                    setShowProcDropdown(true);
                                }}
                                onFocus={() => {
                                    if (namaProsedur.trim().length >= 2) {
                                        setShowProcDropdown(true);
                                    }
                                }}
                                onBlur={() => {
                                    setTimeout(
                                        () => setShowProcDropdown(false),
                                        150,
                                    );
                                }}
                                onKeyDown={(e) => {
                                    if (e.key === "Enter") {
                                        e.preventDefault();
                                        void handleAddProsedur();
                                    }
                                }}
                                placeholder="Ketik nama prosedur atau kode ICD 9 CM (misal 89.03)..."
                                className="h-8 text-xs"
                            />
                            {showProcDropdown &&
                                namaProsedur.trim().length >= 2 && (
                                    <div className="absolute top-full left-0 z-50 mt-1 max-h-52 w-full overflow-y-auto rounded-md border bg-popover p-1 shadow-md">
                                        {isSearchingProc ? (
                                            <div className="px-2.5 py-2 text-2xs text-muted-foreground">
                                                Mencari prosedur...
                                            </div>
                                        ) : procSuggestions.length > 0 ? (
                                            procSuggestions.map((item) => (
                                                <button
                                                    key={`${item.kode_icd9}-${item.nama}`}
                                                    type="button"
                                                    onMouseDown={(e) => {
                                                        e.preventDefault();
                                                        setNamaProsedur(
                                                            item.nama,
                                                        );
                                                        setSelectedKodeIcd9(
                                                            item.kode_icd9,
                                                        );
                                                        setShowProcDropdown(
                                                            false,
                                                        );
                                                    }}
                                                    className="flex w-full items-center gap-2 rounded px-2.5 py-1.5 text-left text-xs hover:bg-accent hover:text-accent-foreground"
                                                >
                                                    <span className="shrink-0 font-mono text-2xs font-semibold text-primary">
                                                        {item.kode_icd9}
                                                    </span>
                                                    <span className="truncate">
                                                        {item.nama}
                                                    </span>
                                                </button>
                                            ))
                                        ) : (
                                            <div className="px-2.5 py-2 text-2xs text-muted-foreground">
                                                Tidak ditemukan di master. Tekan
                                                Prosedur untuk simpan manual.
                                            </div>
                                        )}
                                    </div>
                                )}
                        </div>

                        <div className="flex items-end md:col-span-2">
                            <Button
                                type="button"
                                size="xs"
                                disabled={isAddingProsedur}
                                onClick={() => void handleAddProsedur()}
                                className="h-8 w-full gap-1 bg-primary text-xs font-medium text-primary-foreground hover:bg-primary/90"
                            >
                                <span>
                                    {isAddingProsedur
                                        ? "Menyimpan..."
                                        : "Prosedur"}
                                </span>
                            </Button>
                        </div>
                    </div>

                    <div className="overflow-hidden rounded-md border">
                        <Table>
                            <TableHeader className="bg-muted/40">
                                <TableRow className="hover:bg-transparent">
                                    <TableHead className="h-8 w-24 px-2.5 text-xs font-semibold">
                                        ICD 9
                                    </TableHead>
                                    <TableHead className="h-8 px-2.5 text-xs font-semibold">
                                        Prosedur
                                    </TableHead>
                                    {prosedurList.length > 0 && (
                                        <TableHead className="h-8 w-12 px-2 text-center text-xs font-semibold">
                                            Aksi
                                        </TableHead>
                                    )}
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {prosedurList.length > 0 ? (
                                    prosedurList.map((proc) => (
                                        <TableRow key={proc.id}>
                                            <TableCell className="px-2.5 py-1.5 font-mono text-xs">
                                                {proc.kode_icd9}
                                            </TableCell>
                                            <TableCell className="px-2.5 py-1.5 text-xs font-medium">
                                                {proc.nama}
                                            </TableCell>
                                            <TableCell className="px-2 py-1.5 text-center">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="xs"
                                                    disabled={
                                                        deletingProsedurId ===
                                                        proc.id
                                                    }
                                                    onClick={() =>
                                                        void handleDeleteProsedur(
                                                            proc.id,
                                                        )
                                                    }
                                                    aria-label={`Hapus prosedur ${proc.nama}`}
                                                    className="text-destructive hover:bg-destructive/10 hover:text-destructive"
                                                >
                                                    Hapus
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                ) : (
                                    <TableRow className="hover:bg-transparent">
                                        <TableCell
                                            colSpan={2}
                                            className="h-16 text-center text-xs text-muted-foreground"
                                        >
                                            Belum ada prosedur diinput.
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                    </div>
                </CardContent>
            </Card>
        </div>
    );
}
