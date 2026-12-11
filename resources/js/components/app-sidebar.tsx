import { Link, usePage } from '@inertiajs/react';
import {
    BookOpenText,
    ClipboardList,
    LayoutDashboard,
    Package,
    Settings2,
    ShieldCheck,
    Smartphone,
    UsersRound,
    WalletCards,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain, type NavGroup } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { TeamSwitcher } from '@/components/team-switcher';
import { useTranslations } from '@/hooks/use-translations';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { index as clientsIndex } from '@/routes/clients';
import { dashboard } from '@/routes';
import { index as devicesIndex } from '@/routes/devices';
import { index as docsIndex } from '@/routes/docs';
import { index as financeIndex } from '@/routes/finance';
import { index as ordersIndex } from '@/routes/orders';
import { index as productsIndex } from '@/routes/products';
import { edit as profileEdit } from '@/routes/profile';
import { index as teamsIndex, edit as teamEdit } from '@/routes/teams';
import { index as usersIndex } from '@/routes/users';

export function AppSidebar() {
    const { auth, currentTeam } = usePage().props;
    const t = useTranslations();
    const isAdministrator = ['admin', 'proprietario'].includes(auth.user.role);
    const canManageTeams = Boolean(auth.user.email_verified_at && currentTeam);
    const groups: NavGroup[] = [
        {
            id: 'overview',
            title: 'VISÃO GERAL',
            items: [
                {
                    title: t('Dashboard'),
                    href: dashboard(currentTeam?.slug),
                    icon: LayoutDashboard,
                },
            ],
        },
        {
            id: 'service',
            title: 'ATENDIMENTO',
            items: [
                { title: t('Clients'), href: clientsIndex(), icon: UsersRound },
                { title: t('Devices'), href: devicesIndex(), icon: Smartphone },
                {
                    title: t('Service orders'),
                    href: ordersIndex(),
                    icon: ClipboardList,
                },
            ],
        },
        {
            id: 'operations',
            title: 'OPERAÇÃO',
            items: [
                { title: t('Inventory'), href: productsIndex(), icon: Package },
                ...(isAdministrator
                    ? [
                          {
                              title: t('Finance'),
                              href: financeIndex(),
                              icon: WalletCards,
                          },
                      ]
                    : []),
            ],
        },
        {
            id: 'knowledge',
            title: 'CONHECIMENTO',
            items: [
                {
                    title: t('Technical library'),
                    href: docsIndex(),
                    icon: BookOpenText,
                },
            ],
        },
        {
            id: 'management',
            title: 'GESTÃO',
            items: [
                ...(isAdministrator
                    ? [
                          {
                              title: t('Users'),
                              href: usersIndex(),
                              icon: UsersRound,
                          },
                      ]
                    : []),
                ...(canManageTeams && currentTeam
                    ? [
                          {
                              title: 'Equipes',
                              href: teamsIndex(),
                              icon: UsersRound,
                          },
                          {
                              title: 'Permissões',
                              href: teamEdit(currentTeam.slug),
                              icon: ShieldCheck,
                          },
                      ]
                    : []),
            ],
        },
        {
            id: 'system',
            title: 'SISTEMA',
            items: [
                {
                    title: 'Configurações',
                    href: profileEdit(),
                    icon: Settings2,
                },
            ],
        },
    ];

    return (
        <Sidebar
            collapsible="icon"
            variant="inset"
            className="border-r border-sidebar-border/70 bg-gradient-to-b from-[#08111f] to-[#050a14]"
        >
            <SidebarHeader className="gap-2 border-b border-sidebar-border/60 p-3">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            asChild
                            className="rounded-xl transition-colors hover:bg-white/[0.045]"
                        >
                            <Link href={dashboard(currentTeam?.slug)} prefetch>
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
            <SidebarContent className="gap-0 overflow-x-hidden px-1 py-3">
                <NavMain groups={groups} />
            </SidebarContent>
            <SidebarFooter className="border-t border-sidebar-border/60 p-2">
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
