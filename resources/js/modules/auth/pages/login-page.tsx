import HCaptcha from '@hcaptcha/react-hcaptcha'
import { useForm, usePage } from '@inertiajs/react'
import { useEffect, useRef, useState } from 'react'
import SideRays from '~/components/SideRays'
import { Button } from '~/components/ui/button'
import { Card, CardContent } from '~/components/ui/card'
import { Field, FieldDescription, FieldLabel } from '~/components/ui/field'
import { Input } from '~/components/ui/input'
import { toast } from '~/components/ui/toast'
import { appVersion } from '~/lib/constants'

type LoginPageProps = {
    hcaptcha?: {
        siteKey?: string
        skipLoginCaptcha?: boolean
    }
    flash?: {
        success?: string | null
        error?: string | null
    }
}

export default function LoginPage() {
    const { props } = usePage<LoginPageProps>()
    const skipHCaptcha = props.hcaptcha?.skipLoginCaptcha ?? import.meta.env.VITE_LOGIN_WITH_CHAPTCHA === 'true'
    const hcaptchaSiteKey = props.hcaptcha?.siteKey ?? import.meta.env.VITE_HCAPTCHA_SITE_KEY
    const hcaptchaRef = useRef<HCaptcha>(null)

    const { data, setData, post, processing, errors, setError, clearErrors, transform } = useForm({
        user_id: '',
        password: '',
        hcaptcha_token: '',
    })

    const [loginAttempt, setLoginAttempt] = useState({
        toManyReqAttempt: false,
        reqAttemptRetry: 0,
        isLocked: false,
    })

    useEffect(() => {
        if (props.flash?.success) {
            toast.add({ type: 'success', description: props.flash.success })
        }
        if (props.flash?.error) {
            toast.add({ type: 'error', description: props.flash.error })
        }
    }, [props.flash?.success, props.flash?.error])

    function handleSubmit(event: React.FormEvent) {
        event.preventDefault()
        clearErrors()

        if (!skipHCaptcha && !data.hcaptcha_token) {
            setError('hcaptcha_token', 'Silakan selesaikan verifikasi hCaptcha terlebih dahulu.')
            return
        }

        transform((current) => ({
            user_id: current.user_id.trim(),
            password: current.password,
            ...(skipHCaptcha ? {} : { hcaptcha_token: current.hcaptcha_token }),
        }))

        post('/login', {
            preserveScroll: true,
            onError: (formErrors) => {
                if (!skipHCaptcha) {
                    hcaptchaRef.current?.resetCaptcha()
                    setData('hcaptcha_token', '')
                }

                const message = Object.values(formErrors)[0] ?? 'Login gagal.'
                if (message.toLowerCase().includes('terkunci')) {
                    setLoginAttempt((prev) => ({ ...prev, isLocked: true }))
                }

                toast.add({
                    type: 'error',
                    description: message,
                })
            },
        })
    }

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
                            <form className="flex flex-col gap-y-4 p-6" noValidate onSubmit={handleSubmit}>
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

                                <Field>
                                    <FieldLabel htmlFor="user_id">Username</FieldLabel>
                                    <Input
                                        id="user_id"
                                        name="user_id"
                                        type="text"
                                        placeholder="user_id"
                                        autoComplete="username"
                                        value={data.user_id}
                                        onChange={(event) => setData('user_id', event.target.value)}
                                        required
                                    />
                                    {errors.user_id && (
                                        <FieldDescription role="alert" className="text-destructive">
                                            {errors.user_id}
                                        </FieldDescription>
                                    )}
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="password">Password</FieldLabel>
                                    <Input
                                        id="password"
                                        name="password"
                                        type="password"
                                        placeholder="••••••••"
                                        autoComplete="current-password"
                                        value={data.password}
                                        onChange={(event) => setData('password', event.target.value)}
                                        required
                                    />
                                    {errors.password && (
                                        <FieldDescription role="alert" className="text-destructive">
                                            {errors.password}
                                        </FieldDescription>
                                    )}
                                </Field>

                                {!skipHCaptcha && (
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
                                    <Button
                                        type="submit"
                                        disabled={
                                            processing ||
                                            loginAttempt.toManyReqAttempt ||
                                            loginAttempt.isLocked
                                        }
                                    >
                                        {processing
                                            ? 'Memproses...'
                                            : loginAttempt.isLocked
                                              ? 'Akun Terkunci'
                                              : loginAttempt.toManyReqAttempt
                                                ? `Coba lagi dalam ${loginAttempt.reqAttemptRetry} detik`
                                                : 'Login'}
                                    </Button>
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
