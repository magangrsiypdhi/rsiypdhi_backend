import { createContext, useContext } from "react";
import type { PemeriksaanUIState } from "../components/entry-pemeriksaan-leftside";

export type EntryPemeriksaanContextValue = {
    state: PemeriksaanUIState;
    pasienId: string;
    trxId: string;
    isSubmitting: boolean;
    updateField: <K extends keyof PemeriksaanUIState>(
        key: K,
        value: PemeriksaanUIState[K],
    ) => void;
    patchState: (partial: Partial<PemeriksaanUIState>) => void;
    onSimpan: () => void;
    onCetakResume: () => void;
};

export const EntryPemeriksaanContext =
    createContext<EntryPemeriksaanContextValue | null>(null);

export function useEntryPemeriksaan(): EntryPemeriksaanContextValue {
    const ctx = useContext(EntryPemeriksaanContext);
    if (!ctx) {
        throw new Error(
            "useEntryPemeriksaan must be used within EntryPemeriksaanLayout",
        );
    }

    return ctx;
}
