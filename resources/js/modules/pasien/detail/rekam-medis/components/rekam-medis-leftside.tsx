import {
    FileScan,
    FileSpreadsheet,
    FileText,
    FlaskConical,
    History,
    ShieldCheck,
    type LucideIcon,
} from "lucide-react";
import { Card } from "~/components/ui/card";
import { Item, ItemContent, ItemMedia, ItemTitle } from "~/components/ui/item";
import { ScrollArea } from "~/components/ui/scroll-area";
import { cn } from "~/lib/utils";
import { useQueryParams } from "~/hooks/use-query-params";

type KunjunganTabId =
    | "resume_medis"
    | "lab_radiologi"
    | "cppt"
    | "file_scan"
    | "icare_bpjs"
    | "riwayat_kunjungan";

type KunjunganTabItem = {
    id: KunjunganTabId;
    label: string;
    icon: LucideIcon;
    completed?: boolean;
};

const kunjunganTabs: KunjunganTabItem[] = [
    {
        id: "riwayat_kunjungan",
        label: "Riwayat Kunjungan",
        icon: History,
        completed: true,
    },
    {
        id: "resume_medis",
        label: "Resume Medis",
        icon: FileSpreadsheet,
        completed: true,
    },
    // {
    //     id: 'lab_radiologi',
    //     label: 'Lab & Radiologi',
    //     icon: FlaskConical,
    //     completed: false,
    // },
    {
        id: "cppt",
        label: "CPPT",
        icon: FileText,
        completed: false,
    },
    {
        id: "file_scan",
        label: "File Scan",
        icon: FileScan,
        completed: false,
    },
    {
        id: "icare_bpjs",
        label: "iCare BPJS",
        icon: ShieldCheck,
        completed: false,
    },
];

export default function RekamMedisLeftside() {
    const { searchParams, setQueryParams } = useQueryParams();
    const activeId = searchParams.get("tab") ?? kunjunganTabs[0].id;

    return (
        <Card className="flex h-full min-h-0 flex-1 flex-col gap-0 divide-y overflow-hidden py-0">
            <ScrollArea className="min-h-0 flex-1">
                <div className="flex flex-col p-1.5">
                    {kunjunganTabs
                        .filter((tab) => tab.id !== "resume_medis")
                        .map((tab) => {
                            const Icon = tab.icon;
                            const isActive = activeId === tab.id;

                            return (
                                <Item
                                    key={tab.id}
                                    size="xs"
                                    variant={isActive ? "muted" : "default"}
                                    onClick={() => {
                                        setQueryParams(
                                            { tab: tab.id },
                                            { replace: true },
                                        );
                                    }}
                                    className={cn(
                                        "w-full cursor-pointer items-center gap-2 px-2.5 py-2 text-left transition-colors",
                                        isActive
                                            ? "bg-muted ring ring-foreground/10 font-medium text-foreground"
                                            : "hover:bg-muted/50",
                                    )}
                                >
                                    <ItemMedia
                                        variant="icon"
                                        className="shrink-0"
                                    >
                                        <Icon className="size-3.5" />
                                    </ItemMedia>
                                    <ItemContent className="min-w-0">
                                        <ItemTitle className="truncate text-xs leading-none">
                                            {tab.label}
                                        </ItemTitle>
                                    </ItemContent>
                                </Item>
                            );
                        })}
                </div>
            </ScrollArea>
        </Card>
    );
}
