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

export type RiwayatCopyAction =
    | "subjektif"
    | "objektif"
    | "diagnosa"
    | "procedure";

export type RiwayatCopyingAction = {
    trxId: string;
    action: RiwayatCopyAction;
} | null;

type RenderRiwayatPasienDetailProps = {
    drId: string;
    pasienId: string;
    trxId: string;
    rawat: string;
    copyingAction: RiwayatCopyingAction;
    onGunakanSubjektif: (trxId: string) => void;
    onGunakanObjektif: (trxId: string) => void;
    onGunakanDiagnosa: (trxId: string) => void;
    onGunakanProcedure: (trxId: string, procedures: string[]) => void;
    onCetakLaboratorium?: (trxId: string) => void;
    onCetakRadiologi?: (trxId: string) => void;
};

const isRsPeriksa = (p: PemeriksaanResult): p is PemeriksaanRsPeriksa =>
    !!p && "pemeriksaan" in p;
const isResepNotes = (r: ResepResult): r is ResepNoteItem[] => Array.isArray(r);
const isResepAntri = (r: ResepResult): r is ResepAntriItem =>
    !!r && !Array.isArray(r) && "resep" in r;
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
    if (value === null || value === undefined || value === "") return "0";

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

const COLLAPSED_MAX_HEIGHT = 96;

const dokterBadgeClass =
    "border-yellow-400 bg-yellow-100 text-yellow-800 dark:border-yellow-500/30 dark:bg-yellow-500/15 dark:text-yellow-300";

type SectionProps = {
    title: string;
    count?: number;
    tone?: "default" | "danger";
    className?: string;
    defaultExpanded?: boolean;
    actions?: ReactNode;
    children: ReactNode;
};

function Section({
    title,
    count,
    tone = "default",
    className,
    defaultExpanded = false,
    actions,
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

    useEffect(() => {
        if (pageProps.detailKunjungan?.trx_id === props.trxId) {
            setCachedEntry(pageProps.detailKunjungan);
            setIsError(false);
        }
    }, [pageProps.detailKunjungan, props.trxId]);

    const loadDetail = useCallback(() => {
        router.reload({
            data: {
                trx_id: props.trxId,
                rawat: props.rawat,
                detail_dr_id: props.drId,
            },
            only: ["detailKunjungan"],
            onStart: () => {
                setIsFetching(true);
                setIsError(false);
            },
            onFinish: () => setIsFetching(false),
            onError: () => setIsError(true),
        });
    }, [props.trxId, props.rawat, props.drId]);

    useEffect(() => {
        if (!cachedEntry || cachedEntry.trx_id !== props.trxId) {
            loadDetail();
        }
    }, [cachedEntry, props.trxId, loadDetail]);

    const detail = cachedEntry?.detail;
    const tarif = cachedEntry?.tarif;
    const penunjangLabRadiologiData = cachedEntry?.penunjang;
    const isLoadingPenunjang = isFetching && !penunjangLabRadiologiData;

    if (isFetching && !detail) return <RiwayatKunjunganDetailSkeleton />;

    if (isError || !detail) {
        return (
            <Card className="flex flex-col items-start gap-2 rounded-md border-destructive/25 p-3">
                <p className="text-xs text-destructive">
                    Gagal memuat detail kunjungan.
                </p>
                <Button
                    size="sm"
                    variant="outline"
                    onClick={loadDetail}
                    disabled={isFetching}
                >
                    {isFetching ? "Memuat..." : "Coba lagi"}
                </Button>
            </Card>
        );
    }

    const {
        pemeriksaan,
        tindakan,
        prosedur,
        diagnosa,
        resep,
        catatan_pasien,
        alergi,
        penunjang_lain,
    } = detail;
    const rsPeriksa = isRsPeriksa(pemeriksaan) ? pemeriksaan : null;
    const alergiList = parseAlergiText(alergi?.alergi);
    const namaDokterFallback =
        pemeriksaan && "dokter" in pemeriksaan ? pemeriksaan.dokter : null;

    const diagnosaGroups = [
        { tipe: "Dokter", items: diagnosa.dokter },
        { tipe: "Coding", items: diagnosa.coding },
    ];
    const totalDiagnosa = diagnosa.dokter.length + diagnosa.coding.length;

    const prosedurGroups = [
        { tipe: "Dokter", items: prosedur.dokter },
        { tipe: "Coding", items: prosedur.coding },
    ];
    const totalProsedur = prosedur.dokter.length + prosedur.coding.length;
    const isCopyingAction = (action: RiwayatCopyAction) =>
        props.copyingAction?.trxId === props.trxId &&
        props.copyingAction.action === action;

    return (
        <div className="space-y-2">
            {isFetching && (
                <div className="flex items-center gap-1.5 text-muted-foreground text-xs">
                    <Loader2 className="size-3 animate-spin" />
                    Memperbarui data...
                </div>
            )}

            <div className="grid grid-cols-1 gap-2 lg:grid-cols-2">
                <Section
                    title="Pemeriksaan"
                    className="lg:col-span-2"
                    actions={
                        rsPeriksa ? (
                            <>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    className="h-6 px-2 text-2xs"
                                    disabled={props.copyingAction !== null}
                                    onClick={() =>
                                        props.onGunakanSubjektif(props.trxId)
                                    }
                                >
                                    {isCopyingAction("subjektif") ? (
                                        <Loader2 className="mr-1 size-3 animate-spin" />
                                    ) : (
                                        <Copy className="mr-1 size-3" />
                                    )}
                                    {isCopyingAction("subjektif")
                                        ? "Menyalin..."
                                        : "Gunakan Subjektif"}
                                </Button>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    className="h-6 px-2 text-2xs"
                                    disabled={props.copyingAction !== null}
                                    onClick={() =>
                                        props.onGunakanObjektif(props.trxId)
                                    }
                                >
                                    {isCopyingAction("objektif") ? (
                                        <Loader2 className="mr-1 size-3 animate-spin" />
                                    ) : (
                                        <Copy className="mr-1 size-3" />
                                    )}
                                    {isCopyingAction("objektif")
                                        ? "Menyalin..."
                                        : "Gunakan Objektif"}
                                </Button>
                            </>
                        ) : null
                    }
                >
                    {rsPeriksa ? (
                        <>
                            {rsPeriksa.name && (
                                <p className="font-mono text-2xs text-muted-foreground">
                                    {rsPeriksa.name}
                                </p>
                            )}
                            {rsPeriksa.pemeriksaan ? (
                                <p className="whitespace-pre-line">
                                    {rsPeriksa.pemeriksaan}
                                </p>
                            ) : (
                                <Empty />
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

                <Section
                    title="Diagnosa"
                    count={totalDiagnosa}
                    actions={
                        diagnosa.dokter.length > 0 ? (
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                className="h-6 px-2 text-2xs"
                                disabled={props.copyingAction !== null}
                                onClick={() =>
                                    props.onGunakanDiagnosa(props.trxId)
                                }
                            >
                                {isCopyingAction("diagnosa") ? (
                                    <Loader2 className="mr-1 size-3 animate-spin" />
                                ) : (
                                    <Copy className="mr-1 size-3" />
                                )}
                                {isCopyingAction("diagnosa")
                                    ? "Menyalin..."
                                    : "Gunakan Diagnosa"}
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
                                        {index + 1}. {d.diagnosa ?? "Tidak ada"}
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

                <Section
                    title="Prosedur"
                    count={totalProsedur}
                    actions={
                        prosedur.dokter.length > 0 ? (
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                className="h-6 px-2 text-2xs"
                                disabled={props.copyingAction !== null}
                                onClick={() =>
                                    props.onGunakanProcedure(
                                        props.trxId,
                                        prosedur.dokter
                                            .map((p) => p.nama ?? "")
                                            .filter(Boolean),
                                    )
                                }
                            >
                                {isCopyingAction("procedure") ? (
                                    <Loader2 className="mr-1 size-3 animate-spin" />
                                ) : (
                                    <Copy className="mr-1 size-3" />
                                )}
                                {isCopyingAction("procedure")
                                    ? "Menyalin..."
                                    : "Gunakan Procedure"}
                            </Button>
                        ) : null
                    }
                >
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
                                            {p.nama ?? "Tidak ada"}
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

                <Section title="Tindakan Medis" count={tindakan.length}>
                    {tindakan.length === 0 ? (
                        <Empty />
                    ) : (
                        tindakan.map((t, index) => (
                            <div
                                key={`${t.tindakan}-${index}`}
                                className="space-y-0.5"
                            >
                                {index > 0 && <Separator className="my-2" />}
                                <p className="font-semibold">
                                    {t.tindakan_name ?? t.tindakan ?? ""}
                                </p>
                                {(t.petugas_name || t.date_time) && (
                                    <p className="font-mono text-2xs text-muted-foreground">
                                        {[t.petugas_name, t.date_time]
                                            .filter(Boolean)
                                            .join(" • ")}
                                    </p>
                                )}
                                {t.note && (
                                    <p className="text-muted-foreground">
                                        {t.note}
                                    </p>
                                )}
                            </div>
                        ))
                    )}
                </Section>

                <Section
                    title="e-Resep"
                    count={
                        isResepNotes(resep)
                            ? resep.length
                            : isResepAntri(resep)
                              ? 1
                              : 0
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
                                        {r.note ?? ""}
                                    </p>
                                </div>
                            ))
                        )
                    ) : isResepAntri(resep) && resep.resep ? (
                        <p className="whitespace-pre-line">{resep.resep}</p>
                    ) : (
                        <Empty />
                    )}
                </Section>

                {!isLoadingPenunjang && penunjangLabRadiologiData && (
                    <>
                        <Section
                            title="Laboratorium"
                            count={penunjangLabRadiologiData.lab.length}
                            actions={
                                penunjangLabRadiologiData.lab.length > 0 ? (
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        className="h-6 px-2 text-2xs"
                                        onClick={() =>
                                            props.onCetakLaboratorium?.(
                                                props.trxId,
                                            )
                                        }
                                    >
                                        <Printer className="mr-1 size-3" />
                                        Cetak Laboratorium
                                    </Button>
                                ) : null
                            }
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
                            actions={
                                penunjangLabRadiologiData.radiologi.length >
                                0 ? (
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        className="h-6 px-2 text-2xs"
                                        onClick={() =>
                                            props.onCetakRadiologi?.(
                                                props.trxId,
                                            )
                                        }
                                    >
                                        <Printer className="mr-1 size-3" />
                                        Cetak Radiologi
                                    </Button>
                                ) : null
                            }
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
            </div>
        </div>
    );
}
