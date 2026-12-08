<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    FolderKanban,
    MessageSquare,
    School,
    UserCheck,
    Users,
} from 'lucide-vue-next';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { show as showClasse } from '@/routes/classes';
import { index as echangesGroupe } from '@/routes/groupes/echanges';
import { index as projetsGroupe } from '@/routes/projets';
import type { CoursEtudiant } from '@/types/etudiant';

const props = defineProps<{
    cours: CoursEtudiant;
}>();

const { t } = useI18n();

const pourcentage = computed(() =>
    props.cours.echeancier.total === 0
        ? 0
        : Math.round(
              (props.cours.echeancier.faites / props.cours.echeancier.total) *
                  100,
          ),
);

/**
 * Construit les paramètres de route du groupe de l'étudiant dans ce cours.
 */
function parametresGroupe(classeId: number, groupeId: number) {
    return { cours: props.cours.id, classe: classeId, groupe: groupeId };
}
</script>

<template>
    <Card class="gap-3 px-5 py-4">
        <div>
            <h2 class="font-semibold">{{ cours.nom_cours }}</h2>
            <p class="text-sm text-muted-foreground">
                {{ cours.code }}-{{ cours.groupe }} ·
                {{ cours.enseignant.prenom }} {{ cours.enseignant.nom }}
            </p>
        </div>

        <ul
            class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted-foreground"
        >
            <li v-if="cours.projets.length" class="flex items-center gap-1.5">
                <FolderKanban class="size-4" />
                {{ cours.projets.join(', ') }}
            </li>
            <li class="flex items-center gap-1.5">
                <Users class="size-4" />
                {{
                    cours.mon_groupe?.numero
                        ? t('classes.groupes.group_number', {
                              n: cours.mon_groupe.numero,
                          })
                        : t('etudiant.cours.no_group')
                }}
            </li>
            <li v-if="cours.temoin" class="flex items-center gap-1.5">
                <UserCheck class="size-4" />
                {{ cours.temoin.prenom }} {{ cours.temoin.nom }}
            </li>
        </ul>

        <div v-if="cours.echeancier.total > 0">
            <div class="mb-1.5 flex justify-between text-xs">
                <span class="text-muted-foreground">
                    {{ t('etudiant.cours.schedule') }}
                </span>
                <span class="font-semibold">
                    {{
                        t('etudiant.cours.steps_done', {
                            faites: cours.echeancier.faites,
                            total: cours.echeancier.total,
                        })
                    }}
                </span>
            </div>
            <div
                class="h-2 overflow-hidden rounded-full bg-muted"
                role="progressbar"
                :aria-valuenow="pourcentage"
                aria-valuemin="0"
                aria-valuemax="100"
                :aria-label="t('etudiant.cours.schedule')"
            >
                <div
                    class="h-full rounded-full bg-amber-500"
                    :style="{ width: `${pourcentage}%` }"
                />
            </div>
        </div>

        <div v-if="cours.classe_id" class="flex flex-wrap gap-2">
            <Button size="sm" variant="outline" as-child>
                <Link
                    :href="
                        showClasse.url({
                            cours: cours.id,
                            classe: cours.classe_id,
                        })
                    "
                >
                    <School class="size-4" />
                    {{ t('etudiant.cours.open') }}
                </Link>
            </Button>
            <Button
                v-if="cours.mon_groupe"
                size="sm"
                variant="outline"
                as-child
            >
                <Link
                    :href="
                        projetsGroupe.url(
                            parametresGroupe(
                                cours.classe_id,
                                cours.mon_groupe.id,
                            ),
                        )
                    "
                >
                    <FolderKanban class="size-4" />
                    {{ t('etudiant.cours.projects') }}
                </Link>
            </Button>
            <Button
                v-if="cours.mon_groupe && cours.temoin"
                size="sm"
                variant="outline"
                as-child
            >
                <Link
                    :href="
                        echangesGroupe.url(
                            parametresGroupe(
                                cours.classe_id,
                                cours.mon_groupe.id,
                            ),
                        )
                    "
                >
                    <MessageSquare class="size-4" />
                    {{ t('etudiant.cours.exchanges') }}
                </Link>
            </Button>
        </div>
    </Card>
</template>
