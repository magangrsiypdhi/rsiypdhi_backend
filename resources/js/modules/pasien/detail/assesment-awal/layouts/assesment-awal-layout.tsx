import { useCallback, useEffect, useRef, useState } from "react";
import { Card } from "~/components/ui/card";
import { ScrollArea } from "~/components/ui/scroll-area";
import { useReduceQueryParams } from "~/lib/use-reduce-query-params";
import AssesmentAwalLeftside from "../components/assesment-awal-leftside";
import AssesmentKeperawatan from "../scrollable-tab/assesment-keperawatan";
import { ASESMEN_AWAL_SECTION_IDS } from "../scrollable-tab/consts";
import type { AsesmenAwalSectionId } from "../scrollable-tab/types";

function RekamMedisLayout() {
    const { searchParams, setSearchParams } = useReduceQueryParams();
    const scrollContainerRef = useRef<HTMLDivElement>(null);
    const [scrollRoot, setScrollRoot] = useState<Element | null>(null);
    const [activeSection, setActiveSection] = useState<AsesmenAwalSectionId>(
        ASESMEN_AWAL_SECTION_IDS[0],
    );
    const [isSaving, setIsSaving] = useState(false);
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
        </div>
    );
}

export default RekamMedisLayout;
