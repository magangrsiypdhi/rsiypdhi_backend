import { usePage } from "@inertiajs/react";
import { memo, useState } from "react";

import { Avatar, AvatarFallback, AvatarImage } from "~/components/ui/avatar";
import { Badge } from "~/components/ui/badge";
import { ButtonGroup, ButtonGroupText } from "~/components/ui/button-group";
import { Card, CardContent } from "~/components/ui/card";
import { Avatar, AvatarFallback, AvatarImage } from "~/components/ui/avatar";
import { Badge } from "~/components/ui/badge";
import { ButtonGroup, ButtonGroupText } from "~/components/ui/button-group";
import { Card, CardContent } from "~/components/ui/card";

type BannerPatient = {
    pasien_id: string;
    name: string;
    rm_number: string;
    address: string;
    religion: string;
    weight_kg: number;
    height_cm: number;
    insurance: string;
    birth_date: string;
    age: string;
    age_years: number | null;
    gender: string;
    allergies: string[];
    avatar_url: string;
    occupation: string;
    card_no: string;
    status: string;
};
    pasien_id: string;
    name: string;
    rm_number: string;
    address: string;
    religion: string;
    weight_kg: number;
    height_cm: number;
    insurance: string;
    birth_date: string;
    age: string;
    age_years: number | null;
    gender: string;
    allergies: string[];
    avatar_url: string;
    occupation: string;
    card_no: string;
    status: string;
};

type BannerVisit = {
    type: string;
    category: string;
    unit: string;
    poli_id: string;
    poli_name: string;
    dr_id: string;
    transaction_no: string;
    no_sep: string;
    date: string;
    doctor: string;
    is_hd: boolean;
    jenis_gizi: string;
    jenis_risiko_jatuh: string;
};
    type: string;
    category: string;
    unit: string;
    poli_id: string;
    poli_name: string;
    dr_id: string;
    transaction_no: string;
    no_sep: string;
    date: string;
    doctor: string;
    is_hd: boolean;
    jenis_gizi: string;
    jenis_risiko_jatuh: string;
};

type BannerResponse = {
    patient: BannerPatient;
    visit: BannerVisit;
};

const getAllergyTrigger = (item: string) => {
    const afterColon = item.includes(":") ? item.split(":")[1] : item;
    return afterColon.split("-")[0].trim();
};

const SummaryField = memo(function SummaryField({
    label,
    value,
}: {
    label: string;
    value: string;
}) {
const SummaryField = memo(function SummaryField({
    label,
    value,
}: {
    label: string;
    value: string;
}) {
    return (
        <div className="flex items-center justify-between gap-4 whitespace-nowrap">
            <span className="shrink-0 text-xs font-normal text-muted-foreground">
                {label}
            </span>
            <span className="shrink-0 text-xs font-normal text-muted-foreground">
                {label}
            </span>
            <span className="text-right text-xs font-medium">{value}</span>
        </div>
    );
});
    );
});

export const PatientBanner = memo(function PatientBanner() {
    const { props } = usePage<{ banner?: BannerResponse | null }>();
    const [showAllergyModal, setShowAllergyModal] = useState(false);
    const data = props.banner;

    if (!data?.patient) {
        return (
            <Card className="gap-0 border-destructive/40 bg-destructive/5 py-3 shadow-none">
                <CardContent className="px-3 text-xs text-destructive">
                    Data identitas pasien tidak ditemukan.
                </CardContent>
            </Card>
        );
        );
    }

    const { patient, visit } = data;

    const triggers = patient.allergies
        .flatMap((entry) => entry.split(";"))
        .map(getAllergyTrigger)
        .filter(Boolean);

    const fullAllergyText =
        triggers.length > 0 ? triggers.join(", ") : "Tidak ada data alergi";
    const isTruncated = fullAllergyText.length > 50;
    const displayAllergyText = isTruncated
        ? `${fullAllergyText.slice(0, 50)}...`
        : fullAllergyText;

    const initials = patient.name
        .split(" ")
        .split(" ")
        .filter(Boolean)
        .slice(0, 2)
        .map((n) => n[0])
        .join("")
        .toUpperCase();
        .join("")
        .toUpperCase();

    return (
        <Card className="gap-0 py-2 shadow-none">
            <CardContent className="flex flex-col justify-between gap-3 px-3 text-xs lg:flex-row lg:items-center">
                {/* Avatar + BB/TB */}
                <div className="flex shrink-0 flex-col items-center gap-1">
                    <div className="relative">
                        <Avatar className="size-12">
                            <AvatarImage
                                src={patient.avatar_url}
                                alt={patient.name}
                            />
                            <AvatarFallback className="text-xs">
                                {initials || "PS"}
                            </AvatarFallback>
                            <AvatarImage
                                src={patient.avatar_url}
                                alt={patient.name}
                            />
                            <AvatarFallback className="text-xs">
                                {initials || "PS"}
                            </AvatarFallback>
                        </Avatar>
                        <Badge className="absolute -bottom-1.5 left-1/2 h-4 -translate-x-1/2 px-1.5 text-[10px] text-primary-foreground">
                            {patient.religion}
                        </Badge>
                    </div>
                    <ButtonGroup className="mt-1">
                        <ButtonGroupText className="h-5 px-1.5 text-[10px]">
                            {patient.weight_kg}kg
                        </ButtonGroupText>
                        <ButtonGroupText className="h-5 px-1.5 text-[10px]">
                            {patient.height_cm}cm
                        </ButtonGroupText>
                        <ButtonGroupText className="h-5 px-1.5 text-[10px]">
                            {patient.weight_kg}kg
                        </ButtonGroupText>
                        <ButtonGroupText className="h-5 px-1.5 text-[10px]">
                            {patient.height_cm}cm
                        </ButtonGroupText>
                    </ButtonGroup>
                </div>

                {/* Identitas */}
                <div className="flex min-w-0 flex-[1.5] flex-col gap-1.5 xl:max-w-180">
                    {/* Baris 1: Nama, RM, Alergi */}
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="font-medium text-foreground capitalize">
                            {patient.name}{" "}
                        </span>
                        <span className="font-mono font-normal text-muted-foreground">
                            ({patient.rm_number})
                        </span>
                        <span className="font-medium text-foreground capitalize">
                            {patient.name}{" "}
                        </span>
                        <span className="font-mono font-normal text-muted-foreground">
                            ({patient.rm_number})
                        </span>

                        <div className="relative inline-flex items-center">
                            <Badge
                                variant="destructive"
                                className="h-5 cursor-pointer select-none px-1.5 text-[10px]"
                                title={
                                    isTruncated
                                        ? "Klik 2 kali untuk detail alergi"
                                        : undefined
                                }
                                onClick={() => {
                                    if (isTruncated) {
                                        setShowAllergyModal((prev) => !prev);
                                    }
                                }}
                            >
                                Alergi: {displayAllergyText}
                            </Badge>

                            {showAllergyModal && isTruncated && (
                                <div className="absolute left-full top-0 z-50 ml-2 w-64 rounded-md border bg-popover p-2.5 text-popover-foreground shadow-md">
                                    <div className="mb-1 flex items-center justify-between gap-2">
                                        <span className="text-[11px] font-semibold text-destructive">
                                          Alergi
                                        </span>
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setShowAllergyModal(false)
                                            }
                                            className="text-xs leading-none text-muted-foreground hover:text-foreground"
                                        >
                                            ×
                                        </button>
                                    </div>
                                    <p className="whitespace-normal break-words text-[11px] leading-relaxed">
                                        {fullAllergyText}
                                    </p>
                                </div>
                            )}
                        </div>
                    </div>

                    {/* Baris 2: Demografi */}
                    <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-muted-foreground">
                        <span className="font-medium text-foreground">
                            {patient.gender}
                        </span>
                        <span className="font-medium text-foreground">
                            {patient.gender}
                        </span>
                        <span>•</span>
                        <span>
                            {patient.birth_date} ({patient.age})
                        </span>
                    </div>

                    {/* Baris 3: Alamat */}
                    <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs">
                        <span className="font-semibold text-foreground capitalize">
                            {patient.address}
                        </span>
                        <span className="font-semibold text-foreground capitalize">
                            {patient.address}
                        </span>
                    </div>
                </div>

                {/* Penjamin & SEP */}
                <div className="flex shrink-0 flex-col gap-1.5">
                    <span className="font-mono font-medium text-foreground">
                        {patient.insurance} {patient.card_no}
                    </span>
                    <span className="font-mono font-medium text-foreground">
                        SEP: {visit.no_sep}
                    </span>
                    <span className="font-mono font-medium text-foreground">
                        SEP: {visit.no_sep}
                    </span>
                </div>

                {/* Ringkasan transaksi */}
                <div className="w-fit min-w-60 shrink-0 rounded-md border bg-background/60 px-2.5 py-1.5">
                    <div className="flex flex-col gap-0.5">
                        <SummaryField label="Tanggal" value={visit.date} />
                        <SummaryField label="Dokter" value={visit.doctor} />
                        <SummaryField label="Poli" value={visit.unit} />
                    </div>
                </div>
            </CardContent>
        </Card>
    );
});