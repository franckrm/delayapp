import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { BookOpen, Landmark, LayoutGrid, ListChecks, NotebookPen, ShieldCheck } from 'lucide-react';
import AppLogo from './app-logo';

const studyItems: NavItem[] = [
    { title: 'Painel', url: '/dashboard', icon: LayoutGrid },
    { title: 'Resolver questões', url: '/questoes', icon: ListChecks },
    { title: 'Minhas questões', url: '/minhas-questoes', icon: NotebookPen },
];

const adminItems: NavItem[] = [
    { title: 'Banco de questões', url: '/admin/questoes', icon: ShieldCheck },
    { title: 'Disciplinas', url: '/admin/disciplinas', icon: BookOpen },
    { title: 'Bancas', url: '/admin/bancas', icon: Landmark },
];

export function AppSidebar() {
    const { auth } = usePage<SharedData>().props;

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href="/dashboard" prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent className="gap-4">
                <NavMain label="Estudar" items={studyItems} />
                {auth.user.role === 'admin' && <NavMain label="Administração" items={adminItems} />}
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
