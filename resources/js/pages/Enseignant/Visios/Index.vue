<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import DialogueCreationVisio from '@/components/classes/DialogueCreationVisio.vue';
import TableauVisios from '@/components/shared/TableauVisios.vue';
import { Button } from '@/components/ui/button';
import { useFilAriane } from '@/composables/useFilAriane';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import type {
    OptionCoursAvecGroupes,
    VisioEnseignant,
} from '@/types/enseignant';

defineProps<{ visios: VisioEnseignant[]; cours: OptionCoursAvecGroupes[] }>();

const { t } = useI18n();
const filAriane = useFilAriane();

const dialogueCreationOuvert = ref(false);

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
            >
                <template #actions>
                    <Button size="sm" @click="dialogueCreationOuvert = true">
                        <Plus class="mr-2 h-4 w-4" />
                        {{ t('enseignant.visios.new') }}
                    </Button>
                </template>
            </TableauVisios>
        </div>

        <DialogueCreationVisio
            v-model:open="dialogueCreationOuvert"
            :cours-options="cours"
        />
    </AppLayout>
</template>
