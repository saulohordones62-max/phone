import type { ReactNode } from 'react';
import { Activity, ShieldCheck, Smartphone, Wrench, Zap } from 'lucide-react';

export default function LoginLayout({ children }: { children: ReactNode }) {
    return (
        <main className="relative grid min-h-svh overflow-hidden bg-[#070d19] text-white lg:grid-cols-[minmax(0,1.05fr)_minmax(400px,0.95fr)]">
            <section className="relative hidden min-h-svh flex-col justify-between overflow-hidden bg-brand p-10 lg:flex xl:p-14">
                <div className="pointer-events-none absolute -top-24 -left-24 size-96 anim-float rounded-full bg-blue-300/15 blur-3xl" />
                <div className="pointer-events-none absolute right-0 bottom-0 size-[28rem] anim-float rounded-full bg-cyan-300/10 blur-3xl [animation-delay:-4s]" />

                <div className="relative flex anim-rise items-center gap-3">
                    <span className="relative grid size-11 place-items-center rounded-2xl border border-white/15 bg-white/10 shadow-lg shadow-blue-950/20 backdrop-blur-sm">
                        <Smartphone className="size-5" aria-hidden="true" />
                        <Zap
                            className="absolute mt-4 ml-5 size-3 rounded-full bg-[#0a58d6] p-0.5"
                            aria-hidden="true"
                        />
                    </span>
                    <span className="font-display text-lg font-bold tracking-tight">
                        PhoneTech <span className="text-blue-100">Pro</span>
                        <span className="mt-0.5 block text-[10px] font-medium tracking-[0.2em] text-blue-100/65 uppercase">
                            Assistência técnica
                        </span>
                    </span>
                </div>

                <div className="relative max-w-xl py-14">
                    <p className="mb-4 anim-rise text-xs font-semibold tracking-[0.22em] text-blue-100/75 uppercase [animation-delay:100ms]">
                        Gestão com precisão
                    </p>
                    <h1 className="anim-rise font-display text-4xl leading-tight font-bold tracking-tight [animation-delay:180ms] xl:text-5xl">
                        Sua assistência técnica, em um só lugar.
                    </h1>
                    <p className="mt-5 max-w-lg anim-rise text-base leading-7 text-blue-50/75 [animation-delay:260ms]">
                        Acompanhe serviços, clientes, estoque e resultados com
                        clareza em cada etapa do trabalho.
                    </p>

                    <ul className="mt-9 grid gap-3 sm:grid-cols-3 lg:grid-cols-1 xl:grid-cols-3">
                        {[
                            { icon: Wrench, label: 'Ordens de serviço' },
                            { icon: Activity, label: 'Indicadores reais' },
                            { icon: ShieldCheck, label: 'Acesso por equipe' },
                        ].map(({ icon: Icon, label }, index) => (
                            <li
                                key={label}
                                className="flex anim-rise items-center gap-3 rounded-xl border border-white/10 bg-white/[0.07] px-3.5 py-3 text-sm text-white/90 backdrop-blur-sm"
                                style={{
                                    animationDelay: `${340 + index * 100}ms`,
                                }}
                            >
                                <span className="grid size-8 shrink-0 place-items-center rounded-lg bg-white/10 text-blue-100">
                                    <Icon
                                        className="size-4"
                                        aria-hidden="true"
                                    />
                                </span>
                                {label}
                            </li>
                        ))}
                    </ul>
                </div>

                <p className="relative text-xs text-blue-100/55">
                    Acesso protegido para sua equipe.
                </p>
            </section>

            <section className="relative flex min-h-svh items-center justify-center px-4 py-10 sm:px-8">
                <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(600px_420px_at_100%_0%,rgba(22,119,255,0.12),transparent_65%)] lg:hidden" />
                <div className="relative w-full max-w-md anim-rise">
                    {children}
                </div>
            </section>
        </main>
    );
}
