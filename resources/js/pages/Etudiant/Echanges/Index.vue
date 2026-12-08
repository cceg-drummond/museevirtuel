<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import ListeConversations from '@/components/shared/ListeConversations.vue';
import { useFilAriane } from '@/composables/useFilAriane';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import type { ConversationEnseignant } from '@/types/enseignant';

defineProps<{ conversations: ConversationEnseignant[] }>();

const { t } = useI18n();

const filAriane = useFilAriane();
const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    filAriane.accueil(),
    filAriane.courant(t('etudiant.echanges.title')),
]);
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="t('etudiant.echanges.title')" />

        <div class="flex flex-col gap-5 p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    {{ t('etudiant.echanges.title') }}
                </h1>
                <p class="mt-1 text-muted-foreground">
                    {{ t('etudiant.echanges.subtitle') }}
                </p>
            </div>

            <ListeConversations
                :conversations="conversations"
                :titre="t('etudiant.echanges.title')"
            />
        </div>
    </AppLayout>
</template>
