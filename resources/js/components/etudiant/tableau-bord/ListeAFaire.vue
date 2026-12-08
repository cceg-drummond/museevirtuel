<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import CarteListe from '@/components/enseignant/tableau-bord/CarteListe.vue';
import { toggleEtudiant } from '@/routes/echeancier';
import { edit as editProjet } from '@/routes/projets';
import type { ElementAFaire } from '@/types/etudiant';

defineProps<{
    elements: ElementAFaire[];
}>();

const { t, locale } = useI18n();

// Étape en cours d'enregistrement, pour éviter un double clic
const etapeEnCours = ref<number | null>(null);

type Presentation = {
    titre: string;
    detail: string;
    etiquette: string;
    couleur: string;
};

const COULEURS = {
    retard: 'bg-red-100 text-red-700 dark:bg-red-950/40 dark:text-red-400',
    vote: 'bg-blue-100 text-blue-700 dark:bg-blue-950/40 dark:text-blue-400',
    tache: 'bg-amber-100 text-amber-800 dark:bg-amber-950/40 dark:text-amber-400',
    etape: 'bg-muted text-muted-foreground',
};

/**
 * Formate une date ISO en jour et mois.
 */
function formaterDate(iso: string): string {
    return new Date(iso).toLocaleDateString(locale.value, {
        day: 'numeric',
        month: 'long',
    });
}

/**
 * Retourne les textes et la couleur d'étiquette d'un élément selon son type.
 */
function presenter(element: ElementAFaire): Presentation {
    switch (element.type) {
        case 'retard':
            return {
                titre: t('cours.index.todo.late_title', {
                    projet: element.projet,
                }),
                detail: element.date
                    ? t('cours.index.todo.late_detail', {
                          date: formaterDate(element.date),
                      })
                    : '',
                etiquette: t('cours.index.todo.late'),
                couleur: COULEURS.retard,
            };
        case 'vote':
            return {
                titre: t('cours.index.todo.vote_title', {
                    projet: element.projet,
                }),
                detail: t('cours.index.todo.vote_detail', {
                    pour: element.votes_pour,
                    membres: element.membres,
                }),
                etiquette: t('cours.index.todo.vote'),
                couleur: COULEURS.vote,
            };
        case 'tache':
            return {
                titre: element.titre,
                detail: t('cours.index.todo.task_detail', {
                    projet: element.projet,
                }),
                etiquette: t('cours.index.todo.task'),
                couleur: COULEURS.tache,
            };
        default:
            return {
                titre: element.titre,
                detail: t('cours.index.todo.step_detail', {
                    n: element.semaine,
                }),
                etiquette: t('cours.index.todo.step'),
                couleur: COULEURS.etape,
            };
    }
}

/**
 * Retourne l'URL d'édition du projet lié à un élément.
 */
function lienProjet(element: Exclude<ElementAFaire, { type: 'etape' }>) {
    return editProjet.url({
        cours: element.cours.id,
        classe: element.classe_id,
        groupe: element.groupe_id,
        typeProjet: element.type_projet_id,
    });
}

/**
 * Coche une étape d'échéancier ; la liste se recharge sans elle.
 */
function cocherEtape(element: Extract<ElementAFaire, { type: 'etape' }>): void {
    if (etapeEnCours.value === null) {
        etapeEnCours.value = element.etape_id;
        router.patch(
            toggleEtudiant.url({
                cours: element.cours.id,
                etape: element.etape_id,
            }),
            {},
            {
                preserveScroll: true,
                onFinish: () => {
                    etapeEnCours.value = null;
                },
            },
        );
    }
}
</script>

<template>
    <CarteListe
        :titre="t('cours.index.todo.title')"
        :sous-titre="t('cours.index.todo.subtitle')"
        :vide="elements.length === 0"
        :message-vide="t('cours.index.todo.empty')"
    >
        <li
            v-for="element in elements"
            :key="element.cle"
            class="flex items-start gap-3 py-2.5"
        >
            <button
                v-if="element.type === 'etape'"
                type="button"
                role="checkbox"
                aria-checked="false"
                :aria-label="
                    t('cours.index.todo.check_step', { etape: element.titre })
                "
                :disabled="etapeEnCours !== null"
                class="mt-0.5 size-5 shrink-0 cursor-pointer rounded-md border-2
                transition-colors hover:border-primary disabled:cursor-wait disabled:opacity-50"
                @click="cocherEtape(element)"
            />
            <div class="min-w-0 flex-1">
                <Link
                    v-if="element.type !== 'etape'"
                    :href="lienProjet(element)"
                    class="text-sm font-semibold hover:underline"
                >
                    {{ presenter(element).titre }}
                </Link>
                <p v-else class="text-sm font-semibold">
                    {{ presenter(element).titre }}
                </p>
                <p class="text-xs text-muted-foreground">
                    {{ element.cours.code }}
                    <template v-if="presenter(element).detail">
                        · {{ presenter(element).detail }}
                    </template>
                </p>
            </div>
            <span
                class="shrink-0 rounded-full px-2 py-0.5 text-xs font-semibold"
                :class="presenter(element).couleur"
            >
                {{ presenter(element).etiquette }}
            </span>
        </li>
    </CarteListe>
</template>
