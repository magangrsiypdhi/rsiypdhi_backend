import { Separator } from "@base-ui/react";
import { router, usePage } from "@inertiajs/react";
import { Copy, Loader2, Printer } from "lucide-react";
import {
    useCallback,
    useEffect,
    useRef,
    useState,
    type ReactNode,
} from "react";
import { RiwayatKunjunganDetailSkeleton } from "~/components/loading-skeletons";
import { Badge } from "~/components/ui/badge";
import { Button } from "~/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "~/components/ui/card";
import { cn } from "~/lib/utils";
import type {
    DetailRiwayatKunjungan,
    PemeriksaanResult,
    PemeriksaanRsPeriksa,
    PenunjangMedisLabRadiologi,
    ResepAntriItem,
    ResepNoteItem,
    ResepResult,
} from "./types";

type TarifInfo = {
    nomor_sep?: string | null;
    tarif_rs?: number | null;
    tarif_cbg?: number | null;
};

type DetailRiwayatKunjunganWithTarif = DetailRiwayatKunjungan & {
    tarif?: TarifInfo | null;
};

type RenderRiwayatPasienDetailProps = {
    drId: string;
    pasienId: string;
    trxId: string;
    rawat: string;
    onCopyDiagnosa?: (trxId: string) => void;
    onCopyProcedure?: (procedures: string[]) => void;
    onCopyResep?: (resep: ResepResult) => void;
    onCetakLab?: (trxId: string) => void;
    onCetakRadiologi?: (trxId: string) => void;
};

const pick = <T = unknown,>(obj: unknown, ...keys: string[]): T | undefined => {
    if (!obj || typeof obj !== "object") return undefined;
    const rec = obj as Record<string, unknown>;
    for (const k of keys) {
        if (rec[k] !== undefined && rec[k] !== null) return rec[k] as T;
        const lower = k.toLowerCase();
        const upper = k.toUpperCase();
        if (rec[lower] !== undefined && rec[lower] !== null)
            return rec[lower] as T;
        if (rec[upper] !== undefined && rec[upper] !== null)
            return rec[upper] as T;
    }
    return undefined;
};

const isRsPeriksa = (p: PemeriksaanResult): p is PemeriksaanRsPeriksa =>
    !!p &&
    typeof p === "object" &&
    ("pemeriksaan" in p || "PEMERIKSAAN" in (p as Record<string, unknown>));

const isResepNotes = (r: ResepResult): r is ResepNoteItem[] => Array.isArray(r);

const isResepAntri = (r: ResepResult): r is ResepAntriItem =>
    !!r &&
    !Array.isArray(r) &&
    ("resep" in r || "RESEP" in (r as Record<string, unknown>));

const formatLabel = (key: string) =>
    key
        .replace(/_/g, " ")
        .toLowerCase()
        .replace(/^\w/, (c) => c.toUpperCase());

const formatValue = (value: unknown) =>
    typeof value === "object" ? JSON.stringify(value) : String(value);

const hasValue = (value: unknown) =>
    value !== null && value !== undefined && value !== "";

const formatRupiah = (value?: number | null) =>
    new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        maximumFractionDigits: 0,
    }).format(Number(value ?? 0));

function Empty({ text = "Tidak ada data" }: { text?: string }) {
    return <p className="text-muted-foreground italic">{text}</p>;
}

type SectionProps = {
    title: string;
    count?: number;
    tone?: "default" | "danger";
    className?: string;
    actions?: ReactNode;
    children: ReactNode;
};

function Section({
    title,
    count,
    tone = "default",
    className,
    actions,
    children,
}: SectionProps) {
    const danger = tone === "danger";

    return (
        <Card
            className={cn(
                "gap-2 rounded-md p-3 leading-relaxed",
                danger
                    ? "border-destructive/25 bg-background"
                    : "bg-background",
                className,
            )}
        >
            <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0">
                <CardTitle
                    className={cn("text-sm", danger && "text-destructive")}
                >
                    {title}
                </CardTitle>
                <div className="flex items-center gap-1.5">
                    {actions}
                    {count !== undefined && (
                        <Badge
                            variant="outline"
                            className="font-mono text-2xs text-primary"
                        >
                            {count}
                        </Badge>
                    )}
                </div>
            </CardHeader>
            <Separator className={cn(danger && "bg-destructive/20")} />
            <CardContent className="space-y-1.5 text-foreground">
                {children}
            </CardContent>
        </Card>
    );
}

function RecordList({ items }: { items: Record<string, unknown>[] }) {
    if (items.length === 0) return <Empty />;

    return (
        <>
            {items.map((item, index) => {
                const entries = Object.entries(item).filter(([, v]) =>
                    hasValue(v),
                );

                return (
                    <div key={index} className="space-y-0.5">
                        {index > 0 && <Separator className="my-2" />}
                        {entries.map(([key, value]) => (
                            <p key={key}>
                                <span className="font-medium text-muted-foreground">
                                    {formatLabel(key)}:
                                </span>{" "}
                                {formatValue(value)}
                            </p>
                        ))}
                    </div>
                );
            })}
        </>
    );
}

type DetailKunjunganPayload = {
    trx_id: string;
    detail: DetailRiwayatKunjunganWithTarif;
    penunjang: PenunjangMedisLabRadiologi;
};

export default function RenderRiwayatPasienDetail(
    props: RenderRiwayatPasienDetailProps,
) {
    const { props: pageProps } = usePage<{
        detailKunjungan?: DetailKunjunganPayload | null;
    }>();

    const [cachedEntry, setCachedEntry] =
        useState<DetailKunjunganPayload | null>(() =>
            pageProps.detailKunjungan?.trx_id === props.trxId
                ? pageProps.detailKunjungan
                : null,
        );
    const [isFetching, setIsFetching] = useState(false);
    const [isError, setIsError] = useState(false);
    const lastRequestedTrxRef = useRef<string | null>(
        pageProps.detailKunjungan?.trx_id === props.trxId ? props.trxId : null,
    );

    useEffect(() => {
        if (pageProps.detailKunjungan?.trx_id === props.trxId) {
            setCachedEntry(pageProps.detailKunjungan);
            setIsError(false);
        }
    }, [pageProps.detailKunjungan, props.trxId]);

    const loadDetail = useCallback(() => {
        lastRequestedTrxRef.current = props.trxId;
        router.reload({
            data: {
                trx_id: props.trxId,
                pasien_id: props.pasienId,
                rawat: props.rawat,
                dr_id: props.drId,
            },
            only: ["detailKunjungan"],
            onStart: () => {
                setIsFetching(true);
                setIsError(false);
            },
            onFinish: () => setIsFetching(false),
            onError: () => {
                lastRequestedTrxRef.current = null;
                setIsError(true);
            },
        });
    }, [props.trxId, props.pasienId, props.rawat, props.drId]);

    useEffect(() => {
        if (
            props.trxId &&
            cachedEntry?.trx_id !== props.trxId &&
            lastRequestedTrxRef.current !== props.trxId
        ) {
            loadDetail();
        }
    }, [cachedEntry?.trx_id, props.trxId, loadDetail]);

    const detail =
        cachedEntry?.trx_id === props.trxId ? cachedEntry.detail : undefined;
    const penunjangLabRadiologiData =
        cachedEntry?.trx_id === props.trxId ? cachedEntry.penunjang : undefined;
    const isLoadingPenunjang = isFetching && !penunjangLabRadiologiData;

    if (isFetching && !detail) return <RiwayatKunjunganDetailSkeleton />;

    if (isError || !detail) {
        return (
            <Card className="flex flex-col items-start gap-2 rounded-md border-destructive/25 p-3">
                <p className="text-destructive text-sm">
                    Gagal memuat detail kunjungan.
                </p>
                <Button
                    size="sm"
                    variant="outline"
                    onClick={loadDetail}
                    disabled={isFetching}
                >
                    {isFetching && (
                        <Loader2 className="mr-2 size-3 animate-spin" />
                    )}
                    Coba lagi
                </Button>
            </Card>
        );
    }

    const {
        pemeriksaan,
        tindakan = [],
        prosedur = { dokter: [], coding: [] },
        diagnosa = { dokter: [], coding: [] },
        resep,
        catatan_pasien = [],
        alergi,
        penunjang_lain = [],
        tarif,
    } = detail;

    const rsPeriksa = isRsPeriksa(pemeriksaan) ? pemeriksaan : null;
    const namaDokterPemeriksaan = pick<string>(rsPeriksa, "name");
    const teksPemeriksaan = pick<string>(rsPeriksa, "pemeriksaan");
    const namaDokterFallback = pick<string>(pemeriksaan, "dokter");

    const rehabItems = rsPeriksa
        ? [
              {
                  label: "Anjuran Rehabilitasi",
                  value: pick<string>(rsPeriksa, "rehab_anjuran"),
              },
              {
                  label: "Evaluasi",
                  value: pick<string>(rsPeriksa, "rehab_evaluasi"),
              },
              {
                  label: "Suspek PAK",
                  value: pick<string>(rsPeriksa, "rehab_suspek_penyakit_kerja"),
              },
              {
                  label: "Frekuensi Siklus",
                  value: pick<string>(
                      rsPeriksa,
                      "rehab_frekuensi_tindakan_siklus",
                  ),
              },
              {
                  label: "Tindakan Rehabilitasi",
                  value: pick<string>(rsPeriksa, "rehab_tindakan"),
              },
          ].filter((i) => hasValue(i.value))
        : [];

    const diagnosaDokter = diagnosa.dokter ?? [];
    const diagnosaCoding = diagnosa.coding ?? [];
    const diagnosaGroups = [
        { tipe: "Dokter", items: diagnosaDokter },
        { tipe: "Coding", items: diagnosaCoding },
    ];
    const totalDiagnosa = diagnosaDokter.length + diagnosaCoding.length;

    const prosedurDokter = prosedur.dokter ?? [];
    const prosedurCoding = prosedur.coding ?? [];
    const prosedurGroups = [
        { tipe: "Dokter", items: prosedurDokter },
        { tipe: "Coding", items: prosedurCoding },
    ];
    const totalProsedur = prosedurDokter.length + prosedurCoding.length;

    const resepAntriText = isResepAntri(resep)
        ? pick<string>(resep, "resep")
        : undefined;
    const hasResep = isResepNotes(resep)
        ? resep.length > 0
        : Boolean(resepAntriText);

    const teksAlergi = pick<string>(alergi, "alergi");

    const labItems = penunjangLabRadiologiData?.lab ?? [];
    const radItems = penunjangLabRadiologiData?.radiologi ?? [];

    const tarifRs = Number(tarif?.tarif_rs ?? 0);
    const tarifCbg = Number(tarif?.tarif_cbg ?? 0);
    const hasTarifCbg = tarifCbg > 0;
    const isOverCbg = hasTarifCbg && tarifRs > tarifCbg;
    const isUnderCbg = hasTarifCbg && tarifRs < tarifCbg;
    const isEqualCbg = hasTarifCbg && tarifRs === tarifCbg;

    return (
        <div className="space-y-2">
            {isFetching && (
                <div className="flex items-center gap-1.5 text-muted-foreground text-xs">
                    <Loader2 className="size-3 animate-spin" />
                    Memperbarui data...
                </div>
            )}

            <div className="grid grid-cols-1 gap-2 lg:grid-cols-2">
                <Section title="Pemeriksaan" className="lg:col-span-2">
                    {rsPeriksa ? (
                        <>
                            {namaDokterPemeriksaan && (
                                <p className="font-mono text-2xs text-muted-foreground">
                                    {namaDokterPemeriksaan}
                                </p>
                            )}
                            {teksPemeriksaan ? (
                                <p className="whitespace-pre-line">
                                    {teksPemeriksaan}
                                </p>
                            ) : (
                                <Empty />
                            )}
                            {rehabItems.length > 0 && (
                                <div className="mt-2 space-y-0.5 border-t pt-2">
                                    {rehabItems.map((item) => (
                                        <p key={item.label}>
                                            <span className="font-medium text-muted-foreground">
                                                {item.label}:
                                            </span>{" "}
                                            {item.value}
                                        </p>
                                    ))}
                                </div>
                            )}
                        </>
                    ) : namaDokterFallback ? (
                        <p>
                            <span className="font-medium text-muted-foreground">
                                Dokter:
                            </span>{" "}
                            {namaDokterFallback}
                        </p>
                    ) : (
                        <Empty />
                    )}
                </Section>

                <Section title="Alergi" tone="danger">
                    {teksAlergi ? (
                        <p>{teksAlergi}</p>
                    ) : (
                        <Empty text="Tidak ada data alergi" />
                    )}
                </Section>

                <Section title="Catatan Pasien" count={catatan_pasien.length}>
                    <RecordList items={catatan_pasien} />
                </Section>

                <Section
                    title="Diagnosa"
                    count={totalDiagnosa}
                    actions={
                        props.onCopyDiagnosa && diagnosaDokter.length > 0 ? (
                            <Button
                                size="sm"
                                variant="outline"
                                className="h-6 px-2 text-2xs"
                                onClick={() =>
                                    props.onCopyDiagnosa?.(props.trxId)
                                }
                            >
                                <Copy className="mr-1 size-3" />
                                Gunakan Diagnosa
                            </Button>
                        ) : null
                    }
                >
                    {totalDiagnosa === 0 ? (
                        <Empty />
                    ) : (
                        diagnosaGroups.map(({ tipe, items }) =>
                            items.map((d, index) => (
                                <div
                                    key={`${tipe}-${index}`}
                                    className="flex flex-wrap items-baseline justify-between gap-1.5"
                                >
                                    <p>
                                        {index + 1}.{" "}
                                        {pick<string>(d, "diagnosa") ??
                                            "Tidak ada"}
                                    </p>
                                    <Badge
                                        variant="outline"
                                        className="h-5 px-1.5 text-2xs"
                                    >
                                        {tipe}
                                    </Badge>
                                </div>
                            )),
                        )
                    )}
                </Section>

                <Section
                    title="Prosedur"
                    count={totalProsedur}
                    actions={
                        props.onCopyProcedure && prosedurDokter.length > 0 ? (
                            <Button
                                size="sm"
                                variant="outline"
                                className="h-6 px-2 text-2xs"
                                onClick={() =>
                                    props.onCopyProcedure?.(
                                        prosedurDokter
                                            .map(
                                                (p) =>
                                                    pick<string>(p, "nama") ??
                                                    "",
                                            )
                                            .filter(Boolean),
                                    )
                                }
                            >
                                <Copy className="mr-1 size-3" />
                                Gunakan Prosedur
                            </Button>
                        ) : null
                    }
                >
                    {totalProsedur === 0 ? (
                        <Empty />
                    ) : (
                        prosedurGroups.map(({ tipe, items }) =>
                            items.map((p, index) => {
                                const icd9 = pick<string>(p, "icd9");
                                const nama = pick<string>(p, "nama");
                                const nmDokter = pick<string>(p, "nmdokter");
                                const modidate = pick<string>(p, "modidate");

                                return (
                                    <div
                                        key={`${tipe}-${index}`}
                                        className="space-y-0.5"
                                    >
                                        <div className="flex flex-wrap items-baseline justify-between gap-1.5">
                                            <p>
                                                {icd9 && (
                                                    <span className="font-mono font-medium text-primary">
                                                        [{icd9}]
                                                    </span>
                                                )}{" "}
                                                {nama ?? "Tidak ada"}
                                            </p>
                                            <Badge
                                                variant="outline"
                                                className="h-5 px-1.5 text-2xs"
                                            >
                                                {tipe}
                                            </Badge>
                                        </div>
                                        {(nmDokter || modidate) && (
                                            <p className="font-mono text-2xs text-muted-foreground">
                                                {[nmDokter, modidate]
                                                    .filter(Boolean)
                                                    .join(" • ")}
                                            </p>
                                        )}
                                    </div>
                                );
                            }),
                        )
                    )}
                </Section>

                <Section title="Tindakan Medis" count={tindakan.length}>
                    {tindakan.length === 0 ? (
                        <Empty />
                    ) : (
                        tindakan.map((t, index) => {
                            const kode = pick<string>(t, "tindakan");
                            const nama = pick<string>(t, "tindakan_name");
                            const petugas = pick<string>(t, "petugas_name");
                            const waktu = pick<string>(t, "date_time");
                            const note = pick<string>(t, "note");

                            return (
                                <div
                                    key={`${kode ?? "t"}-${index}`}
                                    className="space-y-0.5"
                                >
                                    {index > 0 && (
                                        <Separator className="my-2" />
                                    )}
                                    <p className="font-semibold">
                                        {nama ?? kode ?? ""}
                                    </p>
                                    {(petugas || waktu) && (
                                        <p className="font-mono text-2xs text-muted-foreground">
                                            {[petugas, waktu]
                                                .filter(Boolean)
                                                .join(" • ")}
                                        </p>
                                    )}
                                    {note && (
                                        <p className="text-muted-foreground">
                                            {note}
                                        </p>
                                    )}
                                </div>
                            );
                        })
                    )}
                </Section>

                <Section
                    title="e-Resep"
                    count={
                        isResepNotes(resep)
                            ? resep.length
                            : resepAntriText
                              ? 1
                              : 0
                    }
                    actions={
                        props.onCopyResep && hasResep ? (
                            <Button
                                size="sm"
                                variant="outline"
                                className="h-6 px-2 text-2xs"
                                onClick={() => props.onCopyResep?.(resep)}
                            >
                                <Copy className="mr-1 size-3" />
                                Gunakan Resep
                            </Button>
                        ) : null
                    }
                >
                    {isResepNotes(resep) ? (
                        resep.length === 0 ? (
                            <Empty />
                        ) : (
                            resep.map((r, index) => (
                                <div key={index} className="space-y-0.5">
                                    {index > 0 && (
                                        <Separator className="my-2" />
                                    )}
                                    <p className="whitespace-pre-line">
                                        {pick<string>(r, "note") ?? ""}
                                    </p>
                                </div>
                            ))
                        )
                    ) : resepAntriText ? (
                        <p className="whitespace-pre-line">{resepAntriText}</p>
                    ) : (
                        <Empty />
                    )}
                </Section>

                {!isLoadingPenunjang && penunjangLabRadiologiData && (
                    <Section
                        title="Laboratorium"
                        count={labItems.length}
                        actions={
                            props.onCetakLab && labItems.length > 0 ? (
                                <Button
                                    size="sm"
                                    variant="outline"
                                    className="h-6 px-2 text-2xs"
                                    onClick={() =>
                                        props.onCetakLab?.(props.trxId)
                                    }
                                >
                                    <Printer className="mr-1 size-3" />
                                    Cetak Lab
                                </Button>
                            ) : null
                        }
                    >
                        {labItems.length === 0 ? (
                            <Empty />
                        ) : (
                            labItems.map((item, index) => {
                                const labCode = pick<string>(item, "lab_code");
                                const seqNo = pick<string | number>(
                                    item,
                                    "seq_no",
                                );
                                const name = pick<string>(item, "name");
                                const dokterName = pick<string>(
                                    item,
                                    "dokter_name",
                                );
                                const perawatName = pick<string>(
                                    item,
                                    "perawat_name",
                                );
                                const modidate = pick<string>(item, "modidate");
                                const note = pick<string>(item, "note");

                                return (
                                    <div
                                        key={`${labCode ?? "lab"}-${seqNo ?? index}-${index}`}
                                        className="space-y-0.5"
                                    >
                                        {index > 0 && (
                                            <Separator className="my-2" />
                                        )}
                                        <p className="font-semibold">
                                            {labCode && (
                                                <span className="text-primary">
                                                    [{labCode}]
                                                </span>
                                            )}{" "}
                                            {name}
                                        </p>
                                        {dokterName && (
                                            <p>
                                                <span className="font-medium text-muted-foreground">
                                                    Dokter:
                                                </span>{" "}
                                                {dokterName}
                                            </p>
                                        )}
                                        {perawatName && (
                                            <p>
                                                <span className="font-medium text-muted-foreground">
                                                    Perawat:
                                                </span>{" "}
                                                {perawatName}
                                            </p>
                                        )}
                                        {modidate && (
                                            <p>
                                                <span className="font-medium text-muted-foreground">
                                                    Tanggal:
                                                </span>{" "}
                                                {modidate}
                                            </p>
                                        )}
                                        {note && (
                                            <p className="whitespace-pre-line">
                                                <span className="font-medium text-muted-foreground">
                                                    Catatan:
                                                </span>{" "}
                                                {note}
                                            </p>
                                        )}
                                    </div>
                                );
                            })
                        )}
                    </Section>
                )}

                {!isLoadingPenunjang && penunjangLabRadiologiData && (
                    <Section
                        title="Radiologi"
                        count={radItems.length}
                        actions={
                            props.onCetakRadiologi && radItems.length > 0 ? (
                                <Button
                                    size="sm"
                                    variant="outline"
                                    className="h-6 px-2 text-2xs"
                                    onClick={() =>
                                        props.onCetakRadiologi?.(props.trxId)
                                    }
                                >
                                    <Printer className="mr-1 size-3" />
                                    Cetak Radiologi
                                </Button>
                            ) : null
                        }
                    >
                        {radItems.length === 0 ? (
                            <Empty />
                        ) : (
                            radItems.map((item, index) => {
                                const kode = pick<string>(
                                    item,
                                    "radio_id",
                                    "lab_code",
                                );
                                const seqNo = pick<string | number>(
                                    item,
                                    "seq_no",
                                );
                                const name = pick<string>(item, "name");
                                const dokterName = pick<string>(
                                    item,
                                    "dokter_name",
                                );
                                const perawatName = pick<string>(
                                    item,
                                    "perawat_name",
                                );
                                const modidate = pick<string>(item, "modidate");
                                const note = pick<string>(item, "note");

                                return (
                                    <div
                                        key={`${kode ?? "rad"}-${seqNo ?? index}-${index}`}
                                        className="space-y-0.5"
                                    >
                                        {index > 0 && (
                                            <Separator className="my-2" />
                                        )}
                                        <p className="font-semibold">
                                            {kode && (
                                                <span className="text-primary">
                                                    [{kode}]
                                                </span>
                                            )}{" "}
                                            {name}
                                        </p>
                                        {dokterName && (
                                            <p>
                                                <span className="font-medium text-muted-foreground">
                                                    Dokter:
                                                </span>{" "}
                                                {dokterName}
                                            </p>
                                        )}
                                        {perawatName && (
                                            <p>
                                                <span className="font-medium text-muted-foreground">
                                                    Perawat:
                                                </span>{" "}
                                                {perawatName}
                                            </p>
                                        )}
                                        {modidate && (
                                            <p>
                                                <span className="font-medium text-muted-foreground">
                                                    Tanggal:
                                                </span>{" "}
                                                {modidate}
                                            </p>
                                        )}
                                        {note && (
                                            <p className="whitespace-pre-line">
                                                <span className="font-medium text-muted-foreground">
                                                    Catatan:
                                                </span>{" "}
                                                {note}
                                            </p>
                                        )}
                                    </div>
                                );
                            })
                        )}
                    </Section>
                )}

                <Section
                    title="Penunjang Lain"
                    count={penunjang_lain.length}
                    className="lg:col-span-2"
                >
                    <RecordList items={penunjang_lain} />
                </Section>

                <Section title="Tarif RS & INA CBG's" className="lg:col-span-2">
                    <div className="grid grid-cols-1 gap-2 sm:grid-cols-3">
                        <div>
                            <p className="text-2xs text-muted-foreground">
                                Nomor SEP
                            </p>
                            <p className="font-mono font-medium">
                                {tarif?.nomor_sep || "Belum ada SEP"}
                            </p>
                        </div>
                        <div>
                            <p className="text-2xs text-muted-foreground">
                                Tarif RS
                            </p>
                            <p className="font-mono font-semibold">
                                {formatRupiah(tarifRs)}
                            </p>
                        </div>
                        <div>
                            <p className="text-2xs text-muted-foreground">
                                Tarif INA CBG's
                            </p>
                            <p
                                className={cn(
                                    "font-mono font-semibold text-foreground",
                                    isOverCbg && "text-[rgb(220,38,38)]",
                                    isUnderCbg && "text-[rgb(22,163,74)]",
                                    isEqualCbg && "text-blue-600",
                                )}
                            >
                                {formatRupiah(tarifCbg)}
                            </p>
                        </div>
                    </div>
                </Section>
            </div>
        </div>
    );
}
