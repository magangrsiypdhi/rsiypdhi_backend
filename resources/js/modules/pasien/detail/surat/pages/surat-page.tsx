import { useReduceQueryParams } from '~/lib/use-reduce-query-params'
import DischargePlanning from '../tabs/discharge-planning/discharge-planning'
import HistorySkdpRs from '../tabs/history-skdp-rs/history-skdp-rs'
import SuratKematian from '../tabs/kematian/kematian'
import KesehatanJiwa from '../tabs/kesehatan-jiwa/kesehatan-jiwa'
import KeteranganEmergency from '../tabs/keterangan-emergency/keterangan-emergency'
import KeteranganSakit from '../tabs/keterangan-sakit/keterangan-sakit'
import KeteranganSehat from '../tabs/keterangan-sehat/keterangan-sehat'
import PengantarAudiometri from '../tabs/pengantar-audiometri/pengantar-audiometri'
import SuratPerintahMondok from '../tabs/perintah-mondok/perintah-mondok'
import RiwayatSep from '../tabs/riwayat-sep/riwayat-sep'
import RujukInternal from '../tabs/rujuk-internal/rujuk-internal'
import RujukanFktp from '../tabs/rujukan-fktp/rujukan-fktp'
import Skdp from '../tabs/skdp/skdp'
import SkdpOffline from '../tabs/skdp-offline/skdp-offline'
import SkdpOnline from '../tabs/skdp-online/skdp-online'

function SuratPage() {
    const { searchParams } = useReduceQueryParams()
    const activeTab = searchParams.get('tab')

    if (!activeTab) return null

    switch (activeTab) {
        case 'surat_keterangan_sakit':
            return <KeteranganSakit />
        case 'surat_keterangan_sehat':
            return <KeteranganSehat />
        case 'surat_keterangan_emergency':
            return <KeteranganEmergency />
        case 'skdp':
            return <Skdp />
        case 'skdp_offline':
            return <SkdpOffline />
        case 'skdp_online':
            return <SkdpOnline />
        case 'history_skdp_rs':
            return <HistorySkdpRs />
        case 'riwayat_sep':
            return <RiwayatSep />
        case 'rujukan_fktp':
            return <RujukanFktp />
        case 'discharge_planning':
            return <DischargePlanning />
        case 'kesehatan_jiwa':
            return <KesehatanJiwa />
        case 'surat_perintah_mondok':
            return <SuratPerintahMondok />
        case 'surat_rujuk_internal':
            return <RujukInternal />
        case 'surat_pengantar_audiometri':
            return <PengantarAudiometri />
        case 'surat_kematian':
            return <SuratKematian />
    }
}

export default SuratPage
