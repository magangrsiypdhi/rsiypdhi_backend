import HCaptcha from '@hcaptcha/react-hcaptcha'
import { useForm } from '@tanstack/react-form'
import { useEffect, useRef, useState } from 'react'
import { useNavigate } from '~/lib/router'
import SideRays from '~/components/SideRays'
import { Button } from '~/components/ui/button'
import { Card, CardContent } from '~/components/ui/card'
import { Field, FieldDescription, FieldGroup, FieldLabel } from '~/components/ui/field'
import { Input } from '~/components/ui/input'
import { toast } from '~/components/ui/toast'
import { api, getErrorOnCatch } from '~/lib/axios'
import { appVersion } from '~/lib/constants'

export default function LoginPage() {
    const navigate = useNavigate()
    // LOGIN_WITH_CHAPTCHA=true -> skip hCaptcha on login (must match backend env).
    const skipHCaptcha = import.meta.env.VITE_LOGIN_WITH_CHAPTCHA === 'true'
    const hcaptchaRef = useRef<HCaptcha>(null)
    const [hcaptcha, setHCaptcha] = useState<{ token: string | null; error: string }>({
        token: null,
        error: '',
    })
    const [loginAttempt, setLoginAttempt] = useState({
        toManyReqAttempt: false,
        reqAttemptRetry: 0,
        isLocked: false,
    })

    const form = useForm({
        defaultValues: {
            user_id: '',
            password: '',
        },
        onSubmit: async ({ value }) => {
            if (!skipHCaptcha && !hcaptcha.token) {
                setHCaptcha((prev) => ({ ...prev, error: 'Silakan selesaikan verifikasi hCaptcha terlebih dahulu.' }))
                return
            }

            try {
                await api.get('/sanctum/csrf-cookie')
                await api.post('/api/auth/login', {
                    user_id: value.user_id.trim(),
                    password: value.password,
                    ...(skipHCaptcha ? {} : { hcaptcha_token: hcaptcha.token }),
                })

                navigate('/dashboard/pasien/list')
            } catch (error) {
                if (!skipHCaptcha) {
                    hcaptchaRef.current?.resetCaptcha()
                    setHCaptcha((prev) => ({ ...prev, token: null }))
                }

                const getErrorData = getErrorOnCatch(error)
                if (getErrorData.status_code === 429) {
                    const retryAfter = Number(getErrorData.message.match(/\d+/)?.[0])
                    setLoginAttempt((prev) => ({
                        ...prev,
                        toManyReqAttempt: true,
                        reqAttemptRetry: Number.isFinite(retryAfter) ? retryAfter : 59,
                    }))
                }

                if (getErrorData.status_code === 423) {
                    setLoginAttempt((prev) => ({ ...prev, isLocked: true }))
                }

                toast.add({
                    type: 'error',
                    description: getErrorData.message,
                })
            }
        },
    })

    useEffect(() => {
        if (!loginAttempt.toManyReqAttempt) return

        const interval = setInterval(() => {
            setLoginAttempt((prev) => {
                if (prev.reqAttemptRetry <= 1) {
                    clearInterval(interval)

                    return { ...prev, toManyReqAttempt: false, reqAttemptRetry: 0 }
                }

                return { ...prev, reqAttemptRetry: prev.reqAttemptRetry - 1 }
            })
        }, 1000)

        return () => clearInterval(interval)
    }, [loginAttempt.toManyReqAttempt])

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

            {/* Konten Utama Login */}
            <div className="relative z-10 w-full max-w-sm md:max-w-4xl">
                <div className="flex flex-col gap-6">
                    <Card className="overflow-hidden border-slate-200/80 bg-white/90 p-0 backdrop-blur-md">
                        <CardContent className="grid p-0 md:grid-cols-2">
                            <form
                                className="flex flex-col gap-y-4 p-6"
                                noValidate
                                onSubmit={(event) => {
                                    event.preventDefault()
                                    form.handleSubmit()
                                }}
                            >
                                <div className="flex flex-col items-start gap-2 text-center">
                                    <div className="flex items-center gap-2">
                                        <img
                                            src="/rsiy-pdhi-logo-1.png"
                                            alt="Logo RSIY PDHI"
                                            className="h-10 w-auto object-contain"
                                        />
                                        <h1 className="text-xl font-medium">SIMRS Rsiy Pdhi</h1>
                                    </div>
                                    <p className="text-balance text-muted-foreground">
                                        Masuk untuk mengakses SIMRS RSIY-PDHI
                                    </p>
                                </div>

                                <form.Field name="user_id">
                                    {(field) => (
                                        <Field>
                                            <FieldLabel htmlFor={field.name}>Username</FieldLabel>
                                            <Input
                                                id={field.name}
                                                name={field.name}
                                                type="text"
                                                placeholder="user_id"
                                                autoComplete="username"
                                                value={field.state.value}
                                                onBlur={field.handleBlur}
                                                onChange={(event) => field.handleChange(event.target.value)}
                                                required
                                            />
                                        </Field>
                                    )}
                                </form.Field>

                                <form.Field name="password">
                                    {(field) => (
                                        <Field>
                                            <FieldLabel htmlFor={field.name}>Password</FieldLabel>
                                            <Input
                                                id={field.name}
                                                name={field.name}
                                                type="password"
                                                placeholder="••••••••"
                                                autoComplete="current-password"
                                                value={field.state.value}
                                                onBlur={field.handleBlur}
                                                onChange={(event) => field.handleChange(event.target.value)}
                                                required
                                            />
                                        </Field>
                                    )}
                                </form.Field>

                                {!skipHCaptcha && (
                                    <Field>
                                        <HCaptcha
                                            ref={hcaptchaRef}
                                            sitekey={import.meta.env.VITE_HCAPTCHA_SITE_KEY}
                                            onVerify={(token) => {
                                                setHCaptcha({ token, error: '' })
                                            }}
                                            onExpire={() => setHCaptcha((prev) => ({ ...prev, token: null }))}
                                            onError={() => setHCaptcha((prev) => ({ ...prev, token: null }))}
                                        />
                                        {hcaptcha.error && (
                                            <FieldDescription role="alert" className="text-destructive">
                                                {hcaptcha.error}
                                            </FieldDescription>
                                        )}
                                    </Field>
                                )}

                                {loginAttempt.toManyReqAttempt && (
                                    <FieldDescription role="alert" className="text-destructive">
                                        Terlalu banyak percobaan masuk. Silakan coba lagi dalam{' '}
                                        {loginAttempt.reqAttemptRetry} detik.
                                    </FieldDescription>
                                )}

                                {loginAttempt.isLocked && (
                                    <FieldDescription role="alert" className="text-destructive">
                                        Akun anda terkunci. Silakan hubungi administrator untuk membuka akses.
                                    </FieldDescription>
                                )}

                                <Field>
                                    <form.Subscribe selector={(state) => state.isSubmitting}>
                                        {(isSubmitting) => (
                                            <Button
                                                type="submit"
                                                disabled={
                                                    isSubmitting ||
                                                    loginAttempt.toManyReqAttempt ||
                                                    loginAttempt.isLocked
                                                }
                                            >
                                                {isSubmitting
                                                    ? 'Memproses...'
                                                    : loginAttempt.isLocked
                                                      ? 'Akun Terkunci'
                                                      : loginAttempt.toManyReqAttempt
                                                        ? `Coba lagi dalam ${loginAttempt.reqAttemptRetry} detik`
                                                        : 'Login'}
                                            </Button>
                                        )}
                                    </form.Subscribe>
                                </Field>

                                <div className="border-t pt-4 md:hidden">
                                    <p className="text-sm leading-relaxed text-balance text-muted-foreground">
                                        Assalamu&apos;alaikum. Semoga Allah Subhanahu wa Ta&apos;ala senantiasa
                                        memberikan kesehatan, kesembuhan, dan keberkahan bagi kita semua.
                                    </p>
                                </div>
                            </form>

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
                                        Assalamu&apos;alaikum. Semoga Allah Subhanahu wa Ta&apos;ala senantiasa
                                        memberikan kesehatan, kesembuhan, dan keberkahan bagi kita semua.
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
