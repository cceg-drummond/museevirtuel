<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import CarteCoursEtudiant from '@/components/etudiant/CarteCoursEtudiant.vue';
import { useFilAriane } from '@/composables/useFilAriane';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import type { CoursEtudiant } from '@/types/etudiant';

defineProps<{
    cours: CoursEtudiant[];
}>();

const { t } = useI18n();

const filAriane = useFilAriane();
const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    filAriane.accueil(),
    filAriane.courant(t('etudiant.cours.title')),
]);
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="t('etudiant.cours.title')" />

        <div class="flex flex-col gap-5 p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    {{ t('etudiant.cours.title') }}
                </h1>
                <p class="mt-1 text-muted-foreground">
                    {{ t('etudiant.cours.subtitle') }}
                </p>
            </div>

            <p
                v-if="cours.length === 0"
                class="rounded-xl border py-10 text-center text-sm text-muted-foreground"
            >
                {{ t('cours.index.no_courses') }}
            </p>
            <div v-else class="grid gap-4 lg:grid-cols-2">
                <CarteCoursEtudiant
                    v-for="unCours in cours"
                    :key="unCours.id"
                    :cours="unCours"
                />
            </div>
        </div>
    </AppLayout>
</template>
