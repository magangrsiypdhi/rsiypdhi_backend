import { useCallback, useEffect, useRef, useState } from "react";
import { api, getErrorOnCatch, type ApiSuccessResponse } from "~/lib/axios";
import { Card } from "~/components/ui/card";
import { ScrollArea } from "~/components/ui/scroll-area";
import { useReduceQueryParams } from "~/lib/use-reduce-query-params";
import { useParams, useSearchParams } from "~/lib/router";
import { toast } from "~/components/ui/toast";
import AssesmentAwalLeftside from "../components/assesment-awal-leftside";
import AssesmentKeperawatan from "../scrollable-tab/assesment-keperawatan";
import LaboratoriumTab from "../scrollable-tab/laboratorium-tab";
import { ASESMEN_AWAL_SECTION_IDS } from "../scrollable-tab/consts";
import type { AsesmenAwalSectionId } from "../scrollable-tab/types";

function RekamMedisLayout() {
    const { searchParams, setSearchParams } = useReduceQueryParams();
    const { pasien_id: pasienId = "" } = useParams<{ pasien_id: string }>();
    const [pageSearchParams] = useSearchParams();
    const trxId =
        pageSearchParams.get("trx_id") ??
        pageSearchParams.get("medis_id") ??
        "";
    const scrollContainerRef = useRef<HTMLDivElement>(null);
    const [scrollRoot, setScrollRoot] = useState<Element | null>(null);
    const [activeSection, setActiveSection] = useState<AsesmenAwalSectionId>(
        ASESMEN_AWAL_SECTION_IDS[0],
    );
    const [isSaving, setIsSaving] = useState(false);
    const [isOpeningLaboratorium, setIsOpeningLaboratorium] = useState(false);
    const [isLaboratoriumOpen, setIsLaboratoriumOpen] = useState(false);
    const saveHandlerRef = useRef<(() => Promise<void>) | null>(null);

    const registerSaveHandler = useCallback((handler: () => Promise<void>) => {
        saveHandlerRef.current = handler;
    }, []);

    useEffect(() => {
        const viewport =
            scrollContainerRef.current?.querySelector(
                '[data-slot="scroll-area-viewport"]',
            ) ?? null;
        setScrollRoot(viewport);
    }, []);

    const handleSelectSection = (sectionId: AsesmenAwalSectionId) => {
        setActiveSection(sectionId);
        document.getElementById(sectionId)?.scrollIntoView({
            behavior: "smooth",
            block: "start",
        });
    };

    const handleSaveAsesmen = async () => {
        await saveHandlerRef.current?.();
    };

    const handleOpenLaboratorium = async () => {
        if (!pasienId || !trxId || isOpeningLaboratorium) {
            toast.add({
                type: "error",
                description: "ID pasien atau transaksi medis belum tersedia.",
            });
            return;
        }

        setIsOpeningLaboratorium(true);
        try {
            await api.post<
                ApiSuccessResponse<{ copied_diagnosa_count: number }>
            >(
                `/api/rawat_jalan/pasien/${encodeURIComponent(pasienId)}/asesmen_awal/laboratorium/copy-diagnosa`,
                { trx_id: trxId },
            );
            setIsLaboratoriumOpen(true);
        } catch (error) {
            const response = getErrorOnCatch(error);
            toast.add({
                type: "error",
                description:
                    response.message === "Data Diagnosa tidak ada"
                        ? "Data Diagnosa tidak ada"
                        : response.message,
            });
        } finally {
            setIsOpeningLaboratorium(false);
        }
    };

    return (
        <div className="grid h-full min-h-0 grid-cols-[280px_minmax(0,1fr)] gap-x-3">
            {/* Sidebar */}
            <AssesmentAwalLeftside
                searchParams={searchParams}
                setSearchParams={setSearchParams}
                activeSection={activeSection}
                onSelectSection={handleSelectSection}
                onSave={handleSaveAsesmen}
                isSaving={isSaving}
                onLaboratorium={handleOpenLaboratorium}
                isOpeningLaboratorium={isOpeningLaboratorium}
            />

            {/* Main Content */}
            <Card
                ref={scrollContainerRef}
                className="min-h-0 overflow-hidden py-0 shadow-none ring-0 bg-transparent"
            >
                <ScrollArea className="h-full">
                    <div className="p-px">
                        <AssesmentKeperawatan
                            scrollRoot={scrollRoot}
                            onActiveSectionChange={setActiveSection}
                            onRegisterSave={registerSaveHandler}
                            onSavingChange={setIsSaving}
                        />
                    </div>
                </ScrollArea>
            </Card>
            <LaboratoriumTab
                open={isLaboratoriumOpen}
                onOpenChange={setIsLaboratoriumOpen}
                rawat="RJ"
                pasien_id={pasienId}
                trx_id={trxId}
            />
        </div>
    );
}

export default RekamMedisLayout;
