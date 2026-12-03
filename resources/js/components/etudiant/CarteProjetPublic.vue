<script setup lang="ts">
import { FileText, Landmark, Users } from 'lucide-vue-next';
import { useI18n } from 'vue-i18n';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { ProjetPublic } from '@/types/etudiant';

defineProps<{
    projet: ProjetPublic;
}>();

const { t } = useI18n();
</script>

<template>
    <Card class="flex flex-col">
        <CardHeader class="flex flex-row items-center gap-2">
            <Landmark
                v-if="projet.type === 'musee'"
                class="h-5 w-5 shrink-0 text-muted-foreground"
            />
            <FileText v-else class="h-5 w-5 shrink-0 text-muted-foreground" />
            <CardTitle class="text-base">{{ projet.nom }}</CardTitle>
        </CardHeader>
        <CardContent class="flex flex-1 flex-col gap-3">
            <p
                v-if="projet.description"
                class="line-clamp-3 text-sm text-muted-foreground"
            >
                {{ projet.description }}
            </p>
            <p
                class="mt-auto flex items-center gap-2 rounded-md bg-muted px-3 py-2 text-xs text-muted-foreground"
            >
                <Users class="size-4 shrink-0" />
                {{ t('etudiant.projets.join_to_start') }}
            </p>
        </CardContent>
    </Card>
</template>
