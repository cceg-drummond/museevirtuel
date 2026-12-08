<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import ListeEtapesEcheancier from '@/components/etudiant/ListeEtapesEcheancier.vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useFilAriane } from '@/composables/useFilAriane';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import type { EtapeEcheancierEtudiant } from '@/types/etudiant';

const props = defineProps<{
    cours: { id: number; nom_cours: string; code: string; groupe: string };
    etapes: EtapeEcheancierEtudiant[];
}>();

const { t } = useI18n();

const filAriane = useFilAriane();
const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    filAriane.accueil(),
    filAriane.echeancier(),
    filAriane.courant(`${props.cours.code}-${props.cours.groupe}`),
]);

const etapesFaites = computed(
    () => props.etapes.filter((etape) => etape.etudiant_done).length,
);
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="`${t('etudiant.echeancier.title')} · ${cours.code}`" />

        <div class="flex flex-col gap-5 p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    {{ cours.nom_cours }}
                </h1>
                <p class="mt-1 text-muted-foreground">
                    {{ t('etudiant.echeancier.show_subtitle') }}
                </p>
            </div>

            <Card class="gap-3">
                <CardHeader>
                    <CardTitle class="font-mono text-sm">
                        {{ cours.code }}-{{ cours.groupe }}
                    </CardTitle>
                    <p
                        v-if="etapes.length"
                        class="text-sm text-muted-foreground"
                    >
                        {{
                            t('etudiant.echeancier.steps', {
                                n: etapesFaites,
                                total: etapes.length,
                            })
                        }}
                    </p>
                </CardHeader>
                <CardContent>
                    <ListeEtapesEcheancier
                        :cours-id="cours.id"
                        :etapes="etapes"
                    />
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
