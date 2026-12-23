import { ShieldCheck } from 'lucide-react'
import { Badge } from '~/components/ui/badge'
import { Card, CardAction, CardContent, CardHeader, CardTitle } from '~/components/ui/card'
import { ScrollArea } from '~/components/ui/scroll-area'
import { Separator } from '~/components/ui/separator'
import { iCareBpjsData } from './consts'

export default function ICareBpjs() {
    return (
        <ScrollArea className="min-h-0 flex-1">
            <div className="p-px">
                <Card className="gap-3 p-3 text-xs shadow-none">
                    <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2 space-y-0 p-0 pb-1">
                        <CardTitle className="flex items-center gap-2 text-sm">
                            <span>Riwayat Pelayanan BPJS Kesehatan (iCare JKN)</span>
                        </CardTitle>
                        <CardAction>
                            <Badge variant="outline" className="font-mono text-[11px] text-emerald-700">
                                {iCareBpjsData.penjamin}
                            </Badge>
                        </CardAction>
                    </CardHeader>

                    <CardContent className="p-0">
                        <Card className="gap-2 rounded-md bg-muted/50 p-3 leading-relaxed shadow-none">
                            <CardHeader className="p-0">
                                <CardTitle className="text-xs font-semibold text-emerald-700">
                                    Penjamin: {iCareBpjsData.penjamin}
                                </CardTitle>
                            </CardHeader>

                            <Separator />

                            <CardContent className="grid grid-cols-1 gap-2 p-0 sm:grid-cols-2">
                                <p className="text-muted-foreground">
                                    No. Kartu JKN:{' '}
                                    <span className="font-mono font-medium text-foreground">
                                        {iCareBpjsData.noKartuJkn}
                                    </span>
                                </p>
                                <p className="text-muted-foreground">
                                    Kode BPJS DPJP:{' '}
                                    <span className="font-mono font-medium text-foreground">
                                        {iCareBpjsData.kodeBpjsDpjp}
                                    </span>
                                </p>
                            </CardContent>
                        </Card>
                    </CardContent>
                </Card>
            </div>
        </ScrollArea>
    )
}
