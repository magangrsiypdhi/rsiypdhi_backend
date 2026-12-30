import { router } from "@inertiajs/react";
import { ChevronUp, ClipboardCheck, Plus, Trash2, X } from "lucide-react";
import { useRef, useState } from "react";
import { Button } from "~/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "~/components/ui/card";
import { Input } from "~/components/ui/input";
import { Label } from "~/components/ui/label";
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from "~/components/ui/table";
import { Textarea } from "~/components/ui/textarea";
import { toast } from "~/components/ui/toast";
import type {
    DiagnosaItem,
    MasterDiagnosaItem,
    TindakanKeperawatanState,
} from "./types";

type TindakanDiagnosaSectionProps = {
    pasienId: string;
    medisId: string;
    isHd?: boolean;
    tindakan: TindakanKeperawatanState;
    onChange: (
        updater: (prev: TindakanKeperawatanState) => TindakanKeperawatanState,
    ) => void;
    diagnosaList: DiagnosaItem[];
    masterDiagnosaList: MasterDiagnosaItem[];
};

export function TindakanDiagnosaSection({
    pasienId,
    medisId,
    isHd = false,
    tindakan,
    onChange,
    diagnosaList,
    masterDiagnosaList,
}: TindakanDiagnosaSectionProps) {
    const [isAddingDiagnosa, setIsAddingDiagnosa] = useState(false);
    const [keywordDiagnosa, setKeywordDiagnosa] = useState("");
    const [diagnosaError, setDiagnosaError] = useState("");
    const [isFetchingMaster, setIsFetchingMaster] = useState(false);
    const [isAddingPending, setIsAddingPending] = useState(false);
    const [isDeletingPending, setIsDeletingPending] = useState(false);
    const searchTimerRef = useRef<ReturnType<typeof setTimeout> | null>(null);

    function fetchMasterDiagnosa(query: string) {
        router.reload({
            data: { diagnosa_q: query.trim() },
            only: ["masterDiagnosa"],
            onStart: () => setIsFetchingMaster(true),
            onFinish: () => setIsFetchingMaster(false),
        });
    }

    function handleToggleAddDiagnosa() {
        const nextOpen = !isAddingDiagnosa;
        setIsAddingDiagnosa(nextOpen);
        setDiagnosaError("");

        if (nextOpen) {
            fetchMasterDiagnosa(keywordDiagnosa);
        } else if (searchTimerRef.current) {
            clearTimeout(searchTimerRef.current);
        }
    }

    function handleKeywordDiagnosaChange(value: string) {
        setKeywordDiagnosa(value);

        if (searchTimerRef.current) {
            clearTimeout(searchTimerRef.current);
        }

        if (!isAddingDiagnosa) return;

        searchTimerRef.current = setTimeout(() => {
            fetchMasterDiagnosa(value);
        }, 300);
    }

    function handleAddDiagnosa(item: MasterDiagnosaItem) {
        if (!pasienId || !medisId) {
            setDiagnosaError("medisId belum tersedia.");
            return;
        }

        router.post(
            `/dashboard/rawat_jalan/pasien/${pasienId}/asesmen_awal/keperawatan/diagnosa`,
            {
                medis_id: medisId,
                diagnosa: item.name,
                penyakit_id: item.id,
                id_template: item.id_template || item.id,
                is_hd: isHd,
            },
            {
                preserveScroll: true,
                preserveState: true,
                only: ["keperawatan", "flash"],
                onStart: () => setIsAddingPending(true),
                onFinish: () => setIsAddingPending(false),
                onSuccess: () => {
                    setDiagnosaError("");
                    setIsAddingDiagnosa(false);
                    setKeywordDiagnosa("");
                },
                onError: () => {
                    setDiagnosaError("Gagal menambahkan diagnosa keperawatan.");
                },
            },
        );
    }

    function handleDeleteDiagnosa(seqNo: number) {
        if (!pasienId || !medisId) return;

        router.post(
            `/dashboard/rawat_jalan/pasien/${pasienId}/asesmen_awal/keperawatan/diagnosa/delete`,
            {
                medis_id: medisId,
                seq_no: seqNo,
            },
            {
                preserveScroll: true,
                preserveState: true,
                only: ["keperawatan", "flash"],
                onStart: () => setIsDeletingPending(true),
                onFinish: () => setIsDeletingPending(false),
                onError: () => {
                    toast.add({
                        type: "error",
                        description: "Gagal menghapus diagnosa keperawatan.",
                    });
                },
            },
        );
    }

    return (
        <Card className="gap-0 py-0 shadow-none">
            <CardHeader className="flex flex-row items-center justify-between gap-2 px-3 py-2.5">
                <div className="flex flex-wrap items-center gap-2">
                    <ClipboardCheck className="size-4 shrink-0 text-muted-foreground" />
                    <CardTitle className="text-sm font-medium">
                        Tindakan Keperawatan Mandiri &amp; Diagnosis Keperawatan
                    </CardTitle>
                    <span className="text-[11px] text-muted-foreground">
                        {`${diagnosaList.length} Diagnosa`}
                    </span>
                </div>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon-xs"
                    aria-label="Toggle Tindakan & Diagnosa"
                >
                    <ChevronUp className="size-4 text-muted-foreground" />
                </Button>
            </CardHeader>

            <CardContent className="grid grid-cols-1 divide-y p-0 lg:grid-cols-2 lg:divide-x lg:divide-y-0">
                {/* Kiri: Tindakan Keperawatan Mandiri */}
                <div className="space-y-3 p-3">
                    <span className="block text-xs font-medium text-foreground">
                        Tindakan keperawatan mandiri
                    </span>

                    <div className="space-y-1.5">
                        <Label
                            htmlFor="uraian-tindakan"
                            className="text-xs font-medium"
                        >
                            Uraian tindakan
                        </Label>
                        <Textarea
                            id="uraian-tindakan"
                            value={tindakan.tindakanMandiri}
                            onChange={(e) =>
                                onChange((prev) => ({
                                    ...prev,
                                    tindakanMandiri: e.target.value,
                                }))
                            }
                            placeholder="Anamnesa"
                            className="min-h-20 text-xs"
                        />
                    </div>

                    <div className="space-y-1.5">
                        <Label
                            htmlFor="catatan-masalah"
                            className="text-xs font-medium"
                        >
                            Catatan masalah keperawatan
                        </Label>
                        <Input
                            id="catatan-masalah"
                            value={tindakan.catatanMasalah}
                            onChange={(e) =>
                                onChange((prev) => ({
                                    ...prev,
                                    catatanMasalah: e.target.value,
                                }))
                            }
                            placeholder="Catatan tambahan masalah keperawatan"
                            className="h-8 text-xs"
                        />
                    </div>
                </div>

                {/* Kanan: Diagnosis Keperawatan */}
                <div className="space-y-3 p-3">
                    <div className="flex items-center justify-between gap-2">
                        <span className="text-xs font-medium text-foreground">
                            Diagnosis keperawatan
                        </span>
                        <button
                            type="button"
                            onClick={handleToggleAddDiagnosa}
                            className="inline-flex cursor-pointer items-center gap-1 text-[11px] font-medium text-primary hover:underline"
                        >
                            {isAddingDiagnosa ? (
                                <>
                                    <X className="size-3" />
                                    Tutup
                                </>
                            ) : (
                                <>
                                    <Plus className="size-3" />
                                    Tambah
                                </>
                            )}
                        </button>
                    </div>

                    {isAddingDiagnosa && (
                        <div className="space-y-2 rounded-md border p-2.5">
                            <Input
                                value={keywordDiagnosa}
                                onChange={(e) =>
                                    handleKeywordDiagnosaChange(e.target.value)
                                }
                                placeholder="Cari kode atau nama diagnosa keperawatan..."
                                className="h-8 text-xs"
                            />
                            {diagnosaError && (
                                <p className="text-[11px] text-destructive">
                                    {diagnosaError}
                                </p>
                            )}
                            <div className="max-h-40 overflow-y-auto rounded-md border">
                                {isFetchingMaster ? (
                                    <p className="p-2 text-center text-[11px] text-muted-foreground">
                                        Mencari master diagnosa...
                                    </p>
                                ) : masterDiagnosaList.length === 0 ? (
                                    <p className="p-2 text-center text-[11px] text-muted-foreground">
                                        Diagnosa tidak ditemukan
                                    </p>
                                ) : (
                                    masterDiagnosaList.map((item) => (
                                        <button
                                            key={item.id}
                                            type="button"
                                            disabled={isAddingPending}
                                            onClick={() =>
                                                handleAddDiagnosa(item)
                                            }
                                            className="flex w-full cursor-pointer items-center justify-between gap-2 border-b px-2.5 py-1.5 text-left text-xs last:border-b-0 hover:bg-muted/60"
                                        >
                                            <span className="font-medium">
                                                {item.name}
                                            </span>
                                            <span className="shrink-0 text-[11px] text-muted-foreground">
                                                {item.kode_diagnosa || item.id}
                                            </span>
                                        </button>
                                    ))
                                )}
                            </div>
                        </div>
                    )}

                    <Table>
                        <TableHeader>
                            <TableRow className="hover:bg-transparent">
                                <TableHead className="h-8 w-24 px-2 text-xs font-medium text-muted-foreground">
                                    Kode
                                </TableHead>
                                <TableHead className="h-8 px-2 text-xs font-medium text-muted-foreground">
                                    Diagnosis
                                </TableHead>
                                {diagnosaList.length > 0 && (
                                    <TableHead className="h-8 w-8 px-1" />
                                )}
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {diagnosaList.length > 0 ? (
                                diagnosaList.map((item) => (
                                    <TableRow key={item.seq_no}>
                                        <TableCell className="px-2 py-2 text-xs font-medium">
                                            {item.penyakit_id || item.seq_no}
                                        </TableCell>
                                        <TableCell className="px-2 py-2 text-xs">
                                            {item.diagnosa}
                                        </TableCell>
                                        <TableCell className="px-1 py-1">
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon-xs"
                                                disabled={isDeletingPending}
                                                onClick={() =>
                                                    handleDeleteDiagnosa(
                                                        item.seq_no,
                                                    )
                                                }
                                                aria-label={`Hapus ${item.diagnosa}`}
                                            >
                                                <Trash2 className="size-3.5 text-destructive" />
                                            </Button>
                                        </TableCell>
                                    </TableRow>
                                ))
                            ) : (
                                <TableRow className="hover:bg-transparent">
                                    <TableCell
                                        colSpan={2}
                                        className="py-5 text-center text-xs text-muted-foreground"
                                    >
                                        Belum ada diagnosis keperawatan yang
                                        dipilih
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>
            </CardContent>
        </Card>
    );
}
