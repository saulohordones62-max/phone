import { Form, Head } from '@inertiajs/react';
import { LoaderCircle, Smartphone, Zap } from 'lucide-react';
import type { ReactNode } from 'react';
import LoginLayout from '@/layouts/auth/login-layout';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { login } from '@/routes';
import { email as sendCode } from '@/routes/password';

type Props = {
    errors?: Record<string, string>;
};

export default function ForgotPassword({ errors = {} }: Props) {
    return (
        <>
            <Head title="Recuperar senha · PhoneTech Pro" />

            <div className="overflow-hidden rounded-[30px] border border-white/10 bg-[#0b1423]/90 shadow-[0_32px_100px_-32px_rgba(0,0,0,0.9)] backdrop-blur-2xl sm:rounded-[34px]">
                <div className="px-7 pt-8 text-center sm:px-9">
                    <span className="mx-auto mb-5 grid size-14 place-items-center rounded-2xl border border-blue-300/20 bg-blue-500/15 text-blue-100">
                        <span className="relative">
                            <Smartphone className="size-6" aria-hidden="true" />
                            <Zap
                                className="absolute -right-2 -bottom-1 size-3 rounded-full bg-[#0b1423] p-0.5 text-blue-200"
                                aria-hidden="true"
                            />
                        </span>
                    </span>
                    <p className="mb-2 text-xs font-semibold tracking-[0.18em] text-blue-200/80 uppercase">
                        PhoneTech Pro
                    </p>
                    <h1 className="font-display text-xl font-semibold tracking-tight text-white">
                        Recuperar acesso
                    </h1>
                    <p className="mt-2 text-sm leading-6 text-slate-300/75">
                        Informe o e-mail da sua conta para receber um código de
                        verificação.
                    </p>
                </div>

                <div className="px-7 pt-7 pb-8 sm:px-9">
                    <Form {...sendCode.form()}>
                        {({ processing }) => (
                            <div className="grid gap-5">
                                <div className="grid gap-2">
                                    <Label
                                        htmlFor="email"
                                        className="text-slate-200"
                                    >
                                        E-mail cadastrado
                                    </Label>
                                    <Input
                                        id="email"
                                        type="email"
                                        name="email"
                                        autoComplete="email"
                                        autoFocus
                                        required
                                        maxLength={255}
                                        placeholder="voce@exemplo.com"
                                        className="h-12 border-[#223656] bg-[#0a1425] text-white placeholder:text-slate-500 focus-visible:border-blue-400 focus-visible:ring-blue-400/25"
                                    />
                                    <InputError message={errors.email} />
                                </div>

                                <Button
                                    type="submit"
                                    className="h-12 w-full bg-gradient-to-r from-[#1677ff] to-[#0a58d6] font-semibold text-white hover:brightness-110"
                                    disabled={processing}
                                >
                                    {processing && (
                                        <LoaderCircle
                                            className="size-4 animate-spin"
                                            aria-hidden="true"
                                        />
                                    )}
                                    Enviar código
                                </Button>
                            </div>
                        )}
                    </Form>

                    <div className="mt-6 text-center text-sm text-slate-300/75">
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

ForgotPassword.layout = (page: ReactNode) => <LoginLayout>{page}</LoginLayout>;
