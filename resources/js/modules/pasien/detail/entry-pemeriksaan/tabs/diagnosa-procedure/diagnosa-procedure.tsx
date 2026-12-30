import { router, usePage } from "@inertiajs/react";
import { FileCheck2, Plus, Stethoscope, Trash2 } from "lucide-react";
import { useState } from "react";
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

function formatNowDateTime() {
    const now = new Date();
    const pad = (n: number) => String(n).padStart(2, "0");
    return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
}

export default function DiagnosaProsedur() {
    const { pasien_id } = useParams();
    const [s] = useSearchParams();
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

    const pasienId = props.pasien_id ?? pasien_id ?? "";
    const trxId = s.get("trx_id") ?? props.trx_id ?? "";
    const drId = props.auth.user.dr_id ?? props.auth.user.user_id;
    const userId = props.auth.user.user_id;

    // Form state Diagnosa
    const [kodeIcd10, setKodeIcd10] = useState("");
    const [namaDiagnosa, setNamaDiagnosa] = useState("");
    const [jenisDiagnosa, setJenisDiagnosa] = useState<DiagnosaJenis>("primer");
    const [isAddingDiagnosa, setIsAddingDiagnosa] = useState(false);
    const [isUpdatingKasus, setIsUpdatingKasus] = useState(false);
    const [deletingDiagnosa, setDeletingDiagnosa] = useState<string | null>(
        null,
    );

    // Form state Prosedur
    const [kodeIcd9, setKodeIcd9] = useState("");
    const [namaProsedur, setNamaProsedur] = useState("");
    const [isAddingProsedur, setIsAddingProsedur] = useState(false);
    const [deletingProsedurId, setDeletingProsedurId] = useState<number | null>(
        null,
    );

    const diagnosaList = props.diagnosa?.items ?? [];
    const prosedurList = props.prosedur?.items ?? [];
    const statusKasusKey: StatusKasusKey =
        props.diagnosa?.status_kasus_key ?? "baru";
    const statusKasusValue = props.diagnosa?.status_kasus ?? 0;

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
        if (!kodeIcd10.trim() || !namaDiagnosa.trim()) {
            toast.add({
                type: "error",
                description: "Kode ICD-10 dan nama diagnosa wajib diisi",
            });
            return;
        }

        router.post(
            `/dashboard/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/diagnosa`,
            {
                trx_id: trxId,
                pasien_id: pasienId,
                dr_id: drId,
                user_id: userId,
                perawatan: "RJ",
                kode_icd10: kodeIcd10.trim(),
                diagnosa: namaDiagnosa.trim(),
                jenis: jenisDiagnosa,
                ps: jenisDiagnosa === "primer" ? 1 : 0,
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
                    setKodeIcd10("");
                    setNamaDiagnosa("");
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
        if (!kodeIcd9.trim() || !namaProsedur.trim()) {
            toast.add({
                type: "error",
                description: "Kode ICD-9 dan nama prosedur wajib diisi",
            });
            return;
        }

        router.post(
            `/dashboard/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/prosedur`,
            {
                trx_id: trxId,
                dr_id: drId,
                kode_icd9: kodeIcd9.trim(),
                nama: namaProsedur.trim(),
            },
            {
                preserveScroll: true,
                preserveState: true,
                only: ["prosedur", "flash"],
                onStart: () => setIsAddingProsedur(true),
                onFinish: () => setIsAddingProsedur(false),
                onSuccess: () => {
                    setKodeIcd9("");
                    setNamaProsedur("");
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
            {/* CARD 1: ASSESMENT / DIAGNOSA (ICD-10) - 1 LAPISAN */}
            <Card className="gap-3 p-3 shadow-none">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0">
                    <CardTitle className="flex items-center gap-2 text-sm font-medium">
                        <Stethoscope className="size-4 shrink-0 text-primary" />
                        <span>Assesment / Diagnosa (ICD-10)</span>
                    </CardTitle>
                    <CardAction className="flex items-center gap-2">
                        <Badge
                            variant="outline"
                            className="font-mono text-[11px] text-primary"
                        >
                            {diagnosaList.length} Diagnosa
                        </Badge>
                        <Badge
                            variant="outline"
                            className="font-mono text-[11px] text-primary"
                        >
                            SOAP · A
                        </Badge>
                    </CardAction>
                </CardHeader>

                <Separator />

                <CardContent className="space-y-3 p-0">
                    <div className="grid grid-cols-1 gap-2.5 md:grid-cols-12">
                        <div className="flex flex-col gap-1 md:col-span-2">
                            <Label
                                htmlFor="dx-icd10"
                                className="text-xs font-medium"
                            >
                                Kode ICD-10
                            </Label>
                            <Input
                                id="dx-icd10"
                                value={kodeIcd10}
                                onChange={(e) => setKodeIcd10(e.target.value)}
                                placeholder="J06.9"
                                className="h-8 font-mono text-xs"
                            />
                        </div>

                        <div className="flex flex-col gap-1 md:col-span-5">
                            <div className="flex items-center justify-between gap-2">
                                <Label
                                    htmlFor="dx-nama"
                                    className="shrink-0 text-xs font-medium"
                                >
                                    Nama Diagnosa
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
                                            className="cursor-pointer text-[11px] font-normal"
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
                                            className="cursor-pointer text-[11px] font-normal"
                                        >
                                            Kasus Lama
                                        </Label>
                                    </div>
                                </RadioGroup>
                            </div>
                            <Input
                                id="dx-nama"
                                value={namaDiagnosa}
                                onChange={(e) =>
                                    setNamaDiagnosa(e.target.value)
                                }
                                placeholder="Cari nama penyakit atau ketik diagnosa..."
                                className="h-8 text-xs"
                            />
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
                                        className="cursor-pointer text-[11px] font-normal"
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
                                        className="cursor-pointer text-[11px] font-normal"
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
                                        className="cursor-pointer text-[11px] font-normal"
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
                                <Plus className="size-3.5" />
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
                                        ICD-10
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
                                                            ? "bg-primary text-[10px]"
                                                            : "text-[10px]"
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
                                                    size="icon-xs"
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
                                                    <Trash2 className="size-3.5" />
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

            {/* CARD 2: PROSEDUR MEDIS / TATA LAKSANA KFR (ICD-9 CM) - 1 LAPISAN */}
            <Card className="gap-3 p-3 shadow-none">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0">
                    <CardTitle className="flex items-center gap-2 text-sm font-medium">
                        <FileCheck2 className="size-4 shrink-0 text-primary" />
                        <span>
                            {isPoliRehab
                                ? "Tata Laksana KFR (ICD-9 CM)"
                                : "Prosedur Medis (ICD-9 CM)"}
                        </span>
                    </CardTitle>
                    <CardAction>
                        <Badge
                            variant="outline"
                            className="font-mono text-[11px] text-primary"
                        >
                            {prosedurList.length} Prosedur
                        </Badge>
                    </CardAction>
                </CardHeader>

                <Separator />

                <CardContent className="space-y-3 p-0">
                    <div className="grid grid-cols-1 gap-2.5 md:grid-cols-12">
                        <div className="flex flex-col gap-1 md:col-span-2">
                            <Label
                                htmlFor="proc-icd9"
                                className="text-xs font-medium"
                            >
                                Kode ICD-9
                            </Label>
                            <Input
                                id="proc-icd9"
                                value={kodeIcd9}
                                onChange={(e) => setKodeIcd9(e.target.value)}
                                placeholder="89.03"
                                className="h-8 font-mono text-xs"
                            />
                        </div>

                        <div className="flex flex-col gap-1 md:col-span-8">
                            <Label
                                htmlFor="proc-nama"
                                className="text-xs font-medium"
                            >
                                Nama Prosedur
                            </Label>
                            <Input
                                id="proc-nama"
                                value={namaProsedur}
                                onChange={(e) =>
                                    setNamaProsedur(e.target.value)
                                }
                                placeholder="Cari prosedur ICD-9 CM..."
                                className="h-8 text-xs"
                            />
                        </div>

                        <div className="flex items-end md:col-span-2">
                            <Button
                                type="button"
                                size="xs"
                                disabled={isAddingProsedur}
                                onClick={() => void handleAddProsedur()}
                                className="h-8 w-full gap-1 bg-primary text-xs font-medium text-primary-foreground hover:bg-primary/90"
                            >
                                <Plus className="size-3.5" />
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
                                        ICD-9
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
                                                    size="icon-xs"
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
                                                    <Trash2 className="size-3.5" />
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
