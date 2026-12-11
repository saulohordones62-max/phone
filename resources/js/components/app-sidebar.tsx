import { Link, usePage } from '@inertiajs/react';
import {
    BookOpenText,
    ClipboardList,
    Package,
    Smartphone,
    UsersRound,
    WalletCards,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { TeamSwitcher } from '@/components/team-switcher';
import { useTranslations } from '@/hooks/use-translations';
import {
    Sidebar,
    SidebarContent,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { index as clientsIndex } from '@/routes/clients';
import { index as devicesIndex } from '@/routes/devices';
import { index as docsIndex } from '@/routes/docs';
import { index as financeIndex } from '@/routes/finance';
import { index as ordersIndex } from '@/routes/orders';
import { index as productsIndex } from '@/routes/products';
import { index as usersIndex } from '@/routes/users';
import type { NavItem } from '@/types';

export function AppSidebar() {
    const { auth } = usePage().props;
    const t = useTranslations();
    const isAdministrator = ['admin', 'proprietario'].includes(auth.user.role);
    const mainNavItems: NavItem[] = [
        { title: t('Clients'), href: clientsIndex(), icon: UsersRound },
        { title: t('Devices'), href: devicesIndex(), icon: Smartphone },
        { title: t('Service orders'), href: ordersIndex(), icon: ClipboardList },
        { title: t('Inventory'), href: productsIndex(), icon: Package },
        ...(isAdministrator
            ? [{ title: t('Finance'), href: financeIndex(), icon: WalletCards }]
            : []),
        { title: t('Technical library'), href: docsIndex(), icon: BookOpenText },
        ...(isAdministrator
            ? [{ title: t('Users'), href: usersIndex(), icon: UsersRound }]
            : []),
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={ordersIndex()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <TeamSwitcher />
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>
            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>
            <div className="mt-auto p-2">
                <NavUser />
            </div>
        </Sidebar>
    );
}
