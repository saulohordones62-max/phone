import { Form, Head } from '@inertiajs/react';
import { ArrowLeft, LoaderCircle, MailCheck } from 'lucide-react';
import {
    useEffect,
    useRef,
    useState,
    type ClipboardEvent,
    type KeyboardEvent,
    type ReactNode,
} from 'react';
import LoginLayout from '@/layouts/auth/login-layout';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { login } from '@/routes';
import { verify as verifyCode, resend } from '@/routes/password/code';

type Props = {
    email: string;
    resendAvailableIn: number;
    status?: string;
    errors?: Record<string, string>;
};

export default function VerifyPasswordCode({
    email,
    resendAvailableIn,
    status,
    errors = {},
}: Props) {
    const [digits, setDigits] = useState<string[]>(Array(6).fill(''));
    const [cooldown, setCooldown] = useState(resendAvailableIn);
    const inputs = useRef<Array<HTMLInputElement | null>>([]);

    useEffect(() => {
        if (cooldown <= 0) return;
        const interval = window.setInterval(() => {
            setCooldown((remaining) => Math.max(remaining - 1, 0));
        }, 1000);

        return () => window.clearInterval(interval);
    }, [cooldown]);

    function updateDigit(index: number, value: string) {
        const enteredDigits = value.replace(/\D/g, '').slice(0, 6);

        if (enteredDigits.length > 1) {
            setDigits((current) => {
                const next = [...current];
                Array.from(enteredDigits).forEach((digit, offset) => {
                    if (index + offset < 6) next[index + offset] = digit;
                });
                return next;
            });
            inputs.current[Math.min(index + enteredDigits.length, 5)]?.focus();
            return;
        }

        const digit = enteredDigits;
        setDigits((current) => {
            const next = [...current];
            next[index] = digit;
            return next;
        });

        if (digit && index < 5) inputs.current[index + 1]?.focus();
    }

    function pasteCode(event: ClipboardEvent<HTMLDivElement>) {
        const pasted = event.clipboardData
            .getData('text')
            .replace(/\D/g, '')
            .slice(0, 6);
        if (!pasted) return;

        event.preventDefault();
        setDigits(Array.from({ length: 6 }, (_, index) => pasted[index] ?? ''));
        inputs.current[Math.min(pasted.length, 5)]?.focus();
    }

    function moveBackOnDelete(
        index: number,
        event: KeyboardEvent<HTMLInputElement>,
    ) {
        if (event.key === 'Backspace' && !digits[index] && index > 0) {
            inputs.current[index - 1]?.focus();
        }
    }

    return (
        <>
            <Head title="Verificar código · PhoneTech Pro" />

            <div className="overflow-hidden rounded-[30px] border border-white/10 bg-[#0b1423]/90 shadow-[0_32px_100px_-32px_rgba(0,0,0,0.9)] backdrop-blur-2xl sm:rounded-[34px]">
                <div className="px-7 pt-8 text-center sm:px-9">
                    <span className="mx-auto mb-5 grid size-14 place-items-center rounded-2xl border border-blue-300/20 bg-blue-500/15 text-blue-100">
                        <MailCheck className="size-6" aria-hidden="true" />
                    </span>
                    <h1 className="font-display text-xl font-semibold tracking-tight text-white">
                        Confira seu e-mail
                    </h1>
                    <p className="mt-2 text-sm leading-6 text-slate-300/75">
                        Se a conta estiver cadastrada, enviamos um código para{' '}
                        <span className="font-medium text-slate-100">
                            {email}
                        </span>
                        .
                    </p>
                </div>

                <div className="px-7 pt-7 pb-8 sm:px-9">
                    {status && (
                        <div
                            role="status"
                            className="mb-5 rounded-xl border border-blue-300/20 bg-blue-400/10 px-4 py-3 text-sm leading-5 text-blue-100"
                        >
                            {status}
                        </div>
                    )}
                    <InputError
                        message={errors.email}
                        className="mb-5 text-center"
                    />

                    <Form {...verifyCode.form()}>
                        {({ processing }) => (
                            <div className="grid gap-5">
                                <div className="grid gap-3" onPaste={pasteCode}>
                                    <Label
                                        className="text-center text-slate-200"
                                        htmlFor="code-digit-0"
                                    >
                                        Código de 6 dígitos
                                    </Label>
                                    <input
                                        type="hidden"
                                        name="code"
                                        value={digits.join('')}
                                    />
                                    <div className="flex justify-center gap-2 sm:gap-3">
                                        {digits.map((digit, index) => (
                                            <input
                                                key={index}
                                                ref={(element) => {
                                                    inputs.current[index] =
                                                        element;
                                                }}
                                                id={
                                                    index === 0
                                                        ? 'code-digit-0'
                                                        : undefined
                                                }
                                                type="text"
                                                inputMode="numeric"
                                                autoComplete={
                                                    index === 0
                                                        ? 'one-time-code'
                                                        : 'off'
                                                }
                                                aria-label={`Dígito ${index + 1} do código`}
                                                value={digit}
                                                onChange={(event) =>
                                                    updateDigit(
                                                        index,
                                                        event.target.value,
                                                    )
                                                }
                                                onKeyDown={(event) =>
                                                    moveBackOnDelete(
                                                        index,
                                                        event,
                                                    )
                                                }
                                                maxLength={1}
                                                className="size-11 rounded-xl border border-[#223656] bg-[#0a1425] text-center text-lg font-semibold text-white transition outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-400/25 sm:size-12"
                                            />
                                        ))}
                                    </div>
                                    <InputError
                                        message={errors.code}
                                        className="text-center"
                                    />
                                    <p className="text-center text-xs text-slate-400">
                                        O código é válido por 10 minutos. Você
                                        também pode colar os seis dígitos.
                                    </p>
                                </div>

                                <Button
                                    type="submit"
                                    disabled={
                                        processing ||
                                        digits.some((digit) => !digit)
                                    }
                                    className="h-12 w-full bg-gradient-to-r from-[#1677ff] to-[#0a58d6] font-semibold text-white hover:brightness-110"
                                >
                                    {processing && (
                                        <LoaderCircle
                                            className="size-4 animate-spin"
                                            aria-hidden="true"
                                        />
                                    )}
                                    Verificar código
                                </Button>
                            </div>
                        )}
                    </Form>

                    <Form {...resend.form()} className="mt-4">
                        {({ processing }) => (
                            <Button
                                type="submit"
                                variant="ghost"
                                disabled={processing || cooldown > 0}
                                className="w-full text-slate-300 hover:text-white"
                            >
                                {processing && (
                                    <LoaderCircle
                                        className="size-4 animate-spin"
                                        aria-hidden="true"
                                    />
                                )}
                                {cooldown > 0
                                    ? `Solicitar novo código em ${cooldown}s`
                                    : 'Solicitar novo código'}
                            </Button>
                        )}
                    </Form>

                    <div className="mt-5 flex flex-wrap items-center justify-center gap-x-2 text-center text-sm text-slate-300/75">
                        <ArrowLeft className="size-4" aria-hidden="true" />
                        <TextLink
                            href={login()}
                            className="text-blue-200 hover:text-white"
                        >
                            Voltar ao login
                        </TextLink>
                    </div>
                </div>
            </div>
        </>
    );
}

VerifyPasswordCode.layout = (page: ReactNode) => (
    <LoginLayout>{page}</LoginLayout>
);
