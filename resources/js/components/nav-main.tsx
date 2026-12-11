import * as Collapsible from '@radix-ui/react-collapsible';
import { Link } from '@inertiajs/react';
import { ChevronDown } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import {
    SidebarGroup,
    SidebarGroupContent,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import type { NavItem } from '@/types';

export type NavGroup = {
    id: string;
    title: string;
    items: NavItem[];
};

const GROUP_STATE_KEY = 'phonetech-navigation-groups';

function readSavedGroups(): Record<string, boolean> {
    try {
        const saved = window.localStorage.getItem(GROUP_STATE_KEY);
        const parsed: unknown = saved ? JSON.parse(saved) : {};

        return parsed && typeof parsed === 'object'
            ? (parsed as Record<string, boolean>)
            : {};
    } catch {
        return {};
    }
}

function saveGroups(groups: Record<string, boolean>) {
    try {
        window.localStorage.setItem(GROUP_STATE_KEY, JSON.stringify(groups));
    } catch {
        // Sidebar navigation stays available if browser storage is disabled.
    }
}

export function NavMain({ groups }: { groups: NavGroup[] }) {
    const { currentUrl, isCurrentUrl } = useCurrentUrl();
    const { isMobile, setOpenMobile, state } = useSidebar();
    const activeGroup = useMemo(
        () => groups.find((group) => group.items.some((item) => isCurrentUrl(item.href)))?.id,
        [currentUrl, groups, isCurrentUrl],
    );
    const [openGroups, setOpenGroups] = useState<Record<string, boolean>>(() =>
        Object.fromEntries(groups.map((group) => [group.id, true])),
    );

    useEffect(() => {
        const savedGroups = readSavedGroups();
        const nextGroups = Object.fromEntries(
            groups.map((group) => [
                group.id,
                group.id === activeGroup
                    ? true
                    : (savedGroups[group.id] ?? true),
            ]),
        );

        setOpenGroups(nextGroups);
        saveGroups({ ...savedGroups, ...nextGroups });
    }, [activeGroup, currentUrl, groups]);

    const setGroupOpen = (groupId: string, open: boolean) => {
        setOpenGroups((current) => {
            const next = { ...current, [groupId]: open };
            saveGroups(next);

            return next;
        });
    };

    return (
        <>
            {groups.map((group) => {
                const isOpen = state === 'collapsed' || openGroups[group.id] !== false;

                return (
                    <SidebarGroup key={group.id} className="px-2 py-1">
                        <Collapsible.Root
                            open={isOpen}
                            onOpenChange={(open) => setGroupOpen(group.id, open)}
                        >
                            <SidebarGroupLabel
                                asChild
                                className="group/nav-heading h-8 w-full cursor-pointer justify-between rounded-md px-2 text-[10px] font-semibold tracking-[0.16em] text-sidebar-foreground/55 uppercase transition-colors hover:text-sidebar-foreground/80"
                            >
                                <Collapsible.Trigger
                                    aria-label={`${group.title}: ${isOpen ? 'recolher' : 'expandir'}`}
                                    className="outline-none focus-visible:ring-2 focus-visible:ring-sidebar-ring"
                                >
                                    <span>{group.title}</span>
                                    <ChevronDown
                                        className={`size-3.5 transition-transform duration-200 ${isOpen ? '' : '-rotate-90'}`}
                                        aria-hidden="true"
                                    />
                                </Collapsible.Trigger>
                            </SidebarGroupLabel>
                            <Collapsible.Content className="overflow-hidden data-[state=closed]:animate-accordion-up data-[state=open]:animate-accordion-down">
                                <SidebarGroupContent className="pt-1">
                                    <SidebarMenu className="gap-1">
                                        {group.items.map((item) => (
                                            <SidebarMenuItem key={item.title}>
                                                <SidebarMenuButton
                                                    asChild
                                                    isActive={isCurrentUrl(item.href)}
                                                    tooltip={{ children: item.title }}
                                                    className="h-9 rounded-lg px-2.5 text-[13px] transition-[background-color,color,box-shadow] duration-150 data-[active=true]:bg-gradient-to-r data-[active=true]:from-blue-500/20 data-[active=true]:to-blue-500/[0.06] data-[active=true]:text-blue-100 data-[active=true]:shadow-[inset_2px_0_0_#1677ff] hover:bg-sidebar-accent/80"
                                                >
                                                    <Link
                                                        href={item.href}
                                                        prefetch
                                                        aria-current={isCurrentUrl(item.href) ? 'page' : undefined}
                                                        onClick={() => {
                                                            if (isMobile) {
                                                                setOpenMobile(false);
                                                            }
                                                        }}
                                                    >
                                                        {item.icon && <item.icon strokeWidth={1.8} />}
                                                        <span>{item.title}</span>
                                                    </Link>
                                                </SidebarMenuButton>
                                            </SidebarMenuItem>
                                        ))}
                                    </SidebarMenu>
                                </SidebarGroupContent>
                            </Collapsible.Content>
                        </Collapsible.Root>
                    </SidebarGroup>
                );
            })}
        </>
    );
}
