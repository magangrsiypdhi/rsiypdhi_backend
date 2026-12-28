import { type ReactNode } from "react";
import {
    BookAIcon,
    ClipboardPen,
    FileSignature,
    FileText,
    type LucideIcon,
} from "lucide-react";
import {
    useLocation,
    useNavigate,
    useParams,
    useSearchParams,
} from "~/lib/router";
import { Tabs, TabsList, TabsTrigger } from "~/components/ui/tabs";
import { PatientBanner } from "../components/banner-pasien";

type PemeriksaanTabId =
    | "entry_pemeriksaan"
    | "assesment_awal"
    | "rekam_medis"
    | "surat";

const pemeriksaanTabs: {
    id: PemeriksaanTabId;
    label: string;
    icon: LucideIcon;
}[] = [
    { id: "rekam_medis", label: "Rekam Medis", icon: FileText },
    { id: "assesment_awal", label: "Assesmen Awal", icon: BookAIcon },
    { id: "surat", label: "Surat", icon: FileSignature },
    { id: "entry_pemeriksaan", label: "Entry Pemeriksaan", icon: ClipboardPen },
];

function DetailPasienLayout({ children }: { children: ReactNode }) {
    const navigate = useNavigate();
    const { pathname } = useLocation();
    const { pasien_id } = useParams();
    const [searchParams] = useSearchParams();

    const pathSegments = pathname.split("/");
    const pasienSegmentIndex = pathSegments.indexOf("pasien");
    const currentSegment = pathSegments[pasienSegmentIndex + 2];
    const activeTab = pemeriksaanTabs.some(({ id }) => id === currentSegment)
        ? currentSegment
        : "rekam_medis";
    const medisId = searchParams.get("medis_id") ?? searchParams.get("trx_id");

    return (
        <div className="flex min-h-0 flex-1 flex-col gap-y-3 overflow-hidden p-3">
            <div className="shrink-0">
                <PatientBanner />
            </div>

            <Tabs
                value={activeTab}
                onValueChange={(tab) =>
                    navigate(
                        medisId
                            ? `/dashboard/rawat_jalan/pasien/${pasien_id}/${tab}?medis_id=${encodeURIComponent(medisId)}`
                            : `/dashboard/rawat_jalan/pasien/${pasien_id}/${tab}`,
                    )
                }
                className="shrink-0"
            >
                <TabsList className="ring ring-foreground/10">
                    {pemeriksaanTabs.map(({ id, label, icon: Icon }) => (
                        <TabsTrigger key={id} value={id}>
                            <div className="flex items-center gap-x-1">
                                <Icon className="size-3.5" />
                                <span className="text-xs tracking-tight">
                                    {label}
                                </span>
                            </div>
                        </TabsTrigger>
                    ))}
                </TabsList>
            </Tabs>

            <div className="flex min-h-0 flex-1 flex-col">{children}</div>
        </div>
    );
}

export default DetailPasienLayout;
