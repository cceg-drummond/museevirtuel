<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BookMarked,
    CalendarDays,
    CircleHelp,
    Copy,
    FileQuestion,
    FolderKanban,
    ImageIcon,
    Home,
    Landmark,
    LayoutDashboard,
    Layers,
    LayoutGrid,
    Library,
    MessagesSquare,
    School,
    UserCheck,
    Users,
    Video,
    Settings,
} from 'lucide-vue-next';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppLogo from '@/components/app/AppLogo.vue';
import NavMain from '@/components/app/NavMain.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { index as coursEtudiantIndex } from '@/routes/cours';
import { index as enseignantIndex } from '@/routes/enseignant';
import { index as classesIndex } from '@/routes/enseignant/classes';
import { index as coursIndex } from '@/routes/enseignant/cours';
import { index as echangesIndex } from '@/routes/enseignant/echanges';
import { index as echeancierIndex } from '@/routes/enseignant/echeancier';
import { index as gabaritsIndex } from '@/routes/enseignant/gabarits';
import { index as groupesIndex } from '@/routes/enseignant/groupes';
import { index as mediasIndex } from '@/routes/enseignant/medias';
import { index as projetsIndex } from '@/routes/enseignant/projets';
import { index as questionsIndex } from '@/routes/enseignant/questions';
import { index as temoinsIndex } from '@/routes/enseignant/temoins';
import { index as thematiquesIndex } from '@/routes/enseignant/thematiques';
import { index as visiosIndex } from '@/routes/enseignant/visios';
import { index as coursEtudiantMesCours } from '@/routes/etudiant/cours';
import { index as echangesEtudiantIndex } from '@/routes/etudiant/echanges';
import { index as echeancierEtudiantIndex } from '@/routes/etudiant/echeancier';
import { index as groupesEtudiantIndex } from '@/routes/etudiant/groupes';
import { index as projetsEtudiantIndex } from '@/routes/etudiant/projets';
import { index as referencesEtudiantIndex } from '@/routes/etudiant/references';
import { index as visiosEtudiantIndex } from '@/routes/etudiant/visios';
import { index as guide } from '@/routes/guide';
import { accueil as museeAccueil } from '@/routes/musee/public';
import { edit as editProfile } from '@/routes/profile';
import type { NavItem } from '@/types';

const { t } = useI18n();
const page = usePage();
const user = computed(() => page.props.auth.user);
type GroupeNav = { label?: string; items: NavItem[] };

/**
 * Construit les groupes de la barre latérale enseignant (maquette A, issue #35).
 */
function buildGroupesEnseignant(estAdmin: boolean): GroupeNav[] {
    const general: NavItem[] = [
        {
            title: t('sidebar.dashboard'),
            href: enseignantIndex.url(),
            icon: LayoutDashboard,
        },
        {
            title: t('sidebar.schedule'),
            href: echeancierIndex.url(),
            icon: CalendarDays,
        },
    ];

    if (estAdmin) {
        general.unshift({
            title: t('sidebar.administration'),
            href: '/administration',
            icon: LayoutGrid,
        });
    }

    return [
        { label: t('sidebar.group_general'), items: general },
        {
            label: t('sidebar.group_teaching'),
            items: [
                {
                    title: t('sidebar.courses'),
                    href: coursIndex.url(),
                    icon: Library,
                },
                {
                    title: t('sidebar.classes'),
                    href: classesIndex.url(),
                    icon: School,
                },
                {
                    title: t('sidebar.groups'),
                    href: groupesIndex.url(),
                    icon: Users,
                },
                {
                    title: t('sidebar.projects_all'),
                    href: projetsIndex.url(),
                    icon: FolderKanban,
                },
                {
                    title: t('sidebar.thematics'),
                    href: thematiquesIndex.url(),
                    icon: Layers,
                },
            ],
        },
        {
            label: t('sidebar.group_community'),
            items: [
                {
                    title: t('sidebar.elders'),
                    href: temoinsIndex.url(),
                    icon: UserCheck,
                },
                {
                    title: t('sidebar.visios'),
                    href: visiosIndex.url(),
                    icon: Video,
                },
                {
                    title: t('sidebar.exchanges'),
                    href: echangesIndex.url(),
                    icon: MessagesSquare,
                },
            ],
        },
        {
            label: t('sidebar.group_resources'),
            items: [
                {
                    title: t('sidebar.questions'),
                    href: questionsIndex.url(),
                    icon: FileQuestion,
                },
                {
                    title: t('sidebar.templates'),
                    href: gabaritsIndex.url(),
                    icon: Copy,
                },
                {
                    title: t('sidebar.media'),
                    href: mediasIndex.url(),
                    icon: ImageIcon,
                },
            ],
        },
        {
            label: t('sidebar.group_diffusion'),
            items: [
                {
                    title: t('sidebar.museum'),
                    href: museeAccueil.url(),
                    icon: Landmark,
                },
            ],
        },
        {
            label: t('nav.settings'),
            items: [
                {
                    title: t('nav.settings'),
                    href: editProfile.url(),
                    icon: Settings,
                },
                {
                    title: t('sidebar.help'),
                    href: guide.url(),
                    icon: CircleHelp,
                },
            ],
        },
    ];
}

/**
 * Construit les groupes de la barre latérale étudiant (maquette A, issue #36).
 */
function buildGroupesEtudiant(): GroupeNav[] {
    return [
        {
            label: t('sidebar.group_general'),
            items: [
                {
                    title: t('sidebar.home'),
                    href: coursEtudiantIndex.url(),
                    icon: Home,
                },
                {
                    title: t('sidebar.my_schedule'),
                    href: echeancierEtudiantIndex.url(),
                    icon: CalendarDays,
                },
            ],
        },
        {
            label: t('sidebar.group_my_studies'),
            items: [
                {
                    title: t('sidebar.my_courses'),
                    href: coursEtudiantMesCours.url(),
                    icon: Library,
                },
                {
                    title: t('sidebar.my_projects'),
                    href: projetsEtudiantIndex.url(),
                    icon: FolderKanban,
                },
                {
                    title: t('sidebar.my_references'),
                    href: referencesEtudiantIndex.url(),
                    icon: BookMarked,
                },
            ],
        },
        {
            label: t('sidebar.group_my_team'),
            items: [
                {
                    title: t('sidebar.my_groups'),
                    href: groupesEtudiantIndex.url(),
                    icon: Users,
                },
                {
                    title: t('sidebar.exchanges'),
                    href: echangesEtudiantIndex.url(),
                    icon: MessagesSquare,
                },
                {
                    title: t('sidebar.visios'),
                    href: visiosEtudiantIndex.url(),
                    icon: Video,
                },
            ],
        },
        {
            label: t('sidebar.group_diffusion'),
            items: [
                {
                    title: t('sidebar.museum'),
                    href: museeAccueil.url(),
                    icon: Landmark,
                },
            ],
        },
    ];
}

const groupesNav = computed((): GroupeNav[] => {
    const role = user.value?.role;

    if (role === 'admin' || role === 'enseignant') {
        return buildGroupesEnseignant(role === 'admin');
    }

    if (role === 'etudiant') {
        return buildGroupesEtudiant();
    }

    return [];
});
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link href="/">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain
                v-for="(groupe, index) in groupesNav"
                :key="groupe.label ?? index"
                :items="groupe.items"
                :label="groupe.label"
            />
        </SidebarContent>
    </Sidebar>
    <slot />
</template>
