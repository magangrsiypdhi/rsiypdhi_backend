import { FileCheck2 } from 'lucide-react'
import { Badge } from '~/components/ui/badge'
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '~/components/ui/card'
import { ScrollArea } from '~/components/ui/scroll-area'
import { Separator } from '~/components/ui/separator'
import { berkasScanData } from './consts'

export default function FileScan() {
    return (
        <ScrollArea className="min-h-0 flex-1">
            <div className="p-px">
                <Card className="gap-3 p-3 text-xs shadow-none">
                    <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2 space-y-0 p-0 pb-1">
                        <CardTitle className="flex items-center gap-2 text-sm">
                            <span>Berkas Scan Rekam Medis</span>
                        </CardTitle>
                        <CardAction className="flex items-center gap-1.5">
                            <Badge variant="outline" className="font-mono text-[11px] text-emerald-700">
                                RM: {berkasScanData.noRm}
                            </Badge>
                            <Badge variant="outline" className="font-mono text-[11px]">
                                {berkasScanData.items.length} Berkas
                            </Badge>
                        </CardAction>
                    </CardHeader>

                    <CardContent className="grid grid-cols-1 gap-3 p-0 md:grid-cols-3">
                        {berkasScanData.items.map((item) => (
                            <Card
                                key={item.id}
                                className="min-w-0 gap-1.5 rounded-md bg-muted/50 p-3 leading-relaxed shadow-none"
                            >
                                <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0">
                                    <span className="font-mono text-[11px] font-medium text-emerald-700">
                                        {item.tanggal}
                                    </span>
                                </CardHeader>

                                <Separator />

                                <CardContent className="space-y-1 p-0">
                                    <CardTitle className="text-xs font-semibold text-foreground">
                                        {item.judul}
                                    </CardTitle>
                                    <CardDescription className="text-[11px] leading-relaxed">
                                        {item.deskripsi}
                                    </CardDescription>
                                </CardContent>
                            </Card>
                        ))}
                    </CardContent>
                </Card>
            </div>
        </ScrollArea>
    )
}
