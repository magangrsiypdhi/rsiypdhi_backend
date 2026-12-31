import { usePage } from "@inertiajs/react";
import {
    Activity,
    Calendar,
    CheckCircle2,
    FileText,
    FlaskConical,
    HeartPulse,
    History,
    Printer,
    Radiation,
    Send,
    Stethoscope,
} from "lucide-react";
import { useEntryPemeriksaan } from "../../context/entry-pemeriksaan-context";
import { Badge } from "~/components/ui/badge";
import { Button } from "~/components/ui/button";
import {
    Card,
    CardAction,
    CardContent,
    CardHeader,
    CardTitle,
} from "~/components/ui/card";
import { Separator } from "~/components/ui/separator";
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from "~/components/ui/table";
import { HARDCODED_PEMERIKSAAN_STATE } from "../persistance/mock-data";

const PENUNJANG_ORDERS = [
    {
        title: "Order Laboratorium",
        description: "Patologi Klinik & PA",
        icon: FlaskConical,
    },
    {
        title: "Order Radiologi",
        description: "Rontgen, USG & CT-Scan",
        icon: Radiation,
    },
    {
        title: "Order & Bacaan EKG",
        description: "Elektrokardiografi",
        icon: Activity,
    },
    {
        title: "Echocardiography",
        description: "Pemeriksaan Jantung",
        icon: HeartPulse,
    },
] as const;

const KONSUL_SURAT_ACTIONS = [
    {
        label: "Buat / Jawab Konsul Internal",
        icon: Send,
        iconClass: "text-primary",
    },
    {
        label: "Inden Jadwal Operasi (OK)",
        icon: Calendar,
        iconClass: "text-primary",
    },
    {
        label: "Cetak Surat Kontrol / SKDP",
        icon: Printer,
        iconClass: "text-muted-foreground",
    },
    {
        label: "Surat Keterangan Sehat",
        icon: CheckCircle2,
        iconClass: "text-muted-foreground",
    },
    {
        label: "Surat Keterangan Sakit",
        icon: FileText,
        iconClass: "text-muted-foreground",
    },
] as const;

const HARDCODED_RIWAYAT_KUNJUNGAN = [
    {
        id: "kunj-1",
        tanggal: "12 Nov 2026",
        poliDokter: "Poli Penyakit Dalam - dr. Ahmad, Sp.PD",
        diagnosaUtama: "Hypertension (I10)",
    },
    {
        id: "kunj-2",
        tanggal: "28 Okt 2026",
        poliDokter: "Poli Penyakit Dalam - dr. Ahmad, Sp.PD",
        diagnosaUtama: "Chronic gastritis, unspecified (K29.5)",
    },
];

export default function PenunjangHistori() {
    const { state } = useEntryPemeriksaan();
    const { props } = usePage<{
        historiKunjungan?: Array<{
            trx_id: string;
            tanggal: string;
            nama_dokter: string;
            nama_poli: string;
        }>;
    }>();

    const isPoliJiwa = state.poliId === "PO21";
    const riwayatKunjungan = props.historiKunjungan ?? [];

    return (
        <div className="space-y-3 p-px text-xs">
            {/* CARD 1: PERMINTAAN PEMERIKSAAN PENUNJANG - 1 LAPISAN */}
            <Card size="sm">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0">
                    <CardTitle className="flex items-center gap-2">
                        <FlaskConical className="size-4 shrink-0 text-primary" />
                        <span>Permintaan Pemeriksaan Penunjang</span>
                    </CardTitle>
                    <CardAction>
                        <Badge
                            variant="outline"
                            className="font-mono text-2xs text-primary"
                        >
                            Penunjang
                        </Badge>
                    </CardAction>
                </CardHeader>

                <Separator />

                <CardContent>
                    <div className="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        {PENUNJANG_ORDERS.map(
                            ({ title, description, icon: Icon }) => (
                                <Button
                                    key={title}
                                    type="button"
                                    variant="outline"
                                    className="h-auto flex-col items-start gap-1.5 p-2.5 text-left"
                                >
                                    <Icon className="size-4 text-primary" />
                                    <div>
                                        <div className="text-xs font-semibold text-foreground">
                                            {title}
                                        </div>
                                        <div className="text-2xs font-normal text-muted-foreground">
                                            {description}
                                        </div>
                                    </div>
                                </Button>
                            ),
                        )}
                    </div>
                </CardContent>
            </Card>

            {/* CARD 2: KONSULTASI INTERNAL, JADWAL & CETAK SURAT - 1 LAPISAN */}
            <Card size="sm">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0">
                    <CardTitle className="flex items-center gap-2">
                        <Send className="size-4 shrink-0 text-primary" />
                        <span>
                            Konsultasi Internal, Jadwal &amp; Cetak Surat
                        </span>
                    </CardTitle>
                    <CardAction>
                        <Badge
                            variant="outline"
                            className="font-mono text-2xs text-primary"
                        >
                            Administrasi
                        </Badge>
                    </CardAction>
                </CardHeader>

                <Separator />

                <CardContent>
                    <div className="flex flex-wrap gap-2">
                        {KONSUL_SURAT_ACTIONS.map(
                            ({ label, icon: Icon, iconClass }) => (
                                <Button
                                    key={label}
                                    type="button"
                                    variant="outline"
                                    size="xs"
                                    className="h-8 gap-1.5 px-2.5 text-xs font-medium"
                                >
                                    <Icon className={`size-3.5 ${iconClass}`} />
                                    <span>{label}</span>
                                </Button>
                            ),
                        )}

                        {isPoliJiwa && (
                            <Button
                                type="button"
                                variant="outline"
                                size="xs"
                                className="h-8 gap-1.5 border-primary/25 bg-primary/10 px-2.5 text-xs font-medium text-primary hover:bg-primary/10"
                            >
                                <Stethoscope className="size-3.5 text-primary" />
                                <span>Form Psikoterapi Jiwa</span>
                            </Button>
                        )}
                    </div>
                </CardContent>
            </Card>

            {/* CARD 3: RIWAYAT KUNJUNGAN PASIEN - 1 LAPISAN */}
            <Card size="sm">
                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0">
                    <CardTitle className="flex items-center gap-2">
                        <History className="size-4 shrink-0 text-primary" />
                        <span>Riwayat Kunjungan Pasien</span>
                    </CardTitle>
                    <CardAction>
                        <Button
                            type="button"
                            variant="outline"
                            size="xs"
                            className="h-7 gap-1 px-2.5 text-xs"
                        >
                            <History className="size-3.5 text-primary" />
                            <span>Lihat Semua Hasil Penunjang</span>
                        </Button>
                    </CardAction>
                </CardHeader>

                <Separator />

                <CardContent>
                    <div className="overflow-hidden rounded-md border">
                        <Table>
                            <TableHeader className="bg-muted/40">
                                <TableRow className="hover:bg-transparent">
                                    <TableHead className="h-8 w-28 px-2.5 text-xs font-semibold">
                                        Tanggal
                                    </TableHead>
                                    <TableHead className="h-8 px-2.5 text-xs font-semibold">
                                        Poliklinik / Dokter
                                    </TableHead>
                                    <TableHead className="h-8 px-2.5 text-xs font-semibold">
                                        Diagnosa Utama
                                    </TableHead>
                                    <TableHead className="h-8 w-24 px-2.5 text-right text-xs font-semibold">
                                        Resep
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {riwayatKunjungan.length > 0 ? (
                                    riwayatKunjungan.map((item) => (
                                        <TableRow key={item.trx_id}>
                                            <TableCell className="px-2.5 py-1.5 font-mono text-xs">
                                                {item.tanggal}
                                            </TableCell>
                                            <TableCell className="px-2.5 py-1.5 text-xs font-medium">
                                                {[
                                                    item.nama_poli,
                                                    item.nama_dokter,
                                                ]
                                                    .filter(Boolean)
                                                    .join(" - ") || "-"}
                                            </TableCell>
                                            <TableCell className="px-2.5 py-1.5 text-xs text-muted-foreground">
                                                {item.trx_id}
                                            </TableCell>
                                            <TableCell className="px-2.5 py-1.5 text-right">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="xs"
                                                    className="h-6 px-2 text-2xs font-medium text-primary"
                                                >
                                                    Lihat Resep
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                ) : (
                                    <TableRow className="hover:bg-transparent">
                                        <TableCell
                                            colSpan={4}
                                            className="h-16 text-center text-xs text-muted-foreground"
                                        >
                                            Belum ada riwayat kunjungan pasien.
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
