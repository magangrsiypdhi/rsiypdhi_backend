import { router, usePage } from "@inertiajs/react";
import { useForm } from "@tanstack/react-form";
import {
    ClipboardList,
    Hand,
    Plus,
    Save,
    Sparkles,
    Stethoscope,
} from "lucide-react";
import { useState } from "react";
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
import type {
    AlergiJenis,
    AnamnesaFormValues,
    GetAnamnesaResponse,
    RiwayatAlergiItem,
} from "./types";
import { useParams, useSearchParams } from "~/lib/router";
import { initialValues, mapAnamnesa, mapAnamnesaPayload } from "./utils";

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
    // Riwayat alergi sementara, belum terhubung ke backend.
    const [alergiOpen, setAlergiOpen] = useState(false);
    const [daftarAlergi, setDaftarAlergi] = useState<RiwayatAlergiItem[]>([]);
    const [jenisAlergi, setJenisAlergi] = useState<AlergiJenis>("Obat");
    const [alergen, setAlergen] = useState("");
    const [reaksi, setReaksi] = useState("");
    const [keterangan, setKeterangan] = useState("");
    const [isPending, setIsPending] = useState(false);

    const form = useForm({
        defaultValues,

        onSubmit: async ({ value }) => {
            const requestPayload = mapAnamnesaPayload(value);

            router.post(
                `/dashboard/rawat_jalan/pasien/${pasienId}/entry_pemeriksaan/anamnesa?trx_id=${encodeURIComponent(trxId)}`,
                requestPayload,
                {
                    preserveScroll: true,
                    preserveState: true,
                    only: ["anamnesa", "flash"],
                    onStart: () => setIsPending(true),
                    onFinish: () => setIsPending(false),
                    onSuccess: () => {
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
                },
            );
        },
    });

    const handleIsiNormalStandar = () => {
        form.setFieldValue("objektif.kepala", "Normocephal");
        form.setFieldValue("objektif.leher", "Tidak ada pembesaran KGB");
        form.setFieldValue("objektif.thorax", "Simetris");
        form.setFieldValue("objektif.cor", "S1 S2 reguler");
        form.setFieldValue(
            "objektif.pulmo",
            "Vesikuler, tidak ada ronki/wheezing",
        );
        form.setFieldValue("objektif.abdomen", "Supel, BU normal");
        form.setFieldValue(
            "objektif.ekstremitas",
            "Akral hangat, CRT < 2 detik",
        );
    };

    const resetAlergiDraft = () => {
        setJenisAlergi("Obat");
        setAlergen("");
        setReaksi("");
        setKeterangan("");
    };

    const handleSimpanAlergi = () => {
        if (!alergen.trim() || !reaksi.trim()) {
            toast.add({
                type: "error",
                description: "Nama pemicu alergi dan reaksi wajib diisi",
            });

            return;
        }

        setDaftarAlergi((prev) => [
            ...prev,
            {
                id: crypto.randomUUID(),
                jenis: jenisAlergi,
                alergen: alergen.trim(),
                reaksi: reaksi.trim(),
                keterangan: keterangan.trim(),
            },
        ]);

        resetAlergiDraft();
        setAlergiOpen(false);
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
        <form
            className="space-y-3 p-px text-xs"
            onSubmit={(e) => {
                e.preventDefault();
                e.stopPropagation();
                void form.handleSubmit();
            }}
        >
            <div className="mr-4 flex justify-end">
                <Button
                    type="submit"
                    disabled={isPending}
                    className="gap-2 bg-primary text-primary-foreground hover:bg-primary/90"
                >
                    <Save className="size-4" />
                    {isPending ? "Menyimpan..." : "Simpan Data"}
                </Button>
            </div>

            {/* SUBJEKTIF */}
            <Card className="gap-3 p-3 shadow-none">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0">
                    <CardTitle className="flex items-center gap-2 text-sm font-medium">
                        <ClipboardList className="size-4 shrink-0 text-primary" />
                        <span>Subyektif (Anamnesa)</span>
                    </CardTitle>

                    <CardAction>
                        <Badge
                            variant="outline"
                            className="font-mono text-[11px] text-primary"
                        >
                            SOAP · S
                        </Badge>
                    </CardAction>
                </CardHeader>

                <Separator />

                <CardContent className="space-y-3 p-0">
                    <div className="grid grid-cols-1 gap-3 lg:grid-cols-2">
                        <form.Field
                            name="subjektif.keluhanUtama"
                            children={(field) => (
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="anamnesa-keluhan-utama">
                                        Keluhan Utama
                                    </Label>

                                    <Textarea
                                        id="anamnesa-keluhan-utama"
                                        rows={3}
                                        value={field.state.value}
                                        onChange={(e) =>
                                            field.handleChange(e.target.value)
                                        }
                                        placeholder="Tuliskan keluhan utama pasien..."
                                        className="min-h-20 resize-y text-xs leading-relaxed"
                                    />
                                </div>
                            )}
                        />

                        <form.Field
                            name="subjektif.rps"
                            children={(field) => (
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="anamnesa-rps">
                                        Riwayat Penyakit Sekarang
                                    </Label>

                                    <Textarea
                                        id="anamnesa-rps"
                                        rows={3}
                                        value={field.state.value}
                                        onChange={(e) =>
                                            field.handleChange(e.target.value)
                                        }
                                        placeholder="Tuliskan kronologi riwayat penyakit sekarang..."
                                        className="min-h-20 resize-y text-xs leading-relaxed"
                                    />
                                </div>
                            )}
                        />
                    </div>

                    <Separator />

                    <div className="grid grid-cols-1 gap-3 lg:grid-cols-2">
                        <form.Field
                            name="subjektif.rpd"
                            children={(field) => (
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="anamnesa-rpd">
                                        Riwayat Penyakit Dahulu
                                    </Label>

                                    <Textarea
                                        id="anamnesa-rpd"
                                        rows={3}
                                        value={field.state.value}
                                        onChange={(e) =>
                                            field.handleChange(e.target.value)
                                        }
                                        placeholder="Tuliskan riwayat penyakit dahulu..."
                                        className="min-h-20 resize-y text-xs leading-relaxed"
                                    />
                                </div>
                            )}
                        />

                        <form.Field
                            name="subjektif.rpk"
                            children={(field) => (
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="anamnesa-rpk">
                                        Riwayat Penyakit Keluarga
                                    </Label>

                                    <Textarea
                                        id="anamnesa-rpk"
                                        rows={3}
                                        value={field.state.value}
                                        onChange={(e) =>
                                            field.handleChange(e.target.value)
                                        }
                                        placeholder="Tuliskan riwayat penyakit keluarga..."
                                        className="min-h-20 resize-y text-xs leading-relaxed"
                                    />
                                </div>
                            )}
                        />
                    </div>

                    <Separator />

                    <div className="grid grid-cols-1 gap-3 lg:grid-cols-2">
                        {/* RIWAYAT ALERGI */}
                        <section className="space-y-2">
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
                                                className="h-6 gap-1 px-2 text-[11px] font-medium text-primary"
                                            />
                                        }
                                    >
                                        <Plus className="size-3" />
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
                                            <div className="space-y-1">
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

                                            <div className="space-y-1">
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

                                            <div className="space-y-1">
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

                                            <div className="space-y-1">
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

                                        <DialogFooter className="border-t px-4 py-2.5 sm:justify-end">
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
                                            <TableHead className="h-8 w-24 px-2.5 text-xs font-semibold">
                                                Jenis
                                            </TableHead>
                                            <TableHead className="h-8 px-2.5 text-xs font-semibold">
                                                Alergen
                                            </TableHead>
                                            <TableHead className="h-8 px-2.5 text-xs font-semibold">
                                                Reaksi
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>

                                    <TableBody>
                                        {daftarAlergi.length === 0 ? (
                                            <TableRow className="hover:bg-transparent">
                                                <TableCell
                                                    colSpan={3}
                                                    className="h-16 text-center text-xs text-muted-foreground"
                                                >
                                                    Tidak ada riwayat alergi
                                                    obat &amp; makanan
                                                </TableCell>
                                            </TableRow>
                                        ) : (
                                            daftarAlergi.map((item) => (
                                                <TableRow key={item.id}>
                                                    <TableCell className="px-2.5 py-1.5">
                                                        {item.jenis}
                                                    </TableCell>
                                                    <TableCell className="px-2.5 py-1.5">
                                                        {item.alergen}
                                                    </TableCell>
                                                    <TableCell className="px-2.5 py-1.5">
                                                        {item.reaksi}
                                                    </TableCell>
                                                </TableRow>
                                            ))
                                        )}
                                    </TableBody>
                                </Table>
                            </div>
                        </section>

                        <form.Field
                            name="subjektif.informasiLain"
                            children={(field) => (
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="anamnesa-informasi-lain">
                                        Informasi Lain
                                    </Label>

                                    <Textarea
                                        id="anamnesa-informasi-lain"
                                        rows={3}
                                        value={field.state.value}
                                        onChange={(e) =>
                                            field.handleChange(e.target.value)
                                        }
                                        placeholder="Tuliskan informasi lain..."
                                        className="min-h-20 resize-y text-xs leading-relaxed"
                                    />
                                </div>
                            )}
                        />
                    </div>
                </CardContent>
            </Card>

            {/* OBJEKTIF */}
            <Card className="gap-3 p-3 shadow-none">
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
                    <div className="grid grid-cols-1 gap-2.5 md:grid-cols-2">
                        {pemeriksaanFisikFields.map(({ name, label }) => (
                            <form.Field
                                key={name}
                                name={`objektif.${name}`}
                                children={(field) => (
                                    <div className="flex flex-col gap-1">
                                        <Label htmlFor={`pf-${name}`}>
                                            {label}
                                        </Label>

                                        <Input
                                            id={`pf-${name}`}
                                            value={field.state.value}
                                            onChange={(e) =>
                                                field.handleChange(
                                                    e.target.value,
                                                )
                                            }
                                            placeholder="-"
                                        />
                                    </div>
                                )}
                            />
                        ))}
                    </div>
                </CardContent>
            </Card>
        </form>
    );
}
