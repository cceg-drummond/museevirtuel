<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { FolderOpen, Info } from 'lucide-vue-next';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import CarteProjetPublic from '@/components/etudiant/CarteProjetPublic.vue';
import ProjetCard from '@/components/projets/ProjetCard.vue';
import { useFilAriane } from '@/composables/useFilAriane';
import AppLayout from '@/layouts/AppLayout.vue';
import { index as projetsIndex } from '@/routes/etudiant/projets';
import type { BreadcrumbItem } from '@/types';
import type { ProjetPublic } from '@/types/etudiant';
import type { ProjetCardData } from '@/types/projets';

const props = defineProps<{
    cours: { id: number; nom_cours: string; code: string; groupe: string };
    groupe: { id: number; classe_id: number; numero: number } | null;
    projets: ProjetCardData[];
    projetsPublics: ProjetPublic[];
}>();

const { t } = useI18n();

const filAriane = useFilAriane();
const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    filAriane.accueil(),
    { title: t('etudiant.projets.title'), href: projetsIndex.url() },
    filAriane.courant(`${props.cours.code}-${props.cours.groupe}`),
]);
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="`${t('etudiant.projets.title')} · ${cours.code}`" />

        <div class="flex flex-col gap-5 p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    {{ cours.nom_cours }}
                </h1>
                <p class="mt-1 text-muted-foreground">
                    {{
                        groupe
                            ? t('classes.groupes.group_number', {
                                  n: groupe.numero,
                              })
                            : t('etudiant.projets.show_subtitle')
                    }}
                </p>
            </div>

            <template v-if="!groupe && projetsPublics.length > 0">
                <p
                    class="flex items-start gap-2 rounded-lg border bg-muted/40 px-4 py-3 text-sm"
                >
                    <Info
                        class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                    />
                    {{ t('etudiant.projets.public_notice') }}
                </p>
                <div
                    class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3"
                >
                    <CarteProjetPublic
                        v-for="projet in projetsPublics"
                        :key="projet.id"
                        :projet="projet"
                    />
                </div>
            </template>

            <div
                v-else-if="!groupe || projets.length === 0"
                class="flex flex-col items-center gap-3 rounded-lg border border-dashed p-10 text-center"
            >
                <FolderOpen class="h-10 w-10 text-muted-foreground" />
                <p class="text-sm text-muted-foreground">
                    {{
                        groupe
                            ? t('etudiant.projets.none')
                            : t('etudiant.projets.no_group')
                    }}
                </p>
            </div>

            <div
                v-else
                class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3"
            >
                <ProjetCard
                    v-for="card in projets"
                    :key="card.typeProjet.id"
                    :card="card"
                    :cours-id="cours.id"
                    :classe-id="groupe.classe_id"
                    :groupe-id="groupe.id"
                    :est-enseignant="false"
                />
            </div>
        </div>
    </AppLayout>
</template>
