import { router, usePage } from "@inertiajs/react";
import { format, isValid } from "date-fns";
import { Fragment, useEffect, useState } from "react";
import { RiwayatKunjunganSkeleton } from "~/components/loading-skeletons";
import { Badge } from "~/components/ui/badge";
import { Button } from "~/components/ui/button";
import { Card, CardHeader, CardTitle } from "~/components/ui/card";
import { Checkbox } from "~/components/ui/checkbox";
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from "~/components/ui/collapsible";
import { Field, FieldLabel } from "~/components/ui/field";
import { Input } from "~/components/ui/input";
import { toast } from "~/components/ui/toast";
import {
    Item,
    ItemContent,
    ItemDescription,
    ItemGroup,
    ItemSeparator,
    ItemTitle,
} from "~/components/ui/item";
import { ScrollArea } from "~/components/ui/scroll-area";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "~/components/ui/select";
import type { UserAuth } from "~/lib/types";
import { cn } from "~/lib/utils";
import { legend, stripe } from "./consts";
import RenderDialogDocument from "./dialog-document";
import RenderRiwayatPasienDetail, {
    type RiwayatCopyAction,
    type RiwayatCopyingAction,
} from "./riwayat-kunjungan-detail";
import type { RiwayatKunjunganItem } from "./types";

const PER_PAGE_OPTIONS = [10, 20, 50, 100];

type Meta = {
    total?: number;
    last_page?: number;
    page?: number;
    per_page?: number;
};

type RiwayatKunjunganProps = {
    pasienId: string;
    userAuth: UserAuth;
};

type RawRiwayatItem = RiwayatKunjunganItem & Record<string, unknown>;

function normalizeRiwayat(item: RawRiwayatItem) {
    const pickStr = (...keys: string[]): string => {
        for (const k of keys) {
            const val = item[k] ?? item[k.toLowerCase()] ?? item[k.toUpperCase()];
            if (val !== null && val !== undefined && val !== "") {
                return String(val);
            }
        }
        return "";
    };

    return {
        trxid: pickStr("trxid", "TRXID", "TRX_ID"),
        datetime: pickStr("datetime", "DATETIME", "DATE_TIME"),
        rawat: pickStr("rawat", "RAWAT").toUpperCase(),
        nmdokter: pickStr("nmdokter", "NMDOKTER", "NM_DOKTER"),
        tempat: pickStr("tempat", "TEMPAT"),
        dr_id: pickStr("dr_id", "DR_ID"),
        konsul_id: pickStr("konsul_id", "KONSUL_ID"),
    };
}

function formatTanggal(value: string): string {
    if (!value) return "Tidak tersedia";
    const cleaned = value.trim().split(".")[0] ?? value;
    const normalized = cleaned.includes("T") ? cleaned : cleaned.replace(" ", "T");
    const parsed = new Date(normalized);
    if (!isValid(parsed)) return value;
    return format(parsed, "yyyy-MM-dd HH:mm");
}

export function RiwayatKunjungan({
    pasienId,
    userAuth,
}: RiwayatKunjunganProps) {
    const { props } = usePage<{
        riwayatKunjungan?: {
            data: RawRiwayatItem[];
            meta?: Meta;
        };
        banner?: {
            visit?: {
                transaction_no?: string | null;
            } | null;
        } | null;
    }>();

    const myDrId = (userAuth.dr_id ?? userAuth.dokter?.dr_id ?? "").trim();
    const bannerTrxId = (props.banner?.visit?.transaction_no ?? "").trim();
    const activeTrxId = bannerTrxId === "-" ? "" : bannerTrxId;
    const doctorId = (
        userAuth.dr_id ??
        userAuth.dokter?.dr_id ??
        userAuth.user_id
    ).trim();

    const [onlyMine, setOnlyMine] = useState(() => {
        if (typeof window === "undefined") return false;
        return Boolean(
            new URLSearchParams(window.location.search).get("filter_dr_id"),
        );
    });
    const [page, setPage] = useState(
        Number(props.riwayatKunjungan?.meta?.page ?? 1),
    );
    const [perPage, setPerPage] = useState(
        Number(props.riwayatKunjungan?.meta?.per_page ?? 10),
    );
    const [isFetching, setIsFetching] = useState(false);
    const [copyingAction, setCopyingAction] =
        useState<RiwayatCopyingAction>(null);

    useEffect(() => {
        setPage(Number(props.riwayatKunjungan?.meta?.page ?? 1));
    }, [pasienId, props.riwayatKunjungan?.meta?.page]);

    useEffect(() => {
        setPerPage(Number(props.riwayatKunjungan?.meta?.per_page ?? 10));
    }, [props.riwayatKunjungan?.meta?.per_page]);

    function reloadRiwayat(next: {
        onlyMine?: boolean;
        page?: number;
        perPage?: number;
    }) {
        const nextOnlyMine = next.onlyMine ?? onlyMine;
        const nextPage = next.page ?? page;
        const nextPerPage = next.perPage ?? perPage;

        setOnlyMine(nextOnlyMine);
        setPage(nextPage);
        setPerPage(nextPerPage);

        router.reload({
            data: {
                filter_dr_id: nextOnlyMine ? myDrId : "",
                page: nextPage,
                per_page: nextPerPage,
            },
            only: ["riwayatKunjungan"],
            onStart: () => setIsFetching(true),
            onFinish: () => setIsFetching(false),
        });
    }

    function copyToActiveVisit(
        action: RiwayatCopyAction,
        sourceTrxId: string,
        endpoint: string,
        payload: Record<string, unknown>,
        successMessage: string,
        emptyMessage: string,
    ) {
        if (!activeTrxId) {
            toast.add({
                type: "error",
                description: "Transaksi kunjungan aktif tidak ditemukan.",
            });
            return;
        }

        if (sourceTrxId === activeTrxId) {
            toast.add({
                type: "info",
                description: "Data ini sudah berasal dari kunjungan aktif.",
            });
            return;
        }

        setCopyingAction({ trxId: sourceTrxId, action });

        router.post(
            endpoint,
            {
                ...payload,
                trx_id: activeTrxId,
                source_trx_id: sourceTrxId,
                target_trx_id: activeTrxId,
                pasien_id: pasienId,
                dr_id: doctorId,
                perawatan: "RJ",
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    router.reload({
                        data: {
                            trx_id: activeTrxId,
                            rawat: "RJ",
                            detail_dr_id: doctorId,
                        },
                        only: ["detailKunjungan"],
                        onSuccess: () =>
                            toast.add({
                                type: "success",
                                description: successMessage,
                            }),
                        onError: () =>
                            toast.add({
                                type: "error",
                                description:
                                    "Data tersalin, tetapi gagal memperbarui detail kunjungan aktif.",
                            }),
                        onFinish: () => setCopyingAction(null),
                    });
                },
                onError: (errors) => {
                    const errorMessage =
                        typeof errors.copy === "string"
                            ? errors.copy
                            : emptyMessage;
                    toast.add({
                        type: "error",
                        description: errorMessage,
                    });
                    setCopyingAction(null);
                },
            },
        );
    }

    function handleGunakanSubjektif(sourceTrxId: string) {
        copyToActiveVisit(
            "subjektif",
            sourceTrxId,
            `/dashboard/rawat_jalan/pasien/${encodeURIComponent(pasienId)}/rekam_medis/copy-subjektif`,
            {},
            "Subjektif berhasil digunakan pada kunjungan aktif.",
            "Data subjektif tidak berhasil disalin.",
        );
    }

    function handleGunakanObjektif(sourceTrxId: string) {
        copyToActiveVisit(
            "objektif",
            sourceTrxId,
            `/dashboard/rawat_jalan/pasien/${encodeURIComponent(pasienId)}/rekam_medis/copy-objektif`,
            {},
            "Objektif berhasil digunakan pada kunjungan aktif.",
            "Data objektif tidak berhasil disalin.",
        );
    }

    function handleGunakanDiagnosa(sourceTrxId: string) {
        copyToActiveVisit(
            "diagnosa",
            sourceTrxId,
            `/dashboard/rawat_jalan/pasien/${encodeURIComponent(pasienId)}/rekam_medis/copy-diagnosa`,
            {},
            "Diagnosa berhasil digunakan pada kunjungan aktif.",
            "Diagnosa tidak berhasil disalin.",
        );
    }

    function handleGunakanProcedure(
        sourceTrxId: string,
        procedures: string[],
    ) {
        copyToActiveVisit(
            "procedure",
            sourceTrxId,
            `/dashboard/rawat_jalan/pasien/${encodeURIComponent(pasienId)}/rekam_medis/copy-procedure`,
            { procedures },
            "Procedure berhasil digunakan pada kunjungan aktif.",
            "Procedure tidak berhasil disalin.",
        );
    }

    const items = (props.riwayatKunjungan?.data ?? []).map(normalizeRiwayat);
    const lastPage = props.riwayatKunjungan?.meta?.last_page;
    const canNext = lastPage ? page < lastPage : items.length === perPage;

    return (
        <Card className="flex h-full flex-col gap-0 overflow-hidden py-0">
            <CardHeader className="flex shrink-0 flex-row items-center justify-between gap-2 px-3 py-2">
                <CardTitle>Riwayat Kunjungan</CardTitle>

                {myDrId !== "" && (
                    <Field
                        orientation="horizontal"
                        className="w-auto items-center gap-1.5"
                    >
                        <Checkbox
                            id="dokter-saya"
                            checked={onlyMine}
                            onCheckedChange={(v) => {
                                reloadRiwayat({ onlyMine: v === true, page: 1 });
                            }}
                            className="cursor-pointer"
                        />
                        <FieldLabel
                            htmlFor="dokter-saya"
                            className="w-auto cursor-pointer select-none text-xs font-normal"
                        >
                            Dokter Saya
                        </FieldLabel>
                    </Field>
                )}
            </CardHeader>

            <div className="flex shrink-0 flex-wrap gap-x-3 gap-y-1 px-3 py-2 text-xs">
                {legend.map((l) => (
                    <span key={l.label} className="flex items-center gap-1">
                        <span
                            className={cn(
                                "size-3 rounded-md border",
                                l.className,
                            )}
                        />
                        {l.label}
                    </span>
                ))}
            </div>

            <div className="flex shrink-0 items-center justify-between border-y px-3 py-1.5 text-xs font-medium text-muted-foreground">
                <span>Tanggal / Unit</span>
                <span>Rawat</span>
            </div>

            {isFetching && items.length === 0 ? (
                <div className="min-h-0 flex-1 px-2 py-1">
                    <RiwayatKunjunganSkeleton />
                </div>
            ) : (
                <ScrollArea
                    key={`${pasienId}-${page}`}
                    className={cn(
                        "min-h-0 flex-1 transition-opacity",
                        isFetching && "opacity-60",
                    )}
                >
                    <ItemGroup className="gap-0">
                        {items.map((v, i) => {
                            const isUgd = v.tempat.toUpperCase() === "UGD";
                            const stripeKey = isUgd ? "UGD" : v.rawat;
                            const isActiveDoctor =
                                myDrId !== "" && v.dr_id.trim() === myDrId;

                            return (
                                <Fragment key={v.trxid || `${v.datetime}-${i}`}>
                                    <Collapsible>
                                        <Item
                                            variant="default"
                                            size="xs"
                                            className={cn(
                                                "items-start rounded-none border-0 border-l-11 py-2 pr-6 pl-3 transition-colors",
                                                stripe[
                                                    stripeKey as keyof typeof stripe
                                                ],
                                                isActiveDoctor
                                                    ? "bg-transparent"
                                                    : "hover:bg-muted/50",
                                            )}
                                        >
                                            <ItemContent className="min-w-0 gap-1 py-1.5">
                                                <CollapsibleTrigger
                                                    render={
                                                        <div className="flex w-full cursor-pointer select-none items-start justify-between gap-2 text-left" />
                                                    }
                                                >
                                                    <div className="min-w-0 space-y-0.5">
                                                        <span className="block font-mono text-xs text-muted-foreground underline underline-offset-2">
                                                            {formatTanggal(
                                                                v.datetime,
                                                            )}
                                                        </span>
                                                        <ItemTitle className="font-semibold text-foreground">
                                                            {v.tempat}
                                                            {v.konsul_id
                                                                ? " (KONSUL)"
                                                                : ""}
                                                        </ItemTitle>
                                                        <ItemDescription
                                                            className={cn(
                                                                "text-muted-foreground",
                                                                isActiveDoctor &&
                                                                    "inline-block rounded bg-amber-300/60 px-1.5 py-0.5 text-foreground",
                                                            )}
                                                        >
                                                            {v.nmdokter}
                                                        </ItemDescription>
                                                    </div>

                                                    <Badge
                                                        variant="outline"
                                                        className="h-5 shrink-0 rounded-full border-primary/25 bg-primary/10 px-2 font-mono text-2xs font-medium text-primary"
                                                    >
                                                        {v.rawat}
                                                    </Badge>
                                                </CollapsibleTrigger>

                                                <CollapsibleContent className="mt-2.5 space-y-3 text-xs leading-relaxed text-foreground">
                                                    {v.rawat === "RI" && (
                                                        <div className="flex justify-end">
                                                            <RenderDialogDocument />
                                                        </div>
                                                    )}
                                                    <RenderRiwayatPasienDetail
                                                        drId={v.dr_id}
                                                        pasienId={pasienId}
                                                        trxId={v.trxid}
                                                        rawat={v.rawat}
                                                        copyingAction={
                                                            copyingAction
                                                        }
                                                        onGunakanSubjektif={
                                                            handleGunakanSubjektif
                                                        }
                                                        onGunakanObjektif={
                                                            handleGunakanObjektif
                                                        }
                                                        onGunakanDiagnosa={
                                                            handleGunakanDiagnosa
                                                        }
                                                        onGunakanProcedure={
                                                            handleGunakanProcedure
                                                        }
                                                    />
                                                </CollapsibleContent>
                                            </ItemContent>
                                        </Item>
                                    </Collapsible>
                                    {i < items.length - 1 && (
                                        <ItemSeparator className="my-0" />
                                    )}
                                </Fragment>
                            );
                        })}

                        {items.length === 0 && (
                            <p className="px-3 py-6 text-center text-xs text-muted-foreground">
                                {onlyMine
                                    ? "Belum ada kunjungan dari dokter Anda."
                                    : "Belum ada riwayat kunjungan."}
                            </p>
                        )}
                    </ItemGroup>
                </ScrollArea>
            )}

            <Pagination
                page={page}
                perPage={perPage}
                lastPage={lastPage}
                total={props.riwayatKunjungan?.meta?.total}
                canNext={canNext}
                onPageChange={(nextPage) => reloadRiwayat({ page: nextPage })}
                onPerPageChange={(size) =>
                    reloadRiwayat({ perPage: size, page: 1 })
                }
            />
        </Card>
    );
}

type PaginationProps = {
    page: number;
    perPage: number;
    lastPage?: number;
    total?: number;
    canNext: boolean;
    onPageChange: (page: number) => void;
    onPerPageChange: (perPage: number) => void;
};

function Pagination({
    page,
    perPage,
    lastPage,
    total,
    canNext,
    onPageChange,
    onPerPageChange,
}: PaginationProps) {
    const [draft, setDraft] = useState(String(page));

    useEffect(() => {
        setDraft(String(page));
    }, [page]);

    function jumpToPage() {
        const requested = Number(draft);
        if (!requested) {
            setDraft(String(page));
            return;
        }

        const target = lastPage ? Math.min(requested, lastPage) : requested;
        setDraft(String(target));
        if (target !== page) onPageChange(target);
    }

    return (
        <div className="flex shrink-0 flex-wrap items-center justify-between gap-2 border-t px-3 py-2 text-xs text-muted-foreground">
            <div className="flex items-center gap-2">
                <span id="per-page-label">Per halaman</span>
                <Select
                    value={String(perPage)}
                    onValueChange={(value) => onPerPageChange(Number(value))}
                >
                    <SelectTrigger
                        size="sm"
                        className="w-20"
                        aria-labelledby="per-page-label"
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {PER_PAGE_OPTIONS.map((option) => (
                            <SelectItem key={option} value={String(option)}>
                                {option}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                {total !== undefined && (
                    <span className="tabular-nums">dari {total} kunjungan</span>
                )}
            </div>

            <nav aria-label="Paginasi" className="flex items-center gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    disabled={page <= 1}
                    onClick={() => onPageChange(page - 1)}
                >
                    Sebelumnya
                </Button>

                <label className="flex items-center gap-2 tabular-nums">
                    Halaman
                    <Input
                        type="text"
                        inputMode="numeric"
                        value={draft}
                        onChange={(e) =>
                            setDraft(e.target.value.replace(/\D/g, ""))
                        }
                        onFocus={(e) => e.target.select()}
                        onBlur={jumpToPage}
                        onKeyDown={(e) => {
                            if (e.key === "Enter") jumpToPage();
                            if (e.key === "Escape") setDraft(String(page));
                        }}
                        className="w-14 text-center text-foreground"
                    />
                    {lastPage !== undefined && <span>dari {lastPage}</span>}
                </label>

                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    disabled={!canNext}
                    onClick={() => onPageChange(page + 1)}
                >
                    Selanjutnya
                </Button>
            </nav>
        </div>
    );
}