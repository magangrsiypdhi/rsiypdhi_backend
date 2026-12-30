import { useReduceQueryParams } from "~/lib/use-reduce-query-params";
import type { BagianPengisianId } from "../components/entry-pemeriksaan-leftside";
import Anamnesa from "../tabs/anamnesa/anamnesa";
import CatatanPentingStatus from "../tabs/catatan-penting-status/catatan-penting-status";
import DiagnosaProsedur from "../tabs/diagnosa-procedure/diagnosa-procedure";
import LayananKfr from "../tabs/layanan-kedokteran-fisik-rehab/layanan-kfr";
import PenunjangHistori from "../tabs/penunjang-history/penunjang-history";
import PermasalahanMedis from "../tabs/permasalahan-medis/permasalahan-medis";
import ResepObat from "../tabs/resep-obat/resep-obat";
import TataLaksana from "../tabs/tata-laksana/tata-laksana";
import TindakanBilling from "../tabs/tindakan-billing/tindakan-billing";
import VitalSign from "../tabs/vital-sign/vital-sign";

const DEFAULT_TAB: BagianPengisianId = "anamnesa";

const VALID_TABS: BagianPengisianId[] = [
    "anamnesa",
    "vital_sign",
    "permasalahan_medis",
    "layanan_kedokteran",
    "diagnosa_prosedur",
    "resep_obat",
    "tata_laksana",
    "tindakan_billing",
    "catatan_penting_status",
    "penunjang_histori",
];

function resolveTab(tab: string | null): BagianPengisianId {
    if (tab === "anamnesa_fisik") return "anamnesa";
    if (tab && VALID_TABS.includes(tab as BagianPengisianId)) {
        return tab as BagianPengisianId;
    }
    return DEFAULT_TAB;
}

function EntryPemeriksaanPage() {
    const { searchParams } = useReduceQueryParams();
    const activeTab = resolveTab(searchParams.get("tab"));

    switch (activeTab) {
        case "anamnesa":
            return <Anamnesa />;
        case "vital_sign":
            return <VitalSign />;
        case "permasalahan_medis":
            return <PermasalahanMedis />;
        case "layanan_kedokteran":
            return <LayananKfr />;
        case "diagnosa_prosedur":
            return <DiagnosaProsedur />;
        case "resep_obat":
            return <ResepObat />;
        case "tata_laksana":
            return <TataLaksana />;
        case "tindakan_billing":
            return <TindakanBilling />;
        case "catatan_penting_status":
            return <CatatanPentingStatus />;
        case "penunjang_histori":
            return <PenunjangHistori />;
    }
}

export default EntryPemeriksaanPage;
