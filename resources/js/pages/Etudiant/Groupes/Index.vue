<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ClipboardList, UserCheck, Users } from 'lucide-vue-next';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import CarteCoursConsulter from '@/components/etudiant/CarteCoursConsulter.vue';
import { useFilAriane } from '@/composables/useFilAriane';
import AppLayout from '@/layouts/AppLayout.vue';
import { create as groupeCreate, show as groupeShow } from '@/routes/groupes';
import type { BreadcrumbItem } from '@/types';
import type { CoursGroupeEtudiant } from '@/types/etudiant';

defineProps<{
    cours: CoursGroupeEtudiant[];
}>();

const { t } = useI18n();

const filAriane = useFilAriane();
const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    filAriane.accueil(),
    filAriane.courant(t('etudiant.groupes.title')),
]);

/**
 * Retourne le lien de la carte : le groupe de l'étudiant, sinon la création d'un groupe dans sa classe.
 */
function lienCarte(c: CoursGroupeEtudiant): string {
    if (c.mon_groupe) {
        return groupeShow.url({
            cours: c.id,
            classe: c.mon_groupe.classe_id,
            groupe: c.mon_groupe.id,
        });
    }

    return groupeCreate.url({ cours: c.id, classe: c.classe_id ?? 0 });
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="t('etudiant.groupes.title')" />

        <div class="flex flex-col gap-5 p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    {{ t('etudiant.groupes.title') }}
                </h1>
                <p class="mt-1 text-muted-foreground">
                    {{ t('etudiant.groupes.subtitle') }}
                </p>
            </div>

            <p
                v-if="cours.length === 0"
                class="py-6 text-center text-sm text-muted-foreground"
            >
                {{ t('cours.index.no_courses') }}
            </p>

            <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <CarteCoursConsulter
                    v-for="c in cours"
                    :key="c.id"
                    :cours="c"
                    :icone="Users"
                    :detail="
                        c.mon_groupe?.numero
                            ? t('classes.groupes.group_number', {
                                  n: c.mon_groupe.numero,
                              })
                            : t('etudiant.groupes.no_group')
                    "
                    :href="lienCarte(c)"
                    :libelle-bouton="
                        c.mon_groupe
                            ? t('etudiant.groupes.open')
                            : t('etudiant.groupes.create')
                    "
                >
                    <ul
                        v-if="c.mon_groupe"
                        class="space-y-1.5 pt-1 text-sm text-muted-foreground"
                    >
                        <li class="flex items-start gap-2">
                            <Users class="mt-0.5 size-4 shrink-0" />
                            {{
                                c.mon_groupe.membres
                                    .map((m) => `${m.prenom} ${m.nom}`)
                                    .join(', ')
                            }}
                        </li>
                        <li class="flex items-center gap-2">
                            <UserCheck class="size-4 shrink-0" />
                            {{
                                c.mon_groupe.temoin
                                    ? t('etudiant.groupes.elder', {
                                          nom: `${c.mon_groupe.temoin.prenom} ${c.mon_groupe.temoin.nom}`,
                                      })
                                    : t('etudiant.groupes.no_elder')
                            }}
                        </li>
                    </ul>
                </CarteCoursConsulter>
            </div>
        </div>
    </AppLayout>
</template>
