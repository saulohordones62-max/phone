import { Form, Head } from '@inertiajs/react';
import { ArrowRight, ShieldCheck, Smartphone } from 'lucide-react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

type Props = {
    status?: string;
    canResetPassword: boolean;
};

export default function Login({ status, canResetPassword }: Props) {
    return (
        <>
            <Head title="Entrar" />

            <div className="overflow-hidden rounded-3xl border border-white/10 bg-[#101923]/95 shadow-[0_32px_100px_-32px_rgba(0,0,0,0.85)] backdrop-blur-xl">
                <div className="border-b border-white/10 bg-gradient-to-br from-cyan-400/10 via-transparent to-transparent px-7 py-7 sm:px-9">
                    <div className="mb-6 inline-flex size-12 items-center justify-center rounded-2xl border border-cyan-300/20 bg-cyan-300/10 text-cyan-200 shadow-inner shadow-cyan-200/10">
                        <Smartphone className="size-6" aria-hidden="true" />
                    </div>
                    <p className="text-xs font-semibold tracking-[0.22em] text-cyan-200/80 uppercase">
                        Acesso seguro
                    </p>
                    <h1 className="mt-2 text-2xl font-semibold tracking-tight text-white">
                        Entre na sua conta
                    </h1>
                    <p className="mt-2 text-sm leading-6 text-slate-400">
                        Acesse as ordens de serviço, clientes e operações da sua
                        assistência.
                    </p>
                </div>

                <div className="px-7 py-7 sm:px-9 sm:py-8">
                    {status && (
                        <div className="mb-5 rounded-xl border border-emerald-400/20 bg-emerald-400/10 px-4 py-3 text-sm text-emerald-200">
                            {status}
                        </div>
                    )}

                    <Form
                        {...store.form()}
                        resetOnSuccess={['password']}
                        className="flex flex-col gap-5"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="email" className="text-slate-200">
                                        E-mail
                                    </Label>
                                    <Input
                                        id="email"
                                        type="email"
                                        name="email"
                                        required
                                        autoFocus
                                        autoComplete="username"
                                        placeholder="voce@phonetech.com.br"
                                        className="h-12 border-white/10 bg-[#0b1118] text-white placeholder:text-slate-600 focus-visible:border-cyan-300/60 focus-visible:ring-cyan-300/20"
                                    />
                                    <InputError message={errors.email} />
                                </div>

                                <div className="grid gap-2">
                                    <div className="flex items-center justify-between gap-3">
                                        <Label htmlFor="password" className="text-slate-200">
                                            Senha
                                        </Label>
                                        {canResetPassword && (
                                            <TextLink
                                                href={request()}
                                                className="text-xs text-cyan-200 hover:text-cyan-100"
                                            >
                                                Esqueceu a senha?
                                            </TextLink>
                                        )}
                                    </div>
                                    <PasswordInput
                                        id="password"
                                        name="password"
                                        required
                                        autoComplete="current-password"
                                        placeholder="Digite sua senha"
                                        className="h-12 border-white/10 bg-[#0b1118] text-white placeholder:text-slate-600 focus-visible:border-cyan-300/60 focus-visible:ring-cyan-300/20"
                                    />
                                    <InputError message={errors.password} />
                                </div>

                                <div className="flex items-center justify-between gap-4 pt-1">
                                    <div className="flex items-center gap-2.5">
                                        <Checkbox
                                            id="remember"
                                            name="remember"
                                            value="1"
                                            className="border-white/25 data-[state=checked]:border-cyan-300 data-[state=checked]:bg-cyan-300 data-[state=checked]:text-slate-950"
                                        />
                                        <Label
                                            htmlFor="remember"
                                            className="text-sm font-normal text-slate-400"
                                        >
                                            Manter acesso
                                        </Label>
                                    </div>
                                    <span className="inline-flex items-center gap-1.5 text-xs text-slate-500">
                                        <ShieldCheck className="size-3.5 text-emerald-300" aria-hidden="true" />
                                        Conexão protegida
                                    </span>
                                </div>

                                <Button
                                    type="submit"
                                    disabled={processing}
                                    className="mt-2 h-12 w-full rounded-xl bg-cyan-300 font-semibold text-slate-950 shadow-lg shadow-cyan-950/30 transition hover:bg-cyan-200 disabled:opacity-70"
                                    data-test="login-button"
                                >
                                    {processing ? (
                                        <>
                                            <Spinner />
                                            Validando acesso...
                                        </>
                                    ) : (
                                        <>
                                            Entrar no sistema
                                            <ArrowRight className="size-4" aria-hidden="true" />
                                        </>
                                    )}
                                </Button>
                            </>
                        )}
                    </Form>
                </div>
            </div>

            <p className="mt-6 text-center text-xs leading-5 text-slate-500">
                O acesso é gerenciado pelo administrador da sua assistência.
            </p>
        </>
    );
}

Login.layout = {
    title: 'PhoneTech Pro',
    description: 'Gestão profissional para assistência técnica',
};
