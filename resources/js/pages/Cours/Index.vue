<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    BookMarked,
    ChevronDown,
    ChevronRight,
    FolderOpen,
} from 'lucide-vue-next';
import { ref, computed } from 'vue';
import { useI18n } from 'vue-i18n';
import EtudiantReferences from '@/components/cours/EtudiantReferences.vue';
import EncadreProchaineEtape from '@/components/etudiant/tableau-bord/EncadreProchaineEtape.vue';
import ListeAFaire from '@/components/etudiant/tableau-bord/ListeAFaire.vue';
import ListeProchainesVisios from '@/components/shared/ListeProchainesVisios.vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useFilAriane } from '@/composables/useFilAriane';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import type { ProchaineVisio } from '@/types/enseignant';
import type { ElementAFaire, ProchaineEtape } from '@/types/etudiant';

type Projet = {
    id: number;
    titre: string | null;
    type_projet: { id: number; nom: string };
    groupe_id: number;
    classe_id: number;
    cours_id: number;
};

type MesReference = {
    id: number;
    titre: string;
    auteurs: { prenom: string; nom: string }[] | null;
    annee: number | null;
    type_source: string | null;
    url: string | null;
    doi: string | null;
    publication: string | null;
    ordre: number;
    est_depuis_zotero: boolean;
};

type ZoteroConfig = {
    configure: boolean;
    synchronise_le: string | null;
};

type Props = {
    projets: Projet[];
    prochaineEtape: ProchaineEtape | null;
    aFaire: ElementAFaire[];
    prochainesVisios: ProchaineVisio[];
    mesReferences: MesReference[];
    zoteroConfig: ZoteroConfig;
};

defineProps<Props>();

const ouvert = ref({ projets: true, references: true });

function projetUrl(projet: Projet): string {
    return `/cours/${projet.cours_id}/classes/${projet.classe_id}/groupes/${projet.groupe_id}/projets/${projet.type_projet.id}/edit`;
}

const { t, locale } = useI18n();
const page = usePage();

/**
 * Formate la date du jour pour la salutation, avec une majuscule initiale.
 */
const dateDuJour = computed(() => {
    const date = new Date().toLocaleDateString(locale.value, {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
    });

    return date.charAt(0).toUpperCase() + date.slice(1);
});

const filAriane = useFilAriane();
const breadcrumbs = computed<BreadcrumbItem[]>(() => [filAriane.accueil()]);
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="$t('cours.index.page_title')" />

        <div class="flex flex-col gap-4 p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    {{
                        t('cours.index.greeting', {
                            prenom: page.props.auth.user.prenom,
                        })
                    }}
                </h1>
                <p class="mt-1 text-muted-foreground">
                    {{ t('cours.index.subtitle', { date: dateDuJour }) }}
                </p>
            </div>

            <EncadreProchaineEtape :prochaine-etape="prochaineEtape" />

            <div class="grid gap-4 lg:grid-cols-[3fr_2fr]">
                <ListeAFaire :elements="aFaire" />
                <ListeProchainesVisios :visios="prochainesVisios" />
            </div>

            <!-- Section : Mes projets -->
            <Card>
                <CardHeader class="flex flex-row items-center justify-between">
                    <button
                        type="button"
                        class="flex cursor-pointer items-center gap-2 text-left select-none"
                        @click="ouvert.projets = !ouvert.projets"
                    >
                        <FolderOpen class="h-5 w-5" />
                        <CardTitle>Mes projets</CardTitle>
                        <ChevronDown
                            class="h-4 w-4 text-muted-foreground transition-transform"
                            :class="{ '-rotate-180': ouvert.projets }"
                        />
                    </button>
                </CardHeader>
                <CardContent v-show="ouvert.projets">
                    <div
                        v-if="projets.length === 0"
                        class="py-6 text-center text-sm text-muted-foreground"
                    >
                        Aucun projet disponible pour l'instant.
                    </div>
                    <div v-else class="flex flex-col divide-y">
                        <Link
                            v-for="projet in projets"
                            :key="projet.id"
                            :href="projetUrl(projet)"
                            class="-mx-6 flex items-center justify-between gap-4 px-6 py-3 transition-colors hover:bg-muted/50"
                        >
                            <div class="min-w-0 flex-1">
                                <span class="text-sm font-medium">{{
                                    projet.type_projet.nom
                                }}</span>
                                <p
                                    v-if="projet.titre"
                                    class="text-xs text-muted-foreground"
                                >
                                    {{ projet.titre }}
                                </p>
                                <p
                                    v-else
                                    class="text-xs text-muted-foreground/60 italic"
                                >
                                    Sans titre
                                </p>
                            </div>
                            <ChevronRight
                                class="h-4 w-4 shrink-0 text-muted-foreground"
                            />
                        </Link>
                    </div>
                </CardContent>
            </Card>

            <!-- Section : Mes références bibliographiques -->
            <Card>
                <CardHeader class="flex flex-row items-center justify-between">
                    <button
                        type="button"
                        class="flex cursor-pointer items-center gap-2 text-left select-none"
                        @click="ouvert.references = !ouvert.references"
                    >
                        <BookMarked class="h-5 w-5" />
                        <CardTitle>Mes références</CardTitle>
                        <ChevronDown
                            class="h-4 w-4 text-muted-foreground transition-transform"
                            :class="{ '-rotate-180': ouvert.references }"
                        />
                    </button>
                </CardHeader>
                <CardContent v-show="ouvert.references">
                    <EtudiantReferences
                        :references="mesReferences"
                        :zotero-config="zoteroConfig"
                    />
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
