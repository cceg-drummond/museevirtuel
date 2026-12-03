<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import TableauVisios from '@/components/shared/TableauVisios.vue';
import { useFilAriane } from '@/composables/useFilAriane';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import type { VisioEnseignant } from '@/types/enseignant';

defineProps<{ visios: VisioEnseignant[] }>();

const { t } = useI18n();
const filAriane = useFilAriane();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    filAriane.accueil(),
    filAriane.visios(),
]);
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="t('enseignant.visios.title')" />

        <div class="flex flex-col gap-5 p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    {{ t('enseignant.visios.title') }}
                </h1>
                <p class="mt-1 text-muted-foreground">
                    {{ t('enseignant.visios.subtitle') }}
                </p>
            </div>

            <TableauVisios
                :visios="visios"
                :titre="t('enseignant.visios.title')"
                gestion
            />
        </div>
    </AppLayout>
</template>
