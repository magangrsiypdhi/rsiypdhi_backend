import { FileText } from 'lucide-react'
import { Badge } from '~/components/ui/badge'
import { Card, CardAction, CardContent, CardHeader, CardTitle } from '~/components/ui/card'
import { ScrollArea } from '~/components/ui/scroll-area'
import { Separator } from '~/components/ui/separator'
import { cn } from '~/lib/utils'
import { cpptData } from './consts'

export default function Cppt() {
    return (
        <ScrollArea className="min-h-0 flex-1">
            <div className="p-px">
                <Card className="gap-3 p-3 text-xs shadow-none">
                    <CardHeader className="flex flex-row items-center justify-between gap-2 space-y-0 p-0 pb-1">
                        <CardTitle className="flex items-center gap-2 text-sm">
                            <span>Catatan Perkembangan Pasien Terintegrasi (CPPT)</span>
                        </CardTitle>
                        <CardAction>
                            <Badge variant="outline" className="font-mono text-[11px] text-emerald-700">
                                {cpptData.length} Catatan
                            </Badge>
                        </CardAction>
                    </CardHeader>

                    <CardContent className="space-y-3 p-0">
                        {cpptData.map((item) => (
                            <Card
                                key={item.id}
                                className="gap-2 rounded-md bg-muted/50 p-3 leading-relaxed shadow-none"
                            >
                                <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2 space-y-0 p-0">
                                    <CardTitle className="flex min-w-0 items-center gap-2 text-xs font-semibold">
                                        <Badge
                                            variant="outline"
                                            className={cn(
                                                'h-5 shrink-0 rounded px-1.5 text-[10px] font-semibold tracking-wide',
                                                item.role === 'DOKTER' ? 'text-emerald-700' : 'text-teal-700',
                                            )}
                                        >
                                            {item.role}
                                        </Badge>
                                        <span className="truncate text-foreground">{item.petugas}</span>
                                    </CardTitle>
                                    <CardAction className="shrink-0 font-mono text-[11px] text-muted-foreground">
                                        {item.waktu}
                                    </CardAction>
                                </CardHeader>

                                <Separator />

                                <CardContent className="space-y-1 p-0 text-foreground">
                                    <p>
                                        <span className="font-semibold text-muted-foreground">S:</span> {item.soap.s}
                                    </p>
                                    <p>
                                        <span className="font-semibold text-muted-foreground">O:</span> {item.soap.o}
                                    </p>
                                    <p>
                                        <span className="font-semibold text-muted-foreground">A:</span> {item.soap.a}
                                    </p>
                                    <p>
                                        <span className="font-semibold text-muted-foreground">P:</span> {item.soap.p}
                                    </p>
                                </CardContent>
                            </Card>
                        ))}
                    </CardContent>
                </Card>
            </div>
        </ScrollArea>
    )
}
