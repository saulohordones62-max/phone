import { Smartphone, Zap } from 'lucide-react';

export default function AppLogo() {
    return (
        <>
            <div className="relative flex aspect-square size-8 items-center justify-center rounded-[10px] bg-sidebar-primary text-sidebar-primary-foreground shadow-md shadow-blue-500/30">
                <Smartphone className="size-5" aria-hidden="true" />
                <Zap className="absolute right-0.5 bottom-0.5 size-2.5 fill-current" aria-hidden="true" />
            </div>
            <div className="ml-1 grid flex-1 text-left text-sm group-data-[collapsible=icon]:hidden">
                <span className="truncate leading-tight font-semibold">PhoneTech Pro</span>
            </div>
        </>
    );
}
