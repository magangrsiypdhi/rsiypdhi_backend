import { Separator } from "@base-ui/react";
import { router, usePage } from "@inertiajs/react";
import { Loader2 } from "lucide-react";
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
import { parseAlergiText } from "~/modules/pasien/detail/entry-pemeriksaan/tabs/anamnesa/utils";
import type {
    DetailRiwayatKunjungan,
    PemeriksaanResult,
    PemeriksaanRsPeriksa,
    PenunjangMedisLabRadiologi,
    ResepAntriItem,
    ResepNoteItem,
    ResepResult,
    TarifKunjungan,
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

const formatTarif = (value: string | number | null | undefined) => {
    if (value === null || value === undefined || value === "") return "-";

    const amount = Number(value);

    return Number.isNaN(amount)
        ? String(value)
        : new Intl.NumberFormat("id-ID", {
              maximumFractionDigits: 2,
          }).format(amount);
};

function Empty({ text = "Tidak ada data" }: { text?: string }) {
    return <p className="text-muted-foreground italic">{text}</p>;
}

const COLLAPSED_MAX_HEIGHT = 96; // 96px (setara max-h-24)

const dokterBadgeClass =
    "border-yellow-400 bg-yellow-100 text-yellow-800 dark:border-yellow-500/30 dark:bg-yellow-500/15 dark:text-yellow-300";

type SectionProps = {
    title: string;
    count?: number;
    tone?: "default" | "danger";
    className?: string;
    defaultExpanded?: boolean;
    children: ReactNode;
};

function Section({
    title,
    count,
    tone = "default",
    className,
    defaultExpanded = false,
    children,
}: SectionProps) {
    const danger = tone === "danger";
    const [expanded, setExpanded] = useState(defaultExpanded);
    const [isOverflowing, setIsOverflowing] = useState(false);
    const contentRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        const el = contentRef.current;
        if (!el) return;

        const checkOverflow = () => {
            setIsOverflowing(el.scrollHeight > COLLAPSED_MAX_HEIGHT);
        };

        checkOverflow();

        const observer = new ResizeObserver(checkOverflow);
        observer.observe(el);

        return () => observer.disconnect();
    }, [children]);

    const handleToggle = (e: React.MouseEvent<HTMLButtonElement>) => {
        e.stopPropagation();
        setExpanded((prev) => !prev);
    };

    const showCollapsedState = isOverflowing && !expanded;

    return (
        <Card
            className={cn(
                "gap-2 rounded-md p leading-relaxed",
                danger
                    ? "border-destructive/25 bg-background"
                    : "bg-background",
                className,
            )}
            onClick={(e) => e.stopPropagation()}
        >
            <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0">
                <CardTitle
                    className={cn("text-sm", danger && "text-destructive")}
                >
                    {title}
                </CardTitle>

                {count !== undefined && (
                    <Badge
                        variant="outline"
                        className="font-mono text-2xs text-primary"
                    >
                        {count}
                    </Badge>
                )}
            </CardHeader>

            <Separator className={cn(danger && "bg-destructive/20")} />

            <CardContent className="relative text-foreground pb-2">
                <div
                    ref={contentRef}
                    style={{
                        maxHeight: showCollapsedState
                            ? `${COLLAPSED_MAX_HEIGHT}px`
                            : undefined,
                    }}
                    className="space-y-1.5 overflow-hidden transition-all duration-200"
                >
                    {children}
                </div>

                {showCollapsedState && (
                    <div
                        className="pointer-events-none absolute inset-x-0 bottom-0 h-10 bg-gradient-to-t from-background to-transparent"
                        aria-hidden="true"
                    />
                )}
            </CardContent>

            {isOverflowing && (
                <div className="px-3">
                    <Button
                        variant="ghost"
                        className="w-full flex items-center justify-center"
                        type="button"
                        onClick={handleToggle}
                    >
                        {showCollapsedState ? "Selengkapnya" : "Tutup"}
                    </Button>
                </div>
            )}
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
    detail: DetailRiwayatKunjungan;
    tarif?: TarifKunjungan;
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
                detail_dr_id: props.drId,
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

    const detail = cachedEntry?.detail;
    const tarif = cachedEntry?.tarif;
    const penunjangLabRadiologiData = cachedEntry?.penunjang;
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
    const alergiList = parseAlergiText(alergi?.alergi);
    const namaDokterFallback =
        pemeriksaan && "dokter" in pemeriksaan ? pemeriksaan.dokter : null;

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
                {/* Baris 1: Pemeriksaan (Full width) */}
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

                {/* Baris 2: Alergi | Catatan Pasien */}
                <Section title="Alergi" tone="danger" count={alergiList.length}>
                    {alergiList.length === 0 ? (
                        <Empty text="Tidak ada data alergi" />
                    ) : (
                        <div className="divide-y divide-destructive/20">
                            {alergiList.map((item) => (
                                <div
                                    key={item.id}
                                    className="space-y-0.5 py-2 first:pt-0 last:pb-0"
                                >
                                    {hasValue(item.jenisAlergi) && (
                                        <p>
                                            <span className="font-medium text-muted-foreground">
                                                Jenis alergi:
                                            </span>{" "}
                                            {item.jenisAlergi}
                                        </p>
                                    )}
                                    {hasValue(item.pemicu) && (
                                        <p>
                                            <span className="font-medium text-muted-foreground">
                                                Pemicu:
                                            </span>{" "}
                                            {item.pemicu}
                                        </p>
                                    )}
                                    {hasValue(item.reaksi) && (
                                        <p>
                                            <span className="font-medium text-muted-foreground">
                                                Reaksi:
                                            </span>{" "}
                                            {item.reaksi}
                                        </p>
                                    )}
                                    {hasValue(item.keterangan) && (
                                        <p>
                                            <span className="font-medium text-muted-foreground">
                                                Keterangan:
                                            </span>{" "}
                                            {item.keterangan}
                                        </p>
                                    )}
                                </div>
                            ))}
                        </div>
                    )}
                </Section>

                <Section title="Catatan Pasien" count={catatan_pasien.length}>
                    <RecordList items={catatan_pasien} />
                </Section>

                {/* Baris 3: Diagnosa | Prosedur */}
                <Section title="Diagnosa" count={totalDiagnosa}>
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
                                        className={cn(
                                            "h-5 px-1.5 text-2xs",
                                            tipe === "Dokter" &&
                                                dokterBadgeClass,
                                        )}
                                    >
                                        {tipe}
                                    </Badge>
                                </div>
                            )),
                        )
                    )}
                </Section>

                <Section title="Prosedur" count={totalProsedur}>
                    {totalProsedur === 0 ? (
                        <Empty />
                    ) : (
                        prosedurGroups.map(({ tipe, items }) =>
                            items.map((p, index) => (
                                <div
                                    key={`${tipe}-${index}`}
                                    className="space-y-0.5"
                                >
                                    <div className="flex flex-wrap items-baseline justify-between gap-1.5">
                                        <p>
                                            {p.icd9 && (
                                                <span className="font-mono font-medium text-primary">
                                                    [{p.icd9}]
                                                </span>
                                            )}{" "}
                                            {p.nama ?? "-"}
                                        </p>
                                        <Badge
                                            variant="outline"
                                            className={cn(
                                                "h-5 px-1.5 text-2xs",
                                                tipe === "Dokter" &&
                                                    dokterBadgeClass,
                                            )}
                                        >
                                            {tipe}
                                        </Badge>
                                    </div>
                                    {(p.nmdokter || p.modidate) && (
                                        <p className="font-mono text-2xs text-muted-foreground">
                                            {[p.nmdokter, p.modidate]
                                                .filter(Boolean)
                                                .join(" • ")}
                                        </p>
                                    )}
                                </div>
                            )),
                        )
                    )}
                </Section>

                {/* Baris 4: Tindakan Medis | e-Resep */}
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

                {/* Baris 5: Laboratorium | Radiologi (selalu berpasangan) */}
                {!isLoadingPenunjang && penunjangLabRadiologiData && (
                    <>
                        <Section
                            title="Laboratorium"
                            count={penunjangLabRadiologiData.lab.length}
                        >
                            {penunjangLabRadiologiData.lab.length === 0 ? (
                                <Empty />
                            ) : (
                                penunjangLabRadiologiData.lab.map(
                                    (item, index) => (
                                        <div
                                            key={`${item.lab_code}-${item.seq_no}-${index}`}
                                            className="space-y-0.5"
                                        >
                                            {index > 0 && (
                                                <Separator className="my-2" />
                                            )}
                                            <p className="font-semibold">
                                                <span className="text-primary">
                                                    [{item.lab_code}]
                                                </span>{" "}
                                                {item.name}
                                            </p>
                                            {item.dokter_name && (
                                                <p>
                                                    <span className="font-medium text-muted-foreground">
                                                        Dokter:
                                                    </span>{" "}
                                                    {item.dokter_name}
                                                </p>
                                            )}
                                            {item.perawat_name && (
                                                <p>
                                                    <span className="font-medium text-muted-foreground">
                                                        Perawat:
                                                    </span>{" "}
                                                    {item.perawat_name}
                                                </p>
                                            )}
                                            {item.modidate && (
                                                <p>
                                                    <span className="font-medium text-muted-foreground">
                                                        Tanggal:
                                                    </span>{" "}
                                                    {item.modidate}
                                                </p>
                                            )}
                                            {item.note && (
                                                <p>
                                                    <span className="font-medium text-muted-foreground">
                                                        Catatan:
                                                    </span>{" "}
                                                    {item.note}
                                                </p>
                                            )}
                                        </div>
                                    ),
                                )
                            )}
                        </Section>

                        <Section
                            title="Radiologi"
                            count={penunjangLabRadiologiData.radiologi.length}
                        >
                            {penunjangLabRadiologiData.radiologi.length ===
                            0 ? (
                                <Empty />
                            ) : (
                                penunjangLabRadiologiData.radiologi.map(
                                    (item, index) => {
                                        const kode =
                                            item.radio_id ?? item.lab_code;
                                        return (
                                            <div
                                                key={`${kode ?? "rad"}-${item.seq_no}-${index}`}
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
                                                    {item.name}
                                                </p>
                                                {item.dokter_name && (
                                                    <p>
                                                        <span className="font-medium text-muted-foreground">
                                                            Dokter:
                                                        </span>{" "}
                                                        {item.dokter_name}
                                                    </p>
                                                )}
                                                {item.perawat_name && (
                                                    <p>
                                                        <span className="font-medium text-muted-foreground">
                                                            Perawat:
                                                        </span>{" "}
                                                        {item.perawat_name}
                                                    </p>
                                                )}
                                                {item.modidate && (
                                                    <p>
                                                        <span className="font-medium text-muted-foreground">
                                                            Tanggal:
                                                        </span>{" "}
                                                        {item.modidate}
                                                    </p>
                                                )}
                                                {item.note && (
                                                    <p>
                                                        <span className="font-medium text-muted-foreground">
                                                            Catatan:
                                                        </span>{" "}
                                                        {item.note}
                                                    </p>
                                                )}
                                            </div>
                                        );
                                    },
                                )
                            )}
                        </Section>
                    </>
                )}

                {/* Baris 6: Tarif RS & INA CBG's | Penunjang Lain */}
                <Section defaultExpanded title="Tarif RS & INA CBG's">
                    {tarif ? (
                        (() => {
                            const rs =
                                hasValue(tarif.tarif_rumah_sakit) &&
                                !Number.isNaN(Number(tarif.tarif_rumah_sakit))
                                    ? Number(tarif.tarif_rumah_sakit)
                                    : null;
                            const cbg =
                                hasValue(tarif.tarif_cbg) &&
                                !Number.isNaN(Number(tarif.tarif_cbg))
                                    ? Number(tarif.tarif_cbg)
                                    : null;

                            let cbgColor = "text-foreground";
                            if (rs !== null && cbg !== null) {
                                cbgColor =
                                    rs > cbg
                                        ? "text-red-600 dark:text-red-400"
                                        : rs < cbg
                                          ? "text-green-600 dark:text-green-400"
                                          : "text-blue-600 dark:text-blue-400";
                            }

                            return (
                                <div className="space-y-1 text-xs">
                                    {tarif.nomor_sep && (
                                        <div className="flex items-center justify-between gap-2 pb-1 border-b">
                                            <span className="text-muted-foreground">
                                                No. SEP
                                            </span>
                                            <span className="font-mono font-medium">
                                                {tarif.nomor_sep}
                                            </span>
                                        </div>
                                    )}
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="text-muted-foreground">
                                            Tarif RS
                                        </span>
                                        <span className="font-mono font-medium tabular-nums">
                                            Rp{" "}
                                            {formatTarif(
                                                tarif.tarif_rumah_sakit,
                                            )}
                                        </span>
                                    </div>
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="text-muted-foreground">
                                            Tarif INA CBG
                                        </span>
                                        <span
                                            className={cn(
                                                "font-mono font-semibold tabular-nums",
                                                cbgColor,
                                            )}
                                        >
                                            Rp {formatTarif(tarif.tarif_cbg)}
                                        </span>
                                    </div>
                                </div>
                            );
                        })()
                    ) : (
                        <Empty text="Tidak ada data tarif" />
                    )}
                </Section>

                <Section title="Penunjang Lain" count={penunjang_lain.length}>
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
