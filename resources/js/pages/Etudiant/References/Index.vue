<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import EtudiantReferences from '@/components/cours/EtudiantReferences.vue';
import { Card, CardContent } from '@/components/ui/card';
import { useFilAriane } from '@/composables/useFilAriane';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import type { ReferenceEtudiant, ZoteroConfig } from '@/types/etudiant';

defineProps<{
    references: ReferenceEtudiant[];
    zoteroConfig: ZoteroConfig;
}>();

const { t } = useI18n();

const filAriane = useFilAriane();
const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    filAriane.accueil(),
    filAriane.courant(t('etudiant.references.title')),
]);
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="t('etudiant.references.title')" />

        <div class="flex flex-col gap-5 p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    {{ t('etudiant.references.title') }}
                </h1>
                <p class="mt-1 text-muted-foreground">
                    {{ t('etudiant.references.subtitle') }}
                </p>
            </div>

            <Card>
                <CardContent>
                    <EtudiantReferences
                        :references="references"
                        :zotero-config="zoteroConfig"
                    />
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
