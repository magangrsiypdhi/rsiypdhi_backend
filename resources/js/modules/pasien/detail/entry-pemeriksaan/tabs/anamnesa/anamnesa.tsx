import { useForm, usePage } from "@inertiajs/react";
import {
    ClipboardList,
    Hand,
    HeartPulse,
    Plus,
    Save,
    Sparkles,
    Stethoscope,
    Trash2,
    Users,
} from "lucide-react";
import { useEffect, useRef, useState } from "react";
import { Badge } from "~/components/ui/badge";
import { Button } from "~/components/ui/button";
import {
    Card,
    CardAction,
    CardContent,
    CardHeader,
    CardTitle,
} from "~/components/ui/card";
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from "~/components/ui/dialog";
import { Input } from "~/components/ui/input";
import { Label } from "~/components/ui/label";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "~/components/ui/select";
import { Separator } from "~/components/ui/separator";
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
import { useParams, useSearchParams } from "~/lib/router";
import type {
    AlergiJenis,
    AnamnesaFormValues,
    GetAnamnesaResponse,
} from "./types";
import { initialValues, mapAnamnesa, mapAnamnesaPayload } from "./utils";

function generateId(): string {
    if (
        typeof crypto !== "undefined" &&
        typeof crypto.randomUUID === "function"
    ) {
        return crypto.randomUUID();
    }

    return `${Date.now()}-${Math.random().toString(36).slice(2, 10)}`;
}

export default function Anamnesa() {
    const { pasien_id } = useParams();
    const [s] = useSearchParams();
    const { props } = usePage<{
        pasien_id?: string;
        trx_id?: string;
        anamnesa?: GetAnamnesaResponse["data"]["anamnesa_data"] | null;
    }>();

    const pasienId = props.pasien_id ?? pasien_id ?? "";
    const trxId = s.get("trx_id") ?? props.trx_id ?? "";
    const anamnesaData = props.anamnesa;

    return (
        <AnamnesaForm
            key={`${pasienId}-${trxId}`}
            pasienId={pasienId}
            trxId={trxId}
            defaultValues={
                anamnesaData ? mapAnamnesa(anamnesaData) : initialValues
            }
        />
    );
}

type AnamnesaFormProps = {
    pasienId: string;
    trxId: string;
    defaultValues: AnamnesaFormValues;
};

function AnamnesaForm({ pasienId, trxId, defaultValues }: AnamnesaFormProps) {
    const [alergiOpen, setAlergiOpen] = useState(false);
    const [jenisAlergi, setJenisAlergi] = useState<AlergiJenis>("Obat");
    const [alergen, setAlergen] = useState("");
    const [reaksi, setReaksi] = useState("");
    const [keterangan, setKeterangan] = useState("");

    const [isAddingRpd, setIsAddingRpd] = useState(false);
    const [rpdPenyakit, setRpdPenyakit] = useState("");
    const [rpdKeterangan, setRpdKeterangan] = useState("");

    const [isAddingRpk, setIsAddingRpk] = useState(false);
    const [rpkPenyakit, setRpkPenyakit] = useState("");
    const [rpkKeterangan, setRpkKeterangan] = useState("");

    const endpointUrl = `/dashboard/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/anamnesa?trx_id=${encodeURIComponent(trxId)}`;

    const { data, setData, post, processing, isDirty, transform, setDefaults } =
        useForm<AnamnesaFormValues>(defaultValues);

    // Transform payload sebelum dikirim oleh Inertia `post()`
    transform((currentData) => mapAnamnesaPayload(currentData));

    // Ref untuk auto-save saat unmount / pagehide
    // Karena `data` dan `isDirty` dari Inertia reaktif, ref akan selalu ter-update
    const dataRef = useRef(data);
    dataRef.current = data;

    const isDirtyRef = useRef(isDirty);
    isDirtyRef.current = isDirty;

    const urlRef = useRef(endpointUrl);
    urlRef.current = endpointUrl;

    useEffect(() => {
        const autoSave = () => {
            if (!isDirtyRef.current) return;

            const requestPayload = mapAnamnesaPayload(dataRef.current);
            const xsrfToken = document.cookie
                .split("; ")
                .find((row) => row.startsWith("XSRF-TOKEN="))
                ?.split("=")[1];

            void fetch(urlRef.current, {
                method: "POST",
                keepalive: true,
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                    ...(xsrfToken
                        ? { "X-XSRF-TOKEN": decodeURIComponent(xsrfToken) }
                        : {}),
                },
                body: JSON.stringify(requestPayload),
            }).catch((err) => {
                console.error("Gagal auto-save anamnesa saat cleanup:", err);
            });
        };

        window.addEventListener("pagehide", autoSave);

        return () => {
            window.removeEventListener("pagehide", autoSave);
            autoSave();
        };
    }, []);

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        post(endpointUrl, {
            preserveScroll: true,
            preserveState: true,
            only: ["anamnesa", "flash"],
            onSuccess: () => {
                setDefaults(); // reset isDirty menjadi false setelah berhasil simpan
                toast.add({
                    type: "success",
                    description: "Berhasil menyimpan anamnesa",
                });
            },
            onError: () => {
                toast.add({
                    type: "error",
                    description: "Gagal menyimpan anamnesa",
                });
            },
        });
    };

    const handleIsiNormalStandar = () => {
        setData("objektif", {
            ...data.objektif,
            kepala: "Normocephal",
            leher: "Tidak ada pembesaran KGB",
            thorax: "Simetris",
            cor: "S1 S2 reguler",
            pulmo: "Vesikuler, tidak ada ronki/wheezing",
            abdomen: "Supel, BU normal",
            ekstremitas: "Akral hangat, CRT < 2 detik",
        });
    };

    const alergiList = data.subjektif.alergiList;
    const rpdList = data.subjektif.rpdList;
    const rpkList = data.subjektif.rpkList;

    const resetAlergiDraft = () => {
        setJenisAlergi("Obat");
        setAlergen("");
        setReaksi("");
        setKeterangan("");
    };

    const handleSimpanAlergi = () => {
        if (!alergen.trim()) return;

        setData("subjektif", {
            ...data.subjektif,
            alergiList: [
                ...alergiList,
                {
                    id: generateId(),
                    jenisAlergi,
                    pemicu: alergen.trim(),
                    reaksi: reaksi.trim(),
                    keterangan: keterangan.trim(),
                },
            ],
        });

        resetAlergiDraft();
        setAlergiOpen(false);
    };

    const handleHapusAlergi = (id: string) => {
        setData("subjektif", {
            ...data.subjektif,
            alergiList: alergiList.filter((item) => item.id !== id),
        });
    };

    const handleSimpanRpd = () => {
        if (!rpdPenyakit.trim()) return;

        setData("subjektif", {
            ...data.subjektif,
            rpdList: [
                ...rpdList,
                {
                    id: generateId(),
                    penyakit: rpdPenyakit.trim(),
                    keterangan: rpdKeterangan.trim(),
                },
            ],
        });

        setRpdPenyakit("");
        setRpdKeterangan("");
        setIsAddingRpd(false);
    };

    const handleHapusRpd = (id: string) => {
        setData("subjektif", {
            ...data.subjektif,
            rpdList: rpdList.filter((item) => item.id !== id),
        });
    };

    const handleSimpanRpk = () => {
        if (!rpkPenyakit.trim()) return;

        setData("subjektif", {
            ...data.subjektif,
            rpkList: [
                ...rpkList,
                {
                    id: generateId(),
                    penyakit: rpkPenyakit.trim(),
                    keterangan: rpkKeterangan.trim(),
                },
            ],
        });

        setRpkPenyakit("");
        setRpkKeterangan("");
        setIsAddingRpk(false);
    };

    const handleHapusRpk = (id: string) => {
        setData("subjektif", {
            ...data.subjektif,
            rpkList: rpkList.filter((item) => item.id !== id),
        });
    };

    const pemeriksaanFisikFields = [
        { name: "kepala", label: "Kepala" },
        { name: "leher", label: "Leher" },
        { name: "thorax", label: "Thorax" },
        { name: "cor", label: "Cor (Jantung)" },
        { name: "pulmo", label: "Pulmo (Paru)" },
        { name: "abdomen", label: "Abdomen" },
        { name: "ekstremitas", label: "Ekstremitas" },
        { name: "statusLokalis", label: "Status Lokalis" },
        { name: "statusMental", label: "Status Mental" },
        { name: "pemeriksaanLain", label: "Pemeriksaan Lain" },
    ] as const;

    return (
        <form className="space-y-3 p-px text-xs" onSubmit={handleSubmit}>
            {
                // <div className="flex justify-end">
                //     <Button
                //         type="submit"
                //         disabled={processing}
                //         className="gap-2 bg-primary text-primary-foreground hover:bg-primary/90"
                //     >
                //         <Save className="size-4" />
                //         {processing ? "Menyimpan..." : "Simpan Data"}
                //     </Button>
                // </div>
            }

            {/* SUBJEKTIF */}
            <Card className="gap-0 py-0 shadow-none">
                <CardHeader className="flex flex-wrap items-center justify-between gap-2.5 px-3.5 py-2.5">
                    <div className="flex items-center gap-2">
                        <ClipboardList className="size-4 shrink-0 text-muted-foreground" />
                        <CardTitle className="text-sm font-medium">
                            Subyektif (Anamnesa)
                        </CardTitle>
                    </div>

                    <Badge
                        variant="outline"
                        className="font-mono text-[11px] text-primary"
                    >
                        SOAP · S
                    </Badge>
                </CardHeader>

                <CardContent className="space-y-4 p-3.5">
                    {/* Baris 1: Keluhan utama & Riwayat penyakit sekarang */}
                    <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div className="space-y-2.5">
                            <Label
                                htmlFor="anamnesa-keluhan-utama"
                                className="text-xs font-semibold text-foreground"
                            >
                                Keluhan utama{" "}
                                <span className="text-destructive">*</span>
                            </Label>

                            <Textarea
                                id="anamnesa-keluhan-utama"
                                value={data.subjektif.keluhanUtama}
                                onChange={(e) =>
                                    setData("subjektif", {
                                        ...data.subjektif,
                                        keluhanUtama: e.target.value,
                                    })
                                }
                                placeholder="Keluhan utama pasien"
                                className="min-h-20 resize-y text-xs leading-relaxed shadow-none"
                            />
                        </div>

                        <div className="space-y-2.5">
                            <Label
                                htmlFor="anamnesa-rps"
                                className="text-xs font-semibold text-foreground"
                            >
                                Riwayat penyakit sekarang{" "}
                                <span className="text-destructive">*</span>
                            </Label>

                            <Textarea
                                id="anamnesa-rps"
                                value={data.subjektif.rps}
                                onChange={(e) =>
                                    setData("subjektif", {
                                        ...data.subjektif,
                                        rps: e.target.value,
                                    })
                                }
                                placeholder="Kronologi keluhan saat ini"
                                className="min-h-20 resize-y text-xs leading-relaxed shadow-none"
                            />
                        </div>
                    </div>

                    {/* Baris 2: Riwayat Penyakit Dahulu & Riwayat Penyakit Keluarga */}
                    <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                        {/* RIWAYAT PENYAKIT DAHULU */}
                        <section className="space-y-2.5">
                            <div className="flex items-center justify-between gap-2">
                                <span className="text-xs font-semibold text-foreground">
                                    Riwayat Penyakit Dahulu
                                </span>

                                <Dialog
                                    open={isAddingRpd}
                                    onOpenChange={(open) => {
                                        setIsAddingRpd(open);

                                        if (!open) {
                                            setRpdPenyakit("");
                                            setRpdKeterangan("");
                                        }
                                    }}
                                >
                                    <DialogTrigger
                                        render={
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="xs"
                                                className="h-7 gap-1 px-2.5 text-xs font-medium text-primary"
                                            />
                                        }
                                    >
                                        <Plus className="size-3.5" />
                                        <span>Tambah</span>
                                    </DialogTrigger>

                                    <DialogContent className="max-w-lg gap-0 overflow-hidden p-0 text-xs shadow-none">
                                        <DialogHeader className="flex flex-row items-center gap-3 space-y-0 bg-primary px-4 py-3.5 text-left text-primary-foreground">
                                            <div className="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary-foreground/15 text-primary-foreground">
                                                <HeartPulse className="size-4" />
                                            </div>

                                            <div className="space-y-0.5">
                                                <DialogTitle className="text-sm font-semibold text-primary-foreground">
                                                    Tambah Riwayat Penyakit
                                                    Dahulu
                                                </DialogTitle>

                                                <DialogDescription className="text-[11px] text-primary-foreground/80">
                                                    Pencatatan riwayat penyakit
                                                    yang pernah diderita pasien
                                                </DialogDescription>
                                            </div>
                                        </DialogHeader>

                                        <div className="space-y-3 p-4">
                                            <div className="space-y-1.5">
                                                <Label htmlFor="rpd-penyakit">
                                                    Nama Penyakit *
                                                </Label>

                                                <Input
                                                    id="rpd-penyakit"
                                                    value={rpdPenyakit}
                                                    onChange={(e) =>
                                                        setRpdPenyakit(
                                                            e.target.value,
                                                        )
                                                    }
                                                    placeholder="Masukkan nama penyakit..."
                                                    className="h-8 text-xs"
                                                />
                                            </div>

                                            <Separator />

                                            <div className="space-y-1.5">
                                                <Label htmlFor="rpd-keterangan">
                                                    Keterangan
                                                </Label>

                                                <Textarea
                                                    id="rpd-keterangan"
                                                    rows={3}
                                                    value={rpdKeterangan}
                                                    onChange={(e) =>
                                                        setRpdKeterangan(
                                                            e.target.value,
                                                        )
                                                    }
                                                    placeholder="Keterangan tambahan..."
                                                    className="min-h-18 resize-y text-xs leading-relaxed"
                                                />
                                            </div>
                                        </div>

                                        <DialogFooter className="border-t px-4 py-3 sm:justify-end">
                                            <DialogClose
                                                render={
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="xs"
                                                        className="h-8 px-3 text-xs"
                                                    />
                                                }
                                            >
                                                Batal
                                            </DialogClose>

                                            <Button
                                                type="button"
                                                size="xs"
                                                disabled={!rpdPenyakit.trim()}
                                                onClick={handleSimpanRpd}
                                                className="h-8 gap-1.5 bg-primary px-3 text-xs text-primary-foreground hover:bg-primary/90"
                                            >
                                                <Save className="size-3.5" />
                                                Simpan Riwayat
                                            </Button>
                                        </DialogFooter>
                                    </DialogContent>
                                </Dialog>
                            </div>

                            <div className="overflow-hidden rounded-md border">
                                <Table>
                                    <TableHeader className="bg-muted/40">
                                        <TableRow className="hover:bg-transparent">
                                            <TableHead className="h-9 px-3 text-xs font-semibold">
                                                Penyakit
                                            </TableHead>
                                            <TableHead className="h-9 px-3 text-xs font-semibold">
                                                Keterangan
                                            </TableHead>
                                            {rpdList.length > 0 && (
                                                <TableHead className="h-9 w-10 px-2" />
                                            )}
                                        </TableRow>
                                    </TableHeader>

                                    <TableBody>
                                        {rpdList.length === 0 ? (
                                            <TableRow className="hover:bg-transparent">
                                                <TableCell
                                                    colSpan={2}
                                                    className="h-16 px-3 text-center text-xs text-muted-foreground"
                                                >
                                                    Belum ada riwayat penyakit
                                                    dahulu
                                                </TableCell>
                                            </TableRow>
                                        ) : (
                                            rpdList.map((item) => (
                                                <TableRow key={item.id}>
                                                    <TableCell className="px-3 py-2 text-xs font-medium">
                                                        {item.penyakit}
                                                    </TableCell>
                                                    <TableCell className="px-3 py-2 text-xs text-muted-foreground">
                                                        {item.keterangan || "-"}
                                                    </TableCell>
                                                    <TableCell className="px-2 py-2 text-right">
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon-xs"
                                                            onClick={() =>
                                                                handleHapusRpd(
                                                                    item.id,
                                                                )
                                                            }
                                                            aria-label={`Hapus riwayat ${item.penyakit}`}
                                                        >
                                                            <Trash2 className="size-3.5 text-destructive" />
                                                        </Button>
                                                    </TableCell>
                                                </TableRow>
                                            ))
                                        )}
                                    </TableBody>
                                </Table>
                            </div>
                        </section>

                        {/* RIWAYAT PENYAKIT KELUARGA */}
                        <section className="space-y-2.5">
                            <div className="flex items-center justify-between gap-2">
                                <span className="text-xs font-semibold text-foreground">
                                    Riwayat Penyakit Keluarga
                                </span>

                                <Dialog
                                    open={isAddingRpk}
                                    onOpenChange={(open) => {
                                        setIsAddingRpk(open);

                                        if (!open) {
                                            setRpkPenyakit("");
                                            setRpkKeterangan("");
                                        }
                                    }}
                                >
                                    <DialogTrigger
                                        render={
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="xs"
                                                className="h-7 gap-1 px-2.5 text-xs font-medium text-primary"
                                            />
                                        }
                                    >
                                        <Plus className="size-3.5" />
                                        <span>Tambah</span>
                                    </DialogTrigger>

                                    <DialogContent className="max-w-lg gap-0 overflow-hidden p-0 text-xs shadow-none">
                                        <DialogHeader className="flex flex-row items-center gap-3 space-y-0 bg-primary px-4 py-3.5 text-left text-primary-foreground">
                                            <div className="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary-foreground/15 text-primary-foreground">
                                                <Users className="size-4" />
                                            </div>

                                            <div className="space-y-0.5">
                                                <DialogTitle className="text-sm font-semibold text-primary-foreground">
                                                    Tambah Riwayat Penyakit
                                                    Keluarga
                                                </DialogTitle>

                                                <DialogDescription className="text-[11px] text-primary-foreground/80">
                                                    Pencatatan riwayat penyakit
                                                    di dalam keluarga pasien
                                                </DialogDescription>
                                            </div>
                                        </DialogHeader>

                                        <div className="space-y-3 p-4">
                                            <div className="space-y-1.5">
                                                <Label htmlFor="rpk-penyakit">
                                                    Nama Penyakit *
                                                </Label>

                                                <Input
                                                    id="rpk-penyakit"
                                                    value={rpkPenyakit}
                                                    onChange={(e) =>
                                                        setRpkPenyakit(
                                                            e.target.value,
                                                        )
                                                    }
                                                    placeholder="Masukkan nama penyakit..."
                                                    className="h-8 text-xs"
                                                />
                                            </div>

                                            <Separator />

                                            <div className="space-y-1.5">
                                                <Label htmlFor="rpk-keterangan">
                                                    Keterangan
                                                </Label>

                                                <Textarea
                                                    id="rpk-keterangan"
                                                    rows={3}
                                                    value={rpkKeterangan}
                                                    onChange={(e) =>
                                                        setRpkKeterangan(
                                                            e.target.value,
                                                        )
                                                    }
                                                    placeholder="Mis. Ayah / Ibu kandung, keterangan tambahan..."
                                                    className="min-h-18 resize-y text-xs leading-relaxed"
                                                />
                                            </div>
                                        </div>

                                        <DialogFooter className="border-t px-4 py-3 sm:justify-end">
                                            <DialogClose
                                                render={
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="xs"
                                                        className="h-8 px-3 text-xs"
                                                    />
                                                }
                                            >
                                                Batal
                                            </DialogClose>

                                            <Button
                                                type="button"
                                                size="xs"
                                                disabled={!rpkPenyakit.trim()}
                                                onClick={handleSimpanRpk}
                                                className="h-8 gap-1.5 bg-primary px-3 text-xs text-primary-foreground hover:bg-primary/90"
                                            >
                                                <Save className="size-3.5" />
                                                Simpan Riwayat
                                            </Button>
                                        </DialogFooter>
                                    </DialogContent>
                                </Dialog>
                            </div>

                            <div className="overflow-hidden rounded-md border">
                                <Table>
                                    <TableHeader className="bg-muted/40">
                                        <TableRow className="hover:bg-transparent">
                                            <TableHead className="h-9 px-3 text-xs font-semibold">
                                                Penyakit
                                            </TableHead>
                                            <TableHead className="h-9 px-3 text-xs font-semibold">
                                                Keterangan
                                            </TableHead>
                                            {rpkList.length > 0 && (
                                                <TableHead className="h-9 w-10 px-2" />
                                            )}
                                        </TableRow>
                                    </TableHeader>

                                    <TableBody>
                                        {rpkList.length === 0 ? (
                                            <TableRow className="hover:bg-transparent">
                                                <TableCell
                                                    colSpan={2}
                                                    className="h-16 px-3 text-center text-xs text-muted-foreground"
                                                >
                                                    Belum ada riwayat penyakit
                                                    keluarga
                                                </TableCell>
                                            </TableRow>
                                        ) : (
                                            rpkList.map((item) => (
                                                <TableRow key={item.id}>
                                                    <TableCell className="px-3 py-2 text-xs font-medium">
                                                        {item.penyakit}
                                                    </TableCell>
                                                    <TableCell className="px-3 py-2 text-xs text-muted-foreground">
                                                        {item.keterangan || "-"}
                                                    </TableCell>
                                                    <TableCell className="px-2 py-2 text-right">
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon-xs"
                                                            onClick={() =>
                                                                handleHapusRpk(
                                                                    item.id,
                                                                )
                                                            }
                                                            aria-label={`Hapus riwayat keluarga ${item.penyakit}`}
                                                        >
                                                            <Trash2 className="size-3.5 text-destructive" />
                                                        </Button>
                                                    </TableCell>
                                                </TableRow>
                                            ))
                                        )}
                                    </TableBody>
                                </Table>
                            </div>
                        </section>
                    </div>

                    {/* Baris 3: Riwayat Alergi Obat & Makanan & Informasi lain */}
                    <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                        {/* RIWAYAT ALERGI */}
                        <section className="space-y-2.5">
                            <div className="flex items-center justify-between gap-2">
                                <span className="text-xs font-semibold text-foreground">
                                    Riwayat Alergi Obat &amp; Makanan
                                </span>

                                <Dialog
                                    open={alergiOpen}
                                    onOpenChange={(open) => {
                                        setAlergiOpen(open);

                                        if (!open) {
                                            resetAlergiDraft();
                                        }
                                    }}
                                >
                                    <DialogTrigger
                                        render={
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="xs"
                                                className="h-7 gap-1 px-2.5 text-xs font-medium text-primary"
                                            />
                                        }
                                    >
                                        <Plus className="size-3.5" />
                                        <span>Tambah</span>
                                    </DialogTrigger>

                                    <DialogContent className="max-w-lg gap-0 overflow-hidden p-0 text-xs shadow-none">
                                        <DialogHeader className="flex flex-row items-center gap-3 space-y-0 bg-primary px-4 py-3.5 text-left text-primary-foreground">
                                            <div className="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary-foreground/15 text-primary-foreground">
                                                <Hand className="size-4" />
                                            </div>

                                            <div className="space-y-0.5">
                                                <DialogTitle className="text-sm font-semibold text-primary-foreground">
                                                    Tambah Alergi Pasien
                                                </DialogTitle>

                                                <DialogDescription className="text-[11px] text-primary-foreground/80">
                                                    Pencatatan riwayat pemicu
                                                    &amp; alergi obat/non-obat
                                                </DialogDescription>
                                            </div>
                                        </DialogHeader>

                                        <div className="space-y-3 p-4">
                                            <div className="space-y-1.5">
                                                <Label htmlFor="alergi-jenis">
                                                    Jenis Alergi *
                                                </Label>

                                                <Select
                                                    value={jenisAlergi}
                                                    onValueChange={(value) => {
                                                        if (
                                                            value === "Obat" ||
                                                            value ===
                                                                "Makanan" ||
                                                            value === "Lainnya"
                                                        ) {
                                                            setJenisAlergi(
                                                                value,
                                                            );
                                                        }
                                                    }}
                                                >
                                                    <SelectTrigger
                                                        id="alergi-jenis"
                                                        className="h-8 w-full text-xs"
                                                    >
                                                        <SelectValue placeholder="Pilih jenis alergi" />
                                                    </SelectTrigger>

                                                    <SelectContent>
                                                        <SelectItem value="Obat">
                                                            Obat
                                                        </SelectItem>
                                                        <SelectItem value="Makanan">
                                                            Makanan
                                                        </SelectItem>
                                                        <SelectItem value="Lainnya">
                                                            Lainnya
                                                        </SelectItem>
                                                    </SelectContent>
                                                </Select>
                                            </div>

                                            <div className="space-y-1.5">
                                                <Label htmlFor="alergi-pemicu">
                                                    {jenisAlergi === "Obat"
                                                        ? "Pilih Obat / Vaksin"
                                                        : `Nama Pemicu (${jenisAlergi})`}
                                                </Label>

                                                <Input
                                                    id="alergi-pemicu"
                                                    value={alergen}
                                                    onChange={(e) =>
                                                        setAlergen(
                                                            e.target.value,
                                                        )
                                                    }
                                                    placeholder="Masukkan nama pemicu alergi..."
                                                    className="h-8 text-xs"
                                                />
                                            </div>

                                            <Separator />

                                            <div className="space-y-1.5">
                                                <Label htmlFor="alergi-reaksi">
                                                    Reaksi Alergi / Catatan Efek
                                                    Klinis *
                                                </Label>

                                                <Textarea
                                                    id="alergi-reaksi"
                                                    rows={3}
                                                    value={reaksi}
                                                    onChange={(e) =>
                                                        setReaksi(
                                                            e.target.value,
                                                        )
                                                    }
                                                    placeholder="Mis. Timbul ruam kemerahan dan gatal"
                                                    className="min-h-18 resize-y text-xs leading-relaxed"
                                                />
                                            </div>

                                            <div className="space-y-1.5">
                                                <Label htmlFor="alergi-keterangan">
                                                    Keterangan Tambahan
                                                </Label>

                                                <Textarea
                                                    id="alergi-keterangan"
                                                    rows={3}
                                                    value={keterangan}
                                                    onChange={(e) =>
                                                        setKeterangan(
                                                            e.target.value,
                                                        )
                                                    }
                                                    placeholder="Keterangan tambahan..."
                                                    className="min-h-18 resize-y text-xs leading-relaxed"
                                                />
                                            </div>
                                        </div>

                                        <DialogFooter className="border-t px-4 py-3 sm:justify-end">
                                            <DialogClose
                                                render={
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="xs"
                                                        className="h-8 px-3 text-xs"
                                                    />
                                                }
                                            >
                                                Batal
                                            </DialogClose>

                                            <Button
                                                type="button"
                                                size="xs"
                                                disabled={!alergen.trim()}
                                                onClick={handleSimpanAlergi}
                                                className="h-8 gap-1.5 bg-primary px-3 text-xs text-primary-foreground hover:bg-primary/90"
                                            >
                                                <Save className="size-3.5" />
                                                Simpan Alergi
                                            </Button>
                                        </DialogFooter>
                                    </DialogContent>
                                </Dialog>
                            </div>

                            <div className="overflow-hidden rounded-md border">
                                <Table>
                                    <TableHeader className="bg-muted/40">
                                        <TableRow className="hover:bg-transparent">
                                            <TableHead className="h-9 px-3 text-xs font-semibold">
                                                Alergi
                                            </TableHead>
                                            <TableHead className="h-9 px-3 text-xs font-semibold">
                                                Pemicu
                                            </TableHead>
                                            <TableHead className="h-9 px-3 text-xs font-semibold">
                                                Keterangan
                                            </TableHead>
                                            {alergiList.length > 0 && (
                                                <TableHead className="h-9 w-10 px-2" />
                                            )}
                                        </TableRow>
                                    </TableHeader>

                                    <TableBody>
                                        {alergiList.length === 0 ? (
                                            <TableRow className="hover:bg-transparent">
                                                <TableCell
                                                    colSpan={4}
                                                    className="h-16 px-3 text-center text-xs text-muted-foreground"
                                                >
                                                    Tidak ada riwayat alergi
                                                    obat &amp; makanan
                                                </TableCell>
                                            </TableRow>
                                        ) : (
                                            alergiList.map((item) => (
                                                <TableRow key={item.id}>
                                                    <TableCell className="px-3 py-2 text-xs font-medium">
                                                        {item.jenisAlergi ||
                                                            "-"}
                                                    </TableCell>
                                                    <TableCell className="px-3 py-2 text-xs">
                                                        {item.pemicu || "-"}
                                                    </TableCell>
                                                    <TableCell className="px-3 py-2 text-xs">
                                                        {item.reaksi || "-"}:{" "}
                                                        <span className="opacity-60">
                                                            {item.keterangan}
                                                        </span>
                                                    </TableCell>
                                                    <TableCell className="px-2 py-2 text-right">
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon-xs"
                                                            onClick={() =>
                                                                handleHapusAlergi(
                                                                    item.id,
                                                                )
                                                            }
                                                            aria-label={`Hapus alergi ${item.jenisAlergi}`}
                                                        >
                                                            <Trash2 className="size-3.5 text-destructive" />
                                                        </Button>
                                                    </TableCell>
                                                </TableRow>
                                            ))
                                        )}
                                    </TableBody>
                                </Table>
                            </div>
                        </section>

                        <div className="space-y-2.5">
                            <Label
                                htmlFor="anamnesa-informasi-lain"
                                className="text-xs font-semibold text-foreground"
                            >
                                Informasi Lain
                            </Label>

                            <Textarea
                                id="anamnesa-informasi-lain"
                                rows={3}
                                value={data.subjektif.informasiLain}
                                onChange={(e) =>
                                    setData("subjektif", {
                                        ...data.subjektif,
                                        informasiLain: e.target.value,
                                    })
                                }
                                placeholder="Tuliskan informasi lain..."
                                className="min-h-20 resize-y text-xs leading-relaxed shadow-none"
                            />
                        </div>
                    </div>
                </CardContent>
            </Card>

            {/* OBJEKTIF */}
            <Card className="gap-3 p-3.5 shadow-none">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0">
                    <CardTitle className="flex items-center gap-2 text-sm font-medium">
                        <Stethoscope className="size-4 shrink-0 text-primary" />
                        <span>Obyektif (Pemeriksaan Fisik)</span>
                    </CardTitle>

                    <CardAction className="flex items-center gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="xs"
                            className="h-7 gap-1 px-2.5 text-xs"
                            onClick={handleIsiNormalStandar}
                        >
                            <Sparkles className="size-3 text-primary" />
                            <span>Isi Normal Standar</span>
                        </Button>

                        <Badge
                            variant="outline"
                            className="font-mono text-[11px] text-primary"
                        >
                            SOAP · O
                        </Badge>
                    </CardAction>
                </CardHeader>

                <Separator />

                <CardContent className="p-0">
                    <div className="grid grid-cols-1 gap-3 md:grid-cols-2">
                        {pemeriksaanFisikFields.map(({ name, label }) => (
                            <div key={name} className="space-y-1.5">
                                <Label htmlFor={`pf-${name}`}>{label}</Label>

                                <Input
                                    id={`pf-${name}`}
                                    value={data.objektif[name]}
                                    onChange={(e) =>
                                        setData("objektif", {
                                            ...data.objektif,
                                            [name]: e.target.value,
                                        })
                                    }
                                    placeholder="-"
                                />
                            </div>
                        ))}
                    </div>
                </CardContent>
            </Card>
        </form>
    );
}
