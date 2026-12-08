<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { CheckCircle2, Circle } from 'lucide-vue-next';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { toggleEtudiant } from '@/routes/echeancier';
import type { EtapeEcheancierEtudiant } from '@/types/etudiant';

const props = defineProps<{
    coursId: number;
    etapes: EtapeEcheancierEtudiant[];
}>();

const { t } = useI18n();

const etapesParSemaine = computed(() => {
    const map = new Map<number, EtapeEcheancierEtudiant[]>();

    for (const etape of props.etapes) {
        if (!map.has(etape.semaine)) {
            map.set(etape.semaine, []);
        }

        map.get(etape.semaine)!.push(etape);
    }

    return map;
});

const semaines = computed(() =>
    [...etapesParSemaine.value.keys()].sort((a, b) => a - b),
);

/**
 * Coche ou décoche une étape pour l'étudiant connecté.
 */
function basculerEtape(etape: EtapeEcheancierEtudiant): void {
    router.patch(
        toggleEtudiant.url({ cours: props.coursId, etape: etape.id }),
        {},
        { preserveScroll: true },
    );
}
</script>

<template>
    <p
        v-if="etapes.length === 0"
        class="py-4 text-center text-sm text-muted-foreground"
    >
        {{ t('cours.classes.schedule_empty') }}
    </p>
    <div v-else class="flex flex-col gap-4">
        <div v-for="semaine in semaines" :key="semaine">
            <p
                class="mb-2 text-xs font-semibold tracking-wide text-muted-foreground uppercase"
            >
                {{ t('cours.classes.schedule_week', { n: semaine }) }}
            </p>
            <ul class="flex flex-col gap-1">
                <li
                    v-for="etape in etapesParSemaine.get(semaine)"
                    :key="etape.id"
                    class="flex items-start gap-2"
                >
                    <button
                        type="button"
                        role="checkbox"
                        :aria-checked="etape.etudiant_done"
                        :aria-label="etape.etape"
                        class="mt-0.5 shrink-0 text-muted-foreground transition-colors hover:text-primary"
                        :class="{ 'text-primary': etape.etudiant_done }"
                        @click="basculerEtape(etape)"
                    >
                        <CheckCircle2
                            v-if="etape.etudiant_done"
                            class="h-4 w-4"
                        />
                        <Circle v-else class="h-4 w-4" />
                    </button>
                    <span
                        class="text-sm"
                        :class="{
                            'text-muted-foreground line-through': etape.is_done,
                            'font-medium': etape.etudiant_done,
                        }"
                    >
                        {{ etape.etape }}
                    </span>
                </li>
            </ul>
        </div>
    </div>
</template>
