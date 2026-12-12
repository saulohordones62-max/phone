import { Form, Head } from '@inertiajs/react';
import { Check, LoaderCircle, LockKeyhole } from 'lucide-react';
import { useState, type ReactNode } from 'react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import LoginLayout from '@/layouts/auth/login-layout';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { login } from '@/routes';
import { update } from '@/routes/password';
import TextLink from '@/components/text-link';

type Props = {
    passwordRules: string;
    errors?: Record<string, string>;
};

export default function ResetPassword({ passwordRules, errors = {} }: Props) {
    const [password, setPassword] = useState('');
    const requirements = [
        { label: 'Pelo menos 12 caracteres', met: password.length >= 12 },
        {
            label: 'Uma letra maiúscula e uma minúscula',
            met: /[A-Z]/.test(password) && /[a-z]/.test(password),
        },
        { label: 'Pelo menos um número', met: /\d/.test(password) },
        { label: 'Pelo menos um símbolo', met: /[^A-Za-z0-9]/.test(password) },
    ];

    return (
        <>
            <Head title="Nova senha · PhoneTech Pro" />

            <div className="overflow-hidden rounded-[30px] border border-white/10 bg-[#0b1423]/90 shadow-[0_32px_100px_-32px_rgba(0,0,0,0.9)] backdrop-blur-2xl sm:rounded-[34px]">
                <div className="px-7 pt-8 text-center sm:px-9">
                    <span className="mx-auto mb-5 grid size-14 place-items-center rounded-2xl border border-blue-300/20 bg-blue-500/15 text-blue-100">
                        <LockKeyhole className="size-6" aria-hidden="true" />
                    </span>
                    <h1 className="font-display text-xl font-semibold tracking-tight text-white">
                        Defina uma nova senha
                    </h1>
                    <p className="mt-2 text-sm leading-6 text-slate-300/75">
                        Escolha uma senha forte para proteger sua conta.
                    </p>
                </div>

                <div className="px-7 pt-7 pb-8 sm:px-9">
                    <Form
                        {...update.form()}
                        resetOnSuccess={['password', 'password_confirmation']}
                    >
                        {({ processing }) => (
                            <div className="grid gap-5">
                                <div className="grid gap-2">
                                    <Label
                                        htmlFor="password"
                                        className="text-slate-200"
                                    >
                                        Nova senha
                                    </Label>
                                    <PasswordInput
                                        id="password"
                                        name="password"
                                        autoComplete="new-password"
                                        autoFocus
                                        required
                                        value={password}
                                        onChange={(event) =>
                                            setPassword(event.target.value)
                                        }
                                        passwordrules={passwordRules}
                                        className="h-12 border-[#223656] bg-[#0a1425] text-white placeholder:text-slate-500 focus-visible:border-blue-400 focus-visible:ring-blue-400/25"
                                        placeholder="Crie uma senha forte"
                                    />
                                    <InputError message={errors.password} />
                                </div>

                                <div className="grid gap-2">
                                    <Label
                                        htmlFor="password_confirmation"
                                        className="text-slate-200"
                                    >
                                        Confirmar nova senha
                                    </Label>
                                    <PasswordInput
                                        id="password_confirmation"
                                        name="password_confirmation"
                                        autoComplete="new-password"
                                        required
                                        passwordrules={passwordRules}
                                        className="h-12 border-[#223656] bg-[#0a1425] text-white placeholder:text-slate-500 focus-visible:border-blue-400 focus-visible:ring-blue-400/25"
                                        placeholder="Digite a senha novamente"
                                    />
                                    <InputError
                                        message={errors.password_confirmation}
                                    />
                                </div>

                                <ul
                                    aria-label="Requisitos da senha"
                                    className="grid gap-2 rounded-xl border border-white/10 bg-black/15 p-3"
                                >
                                    {requirements.map(({ label, met }) => (
                                        <li
                                            key={label}
                                            className={`flex items-center gap-2 text-xs ${met ? 'text-emerald-200' : 'text-slate-400'}`}
                                        >
                                            <Check
                                                className={`size-3.5 ${met ? 'opacity-100' : 'opacity-35'}`}
                                                aria-hidden="true"
                                            />
                                            {label}
                                        </li>
                                    ))}
                                </ul>

                                <Button
                                    type="submit"
                                    disabled={processing}
                                    className="h-12 w-full bg-gradient-to-r from-[#1677ff] to-[#0a58d6] font-semibold text-white hover:brightness-110"
                                >
                                    {processing && (
                                        <LoaderCircle
                                            className="size-4 animate-spin"
                                            aria-hidden="true"
                                        />
                                    )}
                                    Redefinir senha
                                </Button>
                            </div>
                        )}
                    </Form>

                    <div className="mt-5 text-center text-sm text-slate-300/75">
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

ResetPassword.layout = (page: ReactNode) => <LoginLayout>{page}</LoginLayout>;
