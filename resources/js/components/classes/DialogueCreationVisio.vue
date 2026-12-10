<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/shared/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectLabel,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { store as visioStore } from '@/routes/cours/visio';
import { store as visioGestionStore } from '@/routes/enseignant/visios';
import type { OptionCoursAvecGroupes } from '@/types/enseignant';

// Avec coursId, le cours passe par l'URL (page du cours) ; sinon il est choisi parmi coursOptions
// et envoyé dans le formulaire (page de gestion), chaque cas ayant sa propre validation serveur.
const props = defineProps<{
    coursId?: number;
    coursOptions?: OptionCoursAvecGroupes[];
}>();

const ouvert = defineModel<boolean>('open', { required: true });

const { t } = useI18n();

// Un Select ne peut pas avoir de valeur vide : « tous » représente la visio ouverte à tous les groupes.
const TOUS_LES_GROUPES = 'tous';

const coursChoisi = ref('');
const groupeChoisi = ref(TOUS_LES_GROUPES);
const erreurCours = ref('');

function getFormDefaults() {
    return {
        titre: '',
        scheduled_at: '',
        groupe_id: null as number | null,
        cours_id: null as number | null,
    };
}

const form = useForm(getFormDefaults());

/**
 * Retourne le cours visé : celui imposé par la page, sinon celui choisi dans la liste.
 */
function coursCible(): number | null {
    return props.coursId ?? (Number(coursChoisi.value) || null);
}

const classesDuCours = computed(
    () =>
        props.coursOptions?.find((cours) => cours.id === coursCible())
            ?.classes ?? [],
);

/**
 * Remet le formulaire à vide à chaque ouverture du dialogue.
 */
function reinitialiser(): void {
    form.defaults(getFormDefaults());
    form.resetAndClearErrors();
    coursChoisi.value = '';
    groupeChoisi.value = TOUS_LES_GROUPES;
    erreurCours.value = '';
}

watch(ouvert, (estOuvert) => {
    if (estOuvert) {
        reinitialiser();
    }
});

// Les groupes dépendent du cours : on revient à « tous » quand le cours change.
watch(coursChoisi, () => {
    groupeChoisi.value = TOUS_LES_GROUPES;
    erreurCours.value = '';
});

/**
 * Vérifie le cours et le titre avant l'envoi.
 */
function valider(): boolean {
    let valide = true;

    if (coursCible() === null) {
        erreurCours.value = t('enseignant.visios.error_course_required');
        valide = false;
    }

    if (!form.titre.trim()) {
        form.setError('titre', t('enseignant.visios.error_title_required'));
        valide = false;
    }

    return valide;
}

/**
 * Retourne la route de création : celle du cours imposé, sinon celle de la page de gestion.
 */
function url(): string {
    return props.coursId !== undefined
        ? visioStore.url(props.coursId)
        : visioGestionStore.url();
}

/**
 * Crée la visioconférence dans le cours visé puis ferme le dialogue.
 */
function soumettre(): void {
    form.clearErrors();
    erreurCours.value = '';

    if (valider()) {
        form.groupe_id =
            groupeChoisi.value === TOUS_LES_GROUPES
                ? null
                : Number(groupeChoisi.value);
        form.cours_id = coursCible();
        form.post(url(), {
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
        <DialogContent>
            <DialogHeader>
                <DialogTitle>{{
                    t('enseignant.visios.modal_title')
                }}</DialogTitle>
            </DialogHeader>
            <form class="space-y-4" @submit.prevent="soumettre">
                <div v-if="coursId === undefined" class="grid gap-2">
                    <Label for="visio-cours">{{
                        t('enseignant.visios.modal_course_label')
                    }}</Label>
                    <Select v-model="coursChoisi">
                        <SelectTrigger id="visio-cours">
                            <SelectValue
                                :placeholder="
                                    t(
                                        'enseignant.visios.modal_course_placeholder',
                                    )
                                "
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="cours in coursOptions ?? []"
                                :key="cours.id"
                                :value="String(cours.id)"
                            >
                                {{ cours.code }}-{{ cours.groupe }} ·
                                {{ cours.nom_cours }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError
                        :message="erreurCours || form.errors.cours_id"
                    />
                </div>
                <div class="grid gap-2">
                    <Label for="visio-titre">Titre</Label>
                    <Input
                        id="visio-titre"
                        v-model="form.titre"
                        placeholder="Ex. Rencontre de lancement"
                        @input="form.clearErrors('titre')"
                    />
                    <InputError :message="form.errors.titre" />
                </div>
                <div class="grid gap-2">
                    <Label for="visio-scheduled"
                        >Date planifiée (optionnel)</Label
                    >
                    <Input
                        id="visio-scheduled"
                        v-model="form.scheduled_at"
                        type="datetime-local"
                    />
                    <InputError :message="form.errors.scheduled_at" />
                </div>
                <div class="grid gap-2">
                    <Label for="visio-groupe">Groupe ciblé (optionnel)</Label>
                    <Select v-model="groupeChoisi">
                        <SelectTrigger id="visio-groupe">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem :value="TOUS_LES_GROUPES">
                                {{ t('enseignant.visios.modal_all_groups') }}
                            </SelectItem>
                            <SelectGroup
                                v-for="classe in classesDuCours"
                                :key="classe.id"
                            >
                                <SelectLabel>
                                    {{
                                        classe.nom ||
                                        t('breadcrumbs.section', {
                                            n: classe.numero,
                                        })
                                    }}
                                </SelectLabel>
                                <SelectItem
                                    v-for="groupe in classe.groupes"
                                    :key="groupe.id"
                                    :value="String(groupe.id)"
                                >
                                    {{
                                        t('classes.groupes.group_number', {
                                            n: groupe.numero,
                                        })
                                    }}
                                </SelectItem>
                            </SelectGroup>
                        </SelectContent>
                    </Select>
                    <p class="text-xs text-muted-foreground">
                        {{ t('enseignant.visios.modal_group_hint') }}
                    </p>
                    <InputError :message="form.errors.groupe_id" />
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="ouvert = false"
                    >
                        Annuler
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        Créer
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
