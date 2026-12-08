<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { FolderKanban } from 'lucide-vue-next';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import CarteCoursConsulter from '@/components/etudiant/CarteCoursConsulter.vue';
import { useFilAriane } from '@/composables/useFilAriane';
import AppLayout from '@/layouts/AppLayout.vue';
import { show as projetsShow } from '@/routes/etudiant/projets';
import type { BreadcrumbItem } from '@/types';
import type { CoursProjetsEtudiant } from '@/types/etudiant';

defineProps<{
    cours: CoursProjetsEtudiant[];
}>();

const { t } = useI18n();

const filAriane = useFilAriane();
const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    filAriane.accueil(),
    filAriane.courant(t('etudiant.projets.title')),
]);
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="t('etudiant.projets.title')" />

        <div class="flex flex-col gap-5 p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    {{ t('etudiant.projets.title') }}
                </h1>
                <p class="mt-1 text-muted-foreground">
                    {{ t('etudiant.projets.subtitle') }}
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
                    :icone="FolderKanban"
                    :detail="
                        c.projets_count === 0
                            ? t('etudiant.projets.none')
                            : t('etudiant.projets.count', {
                                  n: c.projets_count,
                              })
                    "
                    :href="projetsShow.url(c.id)"
                    :libelle-bouton="t('etudiant.projets.open')"
                />
            </div>
        </div>
    </AppLayout>
</template>
