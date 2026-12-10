import { Smartphone, Wrench } from 'lucide-react';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <div className="relative flex min-h-svh flex-col items-center justify-center overflow-hidden bg-[#080d13] px-4 py-10 text-white sm:px-6">
            <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_50%_0%,rgba(34,211,238,0.13),transparent_55%)]" />
            <div className="pointer-events-none absolute top-1/3 -left-40 size-80 rounded-full bg-cyan-500/5 blur-3xl" />
            <div className="pointer-events-none absolute right-0 bottom-0 size-96 rounded-full bg-blue-500/5 blur-3xl" />

            <div className="relative w-full max-w-md">
                <div className="mb-8 flex flex-col items-center gap-3 text-center">
                    <div className="flex items-center gap-3">
                        <div className="relative flex size-11 items-center justify-center rounded-xl bg-cyan-300 text-slate-950 shadow-lg shadow-cyan-950/40">
                            <Smartphone className="size-6" aria-hidden="true" />
                            <Wrench className="absolute -right-1 -bottom-1 size-4 rounded-full bg-[#101923] p-0.5 text-cyan-200" aria-hidden="true" />
                        </div>
                        <span className="text-left text-lg leading-tight font-bold tracking-tight text-white">
                            PhoneTech <span className="text-cyan-300">Pro</span>
                            <span className="mt-1 block text-[10px] font-medium tracking-[0.2em] text-slate-500 uppercase">
                                Assistência técnica
                            </span>
                        </span>
                    </div>
                    <h2 className="sr-only">{title}</h2>
                    <p className="text-sm text-slate-400">{description}</p>
                </div>
                {children}
            </div>
        </div>
    );
}
