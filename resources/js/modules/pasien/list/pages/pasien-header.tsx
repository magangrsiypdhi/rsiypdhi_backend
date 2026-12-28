import { Badge } from "~/components/ui/badge";
import { Separator } from "~/components/ui/separator";

const WARNING_DAYS = 90;

const dateFormatter = new Intl.DateTimeFormat("id-ID", {
    day: "numeric",
    month: "short",
    year: "numeric",
});

function parseDate(value?: string | null) {
    const match = value?.match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (!match) return null;

    const [y, m, d] = match.slice(1).map(Number);
    if (!y || !m || !d) return null;

    return new Date(y, m - 1, d);
}

function License({ label, value }: { label: string; value?: string | null }) {
    const date = parseDate(value);
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const daysLeft = date
        ? Math.round((date.getTime() - today.getTime()) / 86_400_000)
        : null;

    return (
        <div className="flex flex-col gap-0.5">
            <dt className="text-xs text-muted-foreground">
                {label} berlaku sampai
            </dt>
            <dd className="flex items-center gap-2 text-sm font-medium tabular-nums">
                {date ? dateFormatter.format(date) : value || "-"}
                {daysLeft !== null && daysLeft < 0 && (
                    <Badge variant="destructive">Kedaluwarsa</Badge>
                )}
                {daysLeft !== null &&
                    daysLeft >= 0 &&
                    daysLeft <= WARNING_DAYS && (
                        <Badge
                            variant="outline"
                            className="border-warning/50 text-warning dark:text-warning"
                        >
                            {daysLeft === 0
                                ? "Berakhir hari ini"
                                : `${daysLeft} hari lagi`}
                        </Badge>
                    )}
            </dd>
        </div>
    );
}

type PasienHeaderProps = {
    dokter?: string | null;
    poliklinik?: string | null;
    tanggalKunjungan: string;
    expStr?: string | null;
    expSip?: string | null;
};

export function PasienHeader({
    dokter,
    poliklinik,
    tanggalKunjungan,
    expStr,
    expSip,
}: PasienHeaderProps) {
    return (
        <header className="flex shrink-0 flex-wrap items-center justify-between gap-x-8 gap-y-3 border-b pb-3">
            <div className="min-w-0 ml-1">
                <h1 className="truncate font-semibold tracking-tight">
                    {dokter || "-"}
                </h1>
                <div className="flex flex-wrap items-center gap-x-3 text-sm text-muted-foreground">
                    <span className="underline">
                        {poliklinik?.toLowerCase() || "-"}
                    </span>
                    {/* <Separator orientation="vertical" className="data-[orientation=vertical]:h-4" />
                    <span>Kunjungan {tanggalKunjungan}</span> */}
                </div>
            </div>

            <dl className="flex flex-wrap gap-x-8 gap-y-2 mr-1">
                <License label="STR" value={expStr} />
                <License label="SIP" value={expSip} />
            </dl>
        </header>
    );
}
