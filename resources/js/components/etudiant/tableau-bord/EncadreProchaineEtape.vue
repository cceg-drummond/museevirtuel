<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, CircleCheck, MessageSquare } from 'lucide-vue-next';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import { index as echangesGroupe } from '@/routes/groupes/echanges';
import { edit as editProjet } from '@/routes/projets';
import type { ProchaineEtape } from '@/types/etudiant';

const props = defineProps<{
    prochaineEtape: ProchaineEtape | null;
}>();

const { t, locale } = useI18n();

const enRetard = computed(() => props.prochaineEtape?.statut === 'en_retard');

const dateRemise = computed(() =>
    props.prochaineEtape?.date_remise
        ? new Date(props.prochaineEtape.date_remise).toLocaleDateString(
              locale.value,
              { weekday: 'long', day: 'numeric', month: 'long' },
          )
        : null,
);

const nomProjet = computed(
    () =>
        props.prochaineEtape?.titre ??
        props.prochaineEtape?.type_projet.nom ??
        '',
);

/**
 * Construit les paramètres de route du groupe de l'étudiant pour ce projet.
 */
function parametresGroupe(etape: ProchaineEtape) {
    return {
        cours: etape.cours.id,
        classe: etape.classe_id,
        groupe: etape.groupe_id,
    };
}
</script>

<template>
    <section
        v-if="prochaineEtape"
        :aria-label="t('cours.index.next_step.label')"
        class="grid gap-4 rounded-xl border border-amber-500/30 bg-amber-50 p-5
        md:grid-cols-[1fr_auto] md:items-center dark:bg-amber-950/20"
    >
        <div class="min-w-0">
            <p
                class="text-xs font-semibold tracking-wider text-amber-700
                uppercase dark:text-amber-400"
            >
                {{ t('cours.index.next_step.label') }} ·
                {{ prochaineEtape.cours.code }}
            </p>
            <h2 class="mt-1 text-xl font-bold text-balance">
                {{
                    prochaineEtape.etape?.etape ??
                    t('cours.index.next_step.submit', { projet: nomProjet })
                }}
            </h2>
            <p class="mt-1 text-sm text-muted-foreground">
                <template v-if="prochaineEtape.etape">
                    {{
                        t('cours.index.next_step.week', {
                            n: prochaineEtape.etape.semaine,
                        })
                    }}
                    ·
                </template>
                {{ t('cours.index.next_step.project', { projet: nomProjet }) }}
                <template v-if="dateRemise">
                    ·
                    <span
                        :class="
                            enRetard
                                ? 'font-semibold text-red-700 dark:text-red-400'
                                : ''
                        "
                    >
                        {{
                            t(
                                enRetard
                                    ? 'cours.index.next_step.late_since'
                                    : 'cours.index.next_step.due',
                                { date: dateRemise },
                            )
                        }}
                    </span>
                </template>
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <Button size="lg" as-child>
                <Link
                    :href="
                        editProjet.url({
                            ...parametresGroupe(prochaineEtape),
                            typeProjet: prochaineEtape.type_projet.id,
                        })
                    "
                >
                    {{ t('cours.index.next_step.continue') }}
                    <ArrowRight class="size-4" />
                </Link>
            </Button>
            <Button
                v-if="prochaineEtape.temoin"
                size="lg"
                variant="outline"
                as-child
            >
                <Link
                    :href="echangesGroupe.url(parametresGroupe(prochaineEtape))"
                >
                    <MessageSquare class="size-4" />
                    {{
                        t('cours.index.next_step.write_to', {
                            nom: `${prochaineEtape.temoin.prenom} ${prochaineEtape.temoin.nom}`,
                        })
                    }}
                </Link>
            </Button>
        </div>
    </section>

    <section
        v-else
        class="flex items-center gap-3 rounded-xl border bg-muted/40 p-5"
    >
        <CircleCheck
            class="size-6 shrink-0 text-green-600 dark:text-green-400"
        />
        <div>
            <h2 class="font-semibold">
                {{ t('cours.index.next_step.up_to_date') }}
            </h2>
            <p class="text-sm text-muted-foreground">
                {{ t('cours.index.next_step.up_to_date_detail') }}
            </p>
        </div>
    </section>
</template>
