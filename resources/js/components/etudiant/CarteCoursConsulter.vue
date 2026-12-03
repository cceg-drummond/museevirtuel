<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { Component } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

defineProps<{
    cours: { code: string; groupe: string; nom_cours: string };
    icone: Component;
    detail: string;
    href: string;
    libelleBouton: string;
}>();
</script>

<template>
    <Card class="flex flex-col">
        <CardHeader class="flex flex-row items-center gap-2">
            <component :is="icone" class="h-5 w-5 shrink-0" />
            <CardTitle class="font-mono text-sm">
                {{ cours.code }}-{{ cours.groupe }}
            </CardTitle>
        </CardHeader>
        <CardContent class="flex-1 space-y-1">
            <p class="truncate font-semibold" :title="cours.nom_cours">
                {{ cours.nom_cours }}
            </p>
            <p class="text-sm text-muted-foreground">{{ detail }}</p>
            <slot />
        </CardContent>
        <CardFooter>
            <Button class="w-full" variant="outline" as-child>
                <Link :href="href">{{ libelleBouton }}</Link>
            </Button>
        </CardFooter>
    </Card>
</template>
