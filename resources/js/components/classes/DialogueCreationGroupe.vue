<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import ChampsCompositionGroupe from '@/components/classes/ChampsCompositionGroupe.vue';
import InputError from '@/components/shared/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { store as groupesGestionStore } from '@/routes/enseignant/groupes';
import type { OptionCoursAvecEtudiants } from '@/types/enseignant';
import type { TemoinChoix, ThematiqueChoix } from '@/types/groupe';

// Création d'un groupe depuis la page de gestion : la classe est choisie dans le formulaire.
const props = defineProps<{
    coursOptions: OptionCoursAvecEtudiants[];
    thematiques: ThematiqueChoix[];
    temoins: TemoinChoix[];
}>();

const ouvert = defineModel<boolean>('open', { required: true });

const { t } = useI18n();

const coursChoisi = ref('');
const classeChoisie = ref('');
const erreurCours = ref('');
const erreurClasse = ref('');

function getFormDefaults() {
    return {
        classe_id: null as number | null,
        membres: [] as number[],
        thematiques: [] as number[],
        personne_agee_id: null as number | null,
    };
}

const form = useForm(getFormDefaults());

const classesDuCours = computed(
    () =>
        props.coursOptions.find(
            (cours) => cours.id === Number(coursChoisi.value),
        )?.classes ?? [],
);

const etudiantsDisponibles = computed(
    () =>
        classesDuCours.value.find(
            (classe) => classe.id === Number(classeChoisie.value),
        )?.etudiants ?? [],
);

/**
 * Retourne le premier message d'erreur d'un champ liste ou de l'un de ses éléments.
 */
function erreurListe(champ: 'membres' | 'thematiques'): string | undefined {
    const erreurs = form.errors as Record<string, string | undefined>;
    const cleElement = Object.keys(erreurs).find((cle) =>
        cle.startsWith(`${champ}.`),
    );

    return erreurs[champ] ?? (cleElement ? erreurs[cleElement] : undefined);
}

const erreursComposition = computed(() => ({
    membres: erreurListe('membres'),
    thematiques: erreurListe('thematiques'),
    personne_agee_id: form.errors.personne_agee_id,
}));

/**
 * Remet le formulaire à vide à chaque ouverture du dialogue.
 */
function reinitialiser(): void {
    form.defaults(getFormDefaults());
    form.resetAndClearErrors();
    coursChoisi.value = '';
    classeChoisie.value = '';
    erreurCours.value = '';
    erreurClasse.value = '';
}

watch(ouvert, (estOuvert) => {
    if (estOuvert) {
        reinitialiser();
    }
});

// Les classes dépendent du cours : on vide la classe quand le cours change.
watch(coursChoisi, () => {
    classeChoisie.value = '';
    erreurCours.value = '';
});

// Les membres proposés dépendent de la classe : on vide la sélection quand la classe change.
watch(classeChoisie, () => {
    form.membres = [];
    erreurClasse.value = '';
});

/**
 * Vérifie le cours, la classe, les membres et les thématiques avant l'envoi.
 */
function valider(): boolean {
    let valide = true;

    if (!coursChoisi.value) {
        erreurCours.value = t('enseignant.groupes.error_course_required');
        valide = false;
    } else if (!classeChoisie.value) {
        erreurClasse.value = t('enseignant.groupes.error_class_required');
        valide = false;
    }

    if (form.membres.length === 0) {
        form.setError(
            'membres',
            t('enseignant.groupes.error_members_required'),
        );
        valide = false;
    }

    if (form.thematiques.length === 0) {
        form.setError(
            'thematiques',
            t('enseignant.groupes.error_thematics_required'),
        );
        valide = false;
    }

    return valide;
}

/**
 * Crée le groupe dans la classe choisie puis ferme le dialogue.
 */
function soumettre(): void {
    form.clearErrors();
    erreurCours.value = '';
    erreurClasse.value = '';

    if (valider()) {
        form.classe_id = Number(classeChoisie.value);
        form.post(groupesGestionStore.url(), {
            preserveScroll: true,
            onSuccess: () => {
                ouvert.value = false;
            },
        });
    }
}
</script>

<template>
    <Dialog v-model:open="ouvert">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-xl">
            <DialogHeader>
                <DialogTitle>{{
                    t('enseignant.groupes.modal_title')
                }}</DialogTitle>
            </DialogHeader>
            <form class="space-y-4" @submit.prevent="soumettre">
                <div class="flex flex-col">
                    <div class="grid gap-2">
                        <Label for="groupe-cours">{{
                            t('enseignant.groupes.modal_course_label')
                        }}</Label>
                        <Select v-model="coursChoisi">
                            <SelectTrigger id="groupe-cours">
                                <SelectValue
                                    :placeholder="
                                        t(
                                            'enseignant.groupes.modal_course_placeholder',
                                        )
                                    "
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="cours in coursOptions"
                                    :key="cours.id"
                                    :value="String(cours.id)"
                                >
                                    {{ cours.code }}-{{ cours.groupe }} ·
                                    {{ cours.nom_cours }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="erreurCours" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="groupe-classe">{{
                            t('enseignant.groupes.modal_class_label')
                        }}</Label>
                        <Select
                            v-model="classeChoisie"
                            :disabled="classesDuCours.length === 0"
                        >
                            <SelectTrigger id="groupe-classe">
                                <SelectValue
                                    :placeholder="
                                        t(
                                            'enseignant.groupes.modal_class_placeholder',
                                        )
                                    "
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="classe in classesDuCours"
                                    :key="classe.id"
                                    :value="String(classe.id)"
                                >
                                    {{
                                        classe.nom ||
                                        t('breadcrumbs.section', {
                                            n: classe.numero,
                                        })
                                    }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError
                            :message="erreurClasse || form.errors.classe_id"
                        />
                    </div>
                </div>

                <template v-if="classeChoisie">
                    <ChampsCompositionGroupe
                        v-model:membres="form.membres"
                        v-model:thematiques-choisies="form.thematiques"
                        v-model:temoin="form.personne_agee_id"
                        :etudiants="etudiantsDisponibles"
                        :thematiques="thematiques"
                        :temoins="temoins"
                        :erreurs="erreursComposition"
                    />
                </template>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="ouvert = false"
                    >
                        {{ t('common.cancel') }}
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ t('classes.groupes.modal_create') }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
