import type { KfrData, KfrFormValues } from "./types";

export const initialKfrValues: KfrFormValues = {
    anjuran: "",
    suspekPak: "",
    suspekPakKeterangan: "",
    frekuensiPerSiklus: "",
    tindakan: "",
    evaluasi: "",
};

export function mapKfr(data: KfrData): KfrFormValues {
    return {
        anjuran: data.anjuran ?? "",
        suspekPak: data.suspek_pak ?? "",
        suspekPakKeterangan: data.suspek_pak_keterangan ?? "",
        frekuensiPerSiklus: data.frekuensi_per_siklus ?? "",
        tindakan: data.tindakan ?? "",
        evaluasi: data.evaluasi ?? "",
    };
}

export function mapKfrPayload(values: KfrFormValues): KfrData {
    return {
        anjuran: values.anjuran.trim(),
        suspek_pak: values.suspekPak,
        suspek_pak_keterangan:
            values.suspekPak === "ya" ? values.suspekPakKeterangan.trim() : "",
        frekuensi_per_siklus: values.frekuensiPerSiklus,
        tindakan: values.tindakan.trim(),
        evaluasi: values.evaluasi.trim(),
    };
}
