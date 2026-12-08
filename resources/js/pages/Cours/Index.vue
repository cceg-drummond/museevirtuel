<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import EncadreProchaineEtape from '@/components/etudiant/tableau-bord/EncadreProchaineEtape.vue';
import ListeAFaire from '@/components/etudiant/tableau-bord/ListeAFaire.vue';
import ListeProchainesVisios from '@/components/shared/ListeProchainesVisios.vue';
import { useFilAriane } from '@/composables/useFilAriane';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import type { ProchaineVisio } from '@/types/enseignant';
import type { ElementAFaire, ProchaineEtape } from '@/types/etudiant';

type Props = {
    prochaineEtape: ProchaineEtape | null;
    aFaire: ElementAFaire[];
    prochainesVisios: ProchaineVisio[];
};

defineProps<Props>();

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
        </div>
    </AppLayout>
</template>
