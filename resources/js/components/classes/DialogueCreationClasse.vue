<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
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
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { store as classesStore } from '@/routes/classes';
import { store as classesGestionStore } from '@/routes/enseignant/classes';
import type { OptionCours } from '@/types/enseignant';

// Avec coursId, le cours passe par l'URL (page du cours) ; sinon il est choisi parmi coursOptions
// et envoyé dans le formulaire (page de gestion), chaque cas ayant sa propre validation serveur.
const props = defineProps<{
    coursId?: number;
    coursOptions?: OptionCours[];
}>();

const ouvert = defineModel<boolean>('open', { required: true });

const { t } = useI18n();

const coursChoisi = ref('');
const erreurCours = ref('');

function getFormDefaults() {
    return {
        numero: '',
        nom: '',
        jour_semaine: '',
        plage_horaire: '',
        cours_id: null as number | null,
    };
}

const form = useForm(getFormDefaults());

/**
 * Remet le formulaire à vide à chaque ouverture du dialogue.
 */
function reinitialiser(): void {
    form.defaults(getFormDefaults());
    form.resetAndClearErrors();
    coursChoisi.value = '';
    erreurCours.value = '';
}

watch(ouvert, (estOuvert) => {
    if (estOuvert) {
        reinitialiser();
    }
});

/**
 * Retourne le cours visé : celui imposé par la page, sinon celui choisi dans la liste.
 */
function coursCible(): number | null {
    return props.coursId ?? (Number(coursChoisi.value) || null);
}

/**
 * Vérifie le cours et le numéro avant l'envoi.
 */
function valider(): boolean {
    const numero = String(form.numero).trim();
    let valide = true;

    if (coursCible() === null) {
        erreurCours.value = t('cours.show.error_class_course_required');
        valide = false;
    }

    if (!numero) {
        form.setError('numero', t('cours.show.error_class_number_required'));
        valide = false;
    } else if (!/^\d{5}$/.test(numero)) {
        form.setError('numero', t('cours.show.error_class_number_digits'));
        valide = false;
    }

    return valide;
}

/**
 * Retourne la route de création : celle du cours imposé, sinon celle de la page de gestion.
 */
function url(): string {
    return props.coursId !== undefined
        ? classesStore.url(props.coursId)
        : classesGestionStore.url();
}

/**
 * Crée la classe dans le cours visé puis ferme le dialogue.
 */
function soumettre(): void {
    form.clearErrors();
    erreurCours.value = '';

    if (valider()) {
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
                    t('cours.show.modal_create_class_title')
                }}</DialogTitle>
            </DialogHeader>
            <form class="space-y-4" @submit.prevent="soumettre">
                <div v-if="coursId === undefined" class="grid gap-2">
                    <Label for="classe-cours">{{
                        t('cours.show.modal_class_course_label')
                    }}</Label>
                    <Select
                        v-model="coursChoisi"
                        @update:model-value="erreurCours = ''"
                    >
                        <SelectTrigger id="classe-cours">
                            <SelectValue
                                :placeholder="
                                    t(
                                        'cours.show.modal_class_course_placeholder',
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
                    <Label for="classe-numero">{{
                        t('cours.show.modal_class_number_label')
                    }}</Label>
                    <Input
                        id="classe-numero"
                        v-model="form.numero"
                        type="text"
                        inputmode="numeric"
                        maxlength="5"
                        placeholder="Ex. 10001"
                        @input="form.clearErrors('numero')"
                    />
                    <p class="text-xs text-muted-foreground">
                        {{ t('cours.show.modal_class_number_hint') }}
                    </p>
                    <InputError :message="form.errors.numero" />
                </div>
                <div class="grid gap-2">
                    <Label for="classe-nom">Nom (optionnel)</Label>
                    <Input
                        id="classe-nom"
                        v-model="form.nom"
                        placeholder="Ex. Classe du matin"
                    />
                    <InputError :message="form.errors.nom" />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div class="grid gap-2">
                        <Label for="classe-jour">Jour (optionnel)</Label>
                        <Input
                            id="classe-jour"
                            v-model="form.jour_semaine"
                            placeholder="Ex. Lundi"
                        />
                        <InputError :message="form.errors.jour_semaine" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="classe-horaire"
                            >Plage horaire (optionnel)</Label
                        >
                        <Input
                            id="classe-horaire"
                            v-model="form.plage_horaire"
                            placeholder="Ex. 08:30 - 11:30"
                        />
                        <InputError :message="form.errors.plage_horaire" />
                    </div>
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
