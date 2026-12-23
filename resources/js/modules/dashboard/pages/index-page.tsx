import { format } from 'date-fns'
import { id } from 'date-fns/locale'
import {
    ArrowDownRightIcon,
    ArrowUpRightIcon,
    BedDoubleIcon,
    CalendarDaysIcon,
    ChevronRightIcon,
    ClockIcon,
    DownloadIcon,
    StethoscopeIcon,
    UsersIcon,
} from 'lucide-react'
import { Link } from '~/lib/router'
import { Badge } from '~/components/ui/badge'
import { Button } from '~/components/ui/button'
import { Card, CardAction, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '~/components/ui/card'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '~/components/ui/table'

const summaryItems = [
    {
        title: 'Total Pasien Hari Ini',
        value: '128',
        change: '+12,2%',
        trend: 'up' as const,
        description: 'dibanding hari kemarin',
        icon: UsersIcon,
        iconClassName: 'bg-primary/10 text-primary',
    },
    {
        title: 'Rawat Jalan',
        value: '96',
        change: '+8,4%',
        trend: 'up' as const,
        description: 'kunjungan poliklinik',
        icon: StethoscopeIcon,
        iconClassName: 'bg-emerald-500/10 text-emerald-600',
    },
    {
        title: 'Rawat Inap',
        value: '32',
        change: '+4,1%',
        trend: 'up' as const,
        description: 'pasien di bangsal',
        icon: BedDoubleIcon,
        iconClassName: 'bg-sky-500/10 text-sky-600',
    },
    {
        title: 'Menunggu Antrian',
        value: '14',
        change: '-3,2%',
        trend: 'down' as const,
        description: 'pasien belum dilayani',
        icon: ClockIcon,
        iconClassName: 'bg-amber-500/10 text-amber-600',
    },
]

const weeklyVisits = [
    { day: 'Sen', total: 98 },
    { day: 'Sel', total: 112 },
    { day: 'Rab', total: 104 },
    { day: 'Kam', total: 126 },
    { day: 'Jum', total: 88 },
    { day: 'Sab', total: 134 },
    { day: 'Min', total: 128 },
]

const doctorSchedules = [
    { time: '08:00', doctor: 'dr. Ahmad Fauzi, Sp.PD', poli: 'Poli Penyakit Dalam', patients: 12 },
    { time: '09:30', doctor: 'dr. Siti Rahma, Sp.A', poli: 'Poli Anak', patients: 8 },
    { time: '10:00', doctor: 'dr. Budi Santoso, Sp.JP', poli: 'Poli Jantung', patients: 10 },
    { time: '13:00', doctor: 'dr. Maya Lestari, Sp.OG', poli: 'Poli Kandungan', patients: 6 },
]

const recentPatients = [
    { name: 'Ahmad Subarjo', rm: 'RM-001245', poli: 'Penyakit Dalam', status: 'Selesai' },
    { name: 'Siti Aminah', rm: 'RM-001246', poli: 'Anak', status: 'Diperiksa' },
    { name: 'Rudi Hartono', rm: 'RM-001247', poli: 'Jantung', status: 'Menunggu' },
    { name: 'Dewi Sartika', rm: 'RM-001248', poli: 'Kandungan', status: 'Diperiksa' },
    { name: 'Bambang Wijaya', rm: 'RM-001249', poli: 'Umum', status: 'Selesai' },
]

const statusStyles: Record<string, string> = {
    Selesai: 'border-emerald-500/20 bg-emerald-500/10 text-emerald-700',
    Diperiksa: 'border-primary/20 bg-primary/10 text-primary',
    Menunggu: 'border-amber-500/20 bg-amber-500/10 text-amber-700',
}

const maxVisits = Math.max(...weeklyVisits.map((item) => item.total))

function DashboardIndexPage() {
    const today = format(new Date(), 'EEEE, d MMMM yyyy', { locale: id })

    return (
        <div className="flex flex-1 flex-col gap-4 overflow-y-auto p-4">
            {/* Header */}
            <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div className="flex flex-col gap-1">
                    <h1 className="text-2xl font-semibold tracking-tight">Dashboard</h1>
                    <p className="text-sm text-muted-foreground">Ringkasan operasional SIMRS RSIY PDHI.</p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <Badge variant="outline" className="h-7 gap-1.5 px-2.5 text-[0.6875rem]">
                        <CalendarDaysIcon />
                        {today}
                    </Badge>
                    <Button variant="outline" size="sm">
                        <DownloadIcon />
                        Unduh Laporan
                    </Button>
                </div>
            </div>

            {/* Ringkasan */}
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {summaryItems.map((item) => {
                    const Icon = item.icon
                    const TrendIcon = item.trend === 'up' ? ArrowUpRightIcon : ArrowDownRightIcon

                    return (
                        <Card key={item.title} size="sm">
                            <CardHeader>
                                <CardDescription>{item.title}</CardDescription>
                                <CardAction>
                                    <div className={`flex size-8 items-center justify-center rounded-md ${item.iconClassName}`}>
                                        <Icon className="size-4" />
                                    </div>
                                </CardAction>
                            </CardHeader>
                            <CardContent>
                                <div className="flex items-end justify-between gap-2">
                                    <div className="text-2xl font-semibold tabular-nums">{item.value}</div>
                                    <Badge variant="secondary" className="gap-0.5">
                                        <TrendIcon />
                                        {item.change}
                                    </Badge>
                                </div>
                                <p className="mt-1 text-xs text-muted-foreground">{item.description}</p>
                            </CardContent>
                        </Card>
                    )
                })}
            </div>

            {/* Grafik & Jadwal */}
            <div className="grid gap-4 xl:grid-cols-3">
                <Card className="xl:col-span-2">
                    <CardHeader>
                        <CardTitle>Kunjungan 7 Hari Terakhir</CardTitle>
                        <CardDescription>Jumlah kunjungan pasien per hari.</CardDescription>
                        <CardAction>
                            <Badge variant="outline">Minggu ini</Badge>
                        </CardAction>
                    </CardHeader>
                    <CardContent>
                        <div className="flex h-56 items-end gap-2 sm:gap-3">
                            {weeklyVisits.map((item) => (
                                <div key={item.day} className="flex h-full flex-1 flex-col items-center gap-2">
                                    <div className="relative flex w-full flex-1 items-end overflow-hidden rounded-md bg-muted/50">
                                        <div
                                            className={`w-full rounded-md transition-colors ${
                                                item.day === 'Min' ? 'bg-primary' : 'bg-primary/40 hover:bg-primary/60'
                                            }`}
                                            style={{ height: `${(item.total / maxVisits) * 100}%` }}
                                            title={`${item.total} kunjungan`}
                                        />
                                    </div>
                                    <span className="text-[0.625rem] text-muted-foreground">{item.day}</span>
                                </div>
                            ))}
                        </div>
                        <div className="mt-4 flex items-center justify-between border-t pt-3">
                            <p className="text-xs text-muted-foreground">
                                Total minggu ini <span className="font-medium text-foreground">790 kunjungan</span>
                            </p>
                            <p className="flex items-center gap-1 text-xs text-emerald-600">
                                <ArrowUpRightIcon className="size-3" />
                                6,8% dari minggu lalu
                            </p>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Jadwal Dokter Hari Ini</CardTitle>
                        <CardDescription>Praktik poliklinik yang sedang berjalan.</CardDescription>
                        <CardAction>
                            <Button variant="ghost" size="icon-sm">
                                <ChevronRightIcon />
                            </Button>
                        </CardAction>
                    </CardHeader>
                    <CardContent>
                        <ul className="flex flex-col">
                            {doctorSchedules.map((schedule, index) => (
                                <li
                                    key={`${schedule.time}-${schedule.doctor}`}
                                    className={`flex items-start gap-3 py-2.5 ${index !== doctorSchedules.length - 1 ? 'border-b' : ''}`}
                                >
                                    <div className="flex w-11 shrink-0 items-center justify-center rounded-md bg-muted px-1.5 py-1">
                                        <span className="text-[0.6875rem] font-semibold tabular-nums">{schedule.time}</span>
                                    </div>
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate text-xs font-medium">{schedule.doctor}</p>
                                        <p className="truncate text-[0.6875rem] text-muted-foreground">{schedule.poli}</p>
                                    </div>
                                    <Badge variant="secondary" className="shrink-0">
                                        {schedule.patients} pasien
                                    </Badge>
                                </li>
                            ))}
                        </ul>
                    </CardContent>
                </Card>
            </div>

            {/* Pasien Terbaru */}
            <Card className="pb-0">
                <CardHeader>
                    <CardTitle>Pasien Terbaru</CardTitle>
                    <CardDescription>Daftar pasien yang baru saja mendaftar hari ini.</CardDescription>
                    <CardAction>
                        <Badge variant="secondary">Hari ini</Badge>
                    </CardAction>
                </CardHeader>
                <CardContent className="px-0">
                    <Table className="[&_td]:px-4 [&_th]:px-4">
                        <TableHeader className="bg-muted/40">
                            <TableRow>
                                <TableHead>Pasien</TableHead>
                                <TableHead>No. RM</TableHead>
                                <TableHead>Poliklinik</TableHead>
                                <TableHead className="text-right">Status</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {recentPatients.map((patient) => (
                                <TableRow key={patient.rm}>
                                    <TableCell>
                                        <div className="flex items-center gap-2">
                                            <div className="flex size-7 items-center justify-center rounded-full bg-muted text-[0.625rem] font-semibold text-muted-foreground">
                                                {patient.name
                                                    .split(' ')
                                                    .map((part) => part[0])
                                                    .slice(0, 2)
                                                    .join('')}
                                            </div>
                                            <span className="font-medium">{patient.name}</span>
                                        </div>
                                    </TableCell>
                                    <TableCell className="text-muted-foreground">{patient.rm}</TableCell>
                                    <TableCell>{patient.poli}</TableCell>
                                    <TableCell className="text-right">
                                        <Badge variant="outline" className={statusStyles[patient.status]}>
                                            {patient.status}
                                        </Badge>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </CardContent>
                <CardFooter className="justify-end border-t">
                    <Button variant="ghost" size="sm" render={<Link to="/dashboard/pasien/list" />}>
                        Lihat semua pasien
                        <ChevronRightIcon />
                    </Button>
                </CardFooter>
            </Card>
        </div>
    )
}

export default DashboardIndexPage
