import HCaptcha from '@hcaptcha/react-hcaptcha'
import { useForm, usePage } from '@inertiajs/react'
import { useRef } from 'react'
import SideRays from '~/components/SideRays'
import { Button } from '~/components/ui/button'
import { Card, CardContent } from '~/components/ui/card'
import { Field, FieldDescription, FieldLabel } from '~/components/ui/field'
import { Input } from '~/components/ui/input'
import { toast } from '~/components/ui/toast'
import { appVersion } from '~/lib/constants'
import type { UserAuth } from '~/lib/types'

type GantiPasswordPageProps = {
    auth: {
        user: UserAuth
    }
    hcaptcha?: {
        siteKey?: string
    }
}

export default function GantiPasswordPage() {
    const { props } = usePage<GantiPasswordPageProps>()
    const user = props.auth.user
    const hcaptchaSiteKey = props.hcaptcha?.siteKey ?? import.meta.env.VITE_HCAPTCHA_SITE_KEY
    const hcaptchaRef = useRef<HCaptcha>(null)

    const { data, setData, post, processing, errors, setError, clearErrors, reset } = useForm({
        password: '',
        password_confirmation: '',
        hcaptcha_token: '',
    })

    function handleSubmit(event: React.FormEvent) {
        event.preventDefault()
        clearErrors()

        if (!data.hcaptcha_token) {
            setError('hcaptcha_token', 'Silakan selesaikan verifikasi hCaptcha terlebih dahulu.')
            return
        }

        if (data.password !== data.password_confirmation) {
            setError('password_confirmation', 'Konfirmasi password tidak cocok.')
            toast.add({
                type: 'error',
                description: 'Konfirmasi password tidak cocok.',
            })
            return
        }

        post('/ganti_password', {
            preserveScroll: true,
            onSuccess: () => {
                reset()
                hcaptchaRef.current?.resetCaptcha()
                toast.add({
                    type: 'success',
                    description: 'Password berhasil diubah.',
                })
            },
            onError: (formErrors) => {
                hcaptchaRef.current?.resetCaptcha()
                setData('hcaptcha_token', '')

                const message = Object.values(formErrors)[0] ?? 'Gagal mengubah password.'
                toast.add({
                    type: 'error',
                    description: message,
                })
            },
        })
    }

    return (
        <div className="relative flex min-h-svh flex-col items-center justify-center overflow-hidden bg-slate-50 p-6 md:p-10">
            {/* Background Effect - Light Mode */}
            <div className="pointer-events-none absolute inset-0 z-0">
                <SideRays
                    rayColor1="#F59E0B"
                    rayColor2="#38BDF8"
                    origin="left"
                    speed={2.5}
                    intensity={1.8}
                    spread={2}
                    density={5}
                    followMouse
                    blend={0.6}
                    sharpness={0.5}
                    tilt={0}
                    falloff={1.6}
                    glow={0.8}
                    saturation={1.1}
                    dust={0}
                    mouseInfluence={0.5}
                    intro
                    lightMode={true}
                    opacity={0.85}
                />
            </div>

            {/* Konten Utama Ganti Password */}
            <div className="relative z-10 w-full max-w-sm md:max-w-4xl">
                <div className="flex flex-col gap-6">
                    <Card className="overflow-hidden border-slate-200/80 bg-white/90 p-0 backdrop-blur-md">
                        <CardContent className="grid p-0 md:grid-cols-2">
                            <form className="flex flex-col gap-y-4 p-6" noValidate onSubmit={handleSubmit}>
                                <div className="flex flex-col items-start gap-2 text-center">
                                    <div className="flex items-center gap-2">
                                        <img src="/rsiy-pdhi-logo-1.png" alt="Logo RSIY PDHI" className="h-10 w-auto object-contain" />
                                        <h1 className="text-xl font-medium">SIMRS Rsiy Pdhi</h1>
                                    </div>

                                    <p className="text-balance text-muted-foreground">Ubah password akun SIMRS RSIY-PDHI Anda</p>
                                </div>

                                <Field>
                                    <FieldLabel htmlFor="user_id">Username</FieldLabel>
                                    <Input
                                        id="user_id"
                                        name="user_id"
                                        type="text"
                                        placeholder="user_id"
                                        autoComplete="username"
                                        value={user.user_id}
                                        readOnly
                                    />
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="password">Password Baru</FieldLabel>
                                    <Input
                                        id="password"
                                        name="password"
                                        type="password"
                                        placeholder="••••••••"
                                        autoComplete="new-password"
                                        value={data.password}
                                        onChange={(event) => setData('password', event.target.value)}
                                        minLength={8}
                                        required
                                    />
                                    <FieldDescription>Password yang pernah digunakan tidak dapat dipakai kembali.</FieldDescription>
                                    {errors.password && (
                                        <FieldDescription role="alert" className="text-destructive">
                                            {errors.password}
                                        </FieldDescription>
                                    )}
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="password_confirmation">Konfirmasi Password</FieldLabel>
                                    <Input
                                        id="password_confirmation"
                                        name="password_confirmation"
                                        type="password"
                                        placeholder="••••••••"
                                        autoComplete="new-password"
                                        value={data.password_confirmation}
                                        onChange={(event) => setData('password_confirmation', event.target.value)}
                                        minLength={8}
                                        required
                                    />
                                    {errors.password_confirmation && (
                                        <FieldDescription role="alert" className="text-destructive">
                                            {errors.password_confirmation}
                                        </FieldDescription>
                                    )}
                                </Field>

                                <Field>
                                    <HCaptcha
                                        ref={hcaptchaRef}
                                        sitekey={hcaptchaSiteKey}
                                        onVerify={(token) => {
                                            setData('hcaptcha_token', token)
                                            clearErrors('hcaptcha_token')
                                        }}
                                        onExpire={() => setData('hcaptcha_token', '')}
                                        onError={() => setData('hcaptcha_token', '')}
                                    />

                                    {errors.hcaptcha_token && (
                                        <FieldDescription role="alert" className="text-destructive">
                                            {errors.hcaptcha_token}
                                        </FieldDescription>
                                    )}
                                </Field>

                                <Field>
                                    <Button type="submit" disabled={processing}>
                                        {processing ? 'Menyimpan...' : 'Simpan Password'}
                                    </Button>
                                </Field>

                                <div className="border-t pt-4 md:hidden">
                                    <p className="text-sm leading-relaxed text-balance text-muted-foreground">
                                        Assalamu&apos;alaikum. Semoga Allah Subhanahu wa Ta&apos;ala senantiasa memberikan kesehatan, kesembuhan, dan
                                        keberkahan bagi kita semua.
                                    </p>
                                </div>
                            </form>

                            {/* Right Side - Background Image */}
                            <div className="relative hidden overflow-hidden bg-muted md:block">
                                <img
                                    src="/rsiy-pdhi-bg-1.png"
                                    alt="RSIY PDHI"
                                    className="absolute inset-0 h-full w-full object-cover object-bottom dark:brightness-[0.2] dark:grayscale"
                                />

                                <div className="absolute inset-0 bg-linear-to-t from-black/80 via-black/30 to-black/10" />

                                <div className="absolute inset-x-0 top-0 flex justify-end p-6">
                                    <span
                                        className="rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-white/80 backdrop-blur-sm"
                                        suppressHydrationWarning
                                    >
                                        Versi {appVersion}
                                    </span>
                                </div>

                                <div className="absolute inset-x-0 bottom-0 p-8 text-white">
                                    <p className="text-sm leading-relaxed text-balance">
                                        Assalamu&apos;alaikum. Semoga Allah Subhanahu wa Ta&apos;ala senantiasa memberikan kesehatan, kesembuhan, dan
                                        keberkahan bagi kita semua.
                                    </p>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <p className="text-center text-xs text-muted-foreground md:hidden" suppressHydrationWarning>
                        Versi {appVersion}
                    </p>
                </div>
            </div>
        </div>
    )
}
