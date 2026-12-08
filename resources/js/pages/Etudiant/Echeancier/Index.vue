<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { CalendarDays } from 'lucide-vue-next';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import CarteCoursConsulter from '@/components/etudiant/CarteCoursConsulter.vue';
import { useFilAriane } from '@/composables/useFilAriane';
import AppLayout from '@/layouts/AppLayout.vue';
import { show as echeancierShow } from '@/routes/etudiant/echeancier';
import type { BreadcrumbItem } from '@/types';
import type { CoursEcheancierEtudiant } from '@/types/etudiant';

defineProps<{
    cours: CoursEcheancierEtudiant[];
}>();

const { t } = useI18n();

const filAriane = useFilAriane();
const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    filAriane.accueil(),
    filAriane.courant(t('etudiant.echeancier.title')),
]);
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="t('etudiant.echeancier.title')" />

        <div class="flex flex-col gap-5 p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    {{ t('etudiant.echeancier.title') }}
                </h1>
                <p class="mt-1 text-muted-foreground">
                    {{ t('etudiant.echeancier.subtitle') }}
                </p>
            </div>

            <p
                v-if="cours.length === 0"
                class="py-6 text-center text-sm text-muted-foreground"
            >
                {{ t('cours.index.no_courses') }}
            </p>

            <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <CarteCoursConsulter
                    v-for="c in cours"
                    :key="c.id"
                    :cours="c"
                    :icone="CalendarDays"
                    :detail="
                        c.etapes_count === 0
                            ? t('etudiant.echeancier.no_step')
                            : t('etudiant.echeancier.steps', {
                                  n: c.etapes_faites_count,
                                  total: c.etapes_count,
                              })
                    "
                    :href="echeancierShow.url(c.id)"
                    :libelle-bouton="t('etudiant.echeancier.open')"
                />
            </div>
        </div>
    </AppLayout>
</template>
