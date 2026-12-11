import { Smartphone, Zap } from 'lucide-react';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <div className="relative flex min-h-svh flex-col items-center justify-center overflow-hidden bg-[#070d19] px-4 py-10 text-white sm:px-6">
            <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(900px_500px_at_85%_-10%,rgba(22,119,255,0.16),transparent_60%)]" />
            <div className="pointer-events-none absolute top-1/3 -left-40 size-80 rounded-full bg-blue-900/10 blur-3xl" />
            <div className="pointer-events-none absolute right-0 bottom-0 size-96 rounded-full bg-violet-700/10 blur-3xl" />

            <div className="relative w-full max-w-md">
                <div className="mb-6 flex flex-col items-center gap-3 text-center">
                    <div className="flex items-center gap-3">
                        <div className="relative flex size-11 items-center justify-center rounded-xl bg-[#1677ff] text-white shadow-lg shadow-blue-950/40">
                            <Smartphone className="size-6" aria-hidden="true" />
                            <Zap
                                className="absolute -right-1 -bottom-1 size-4 rounded-full bg-[#070d19] p-0.5 text-blue-200"
                                aria-hidden="true"
                            />
                        </div>
                        <span className="text-left text-lg leading-tight font-bold tracking-tight text-white">
                            PhoneTech <span className="text-blue-300">Pro</span>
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
