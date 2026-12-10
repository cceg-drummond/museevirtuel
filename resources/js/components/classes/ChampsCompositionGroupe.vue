<script setup lang="ts">
import { Plus, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type {
    EtudiantChoix,
    TemoinChoix,
    ThematiqueChoix,
} from '@/types/groupe';

// Champs Membres, Thématiques et Témoin du formulaire de création d'un groupe.
const props = defineProps<{
    etudiants: EtudiantChoix[];
    thematiques: ThematiqueChoix[];
    /** Témoins approuvés — vide pour un étudiant, qui ne peut pas en assigner. */
    temoins: TemoinChoix[];
    erreurs: {
        membres?: string;
        thematiques?: string;
        personne_agee_id?: string;
    };
}>();

const membres = defineModel<number[]>('membres', { required: true });
const thematiquesChoisies = defineModel<number[]>('thematiquesChoisies', {
    required: true,
});
const temoin = defineModel<number | null>('temoin', { required: true });

const membreSelectionne = ref<number | null>(null);
const thematiqueSelectionnee = ref<number | null>(null);

const membresSelectionnes = computed(() =>
    props.etudiants.filter((etudiant) => membres.value.includes(etudiant.id)),
);

const thematiquesSelectionnees = computed(() =>
    props.thematiques.filter((thematique) =>
        thematiquesChoisies.value.includes(thematique.id),
    ),
);

/** Témoins qui partagent au moins une thématique avec celles choisies pour le groupe. */
const temoinsCompatibles = computed(() =>
    props.temoins.filter((candidat) =>
        candidat.thematique_ids.some((id) =>
            thematiquesChoisies.value.includes(id),
        ),
    ),
);

// Retirer une thématique peut rendre le témoin choisi incompatible : on le désélectionne.
watch(temoinsCompatibles, (compatibles) => {
    if (
        temoin.value !== null &&
        !compatibles.some((candidat) => candidat.id === temoin.value)
    ) {
        temoin.value = null;
    }
});

/**
 * Ajoute l'étudiant sélectionné aux membres du groupe.
 */
function ajouterMembre(): void {
    if (
        membreSelectionne.value !== null &&
        !membres.value.includes(membreSelectionne.value)
    ) {
        membres.value = [...membres.value, membreSelectionne.value];
    }

    membreSelectionne.value = null;
}

/**
 * Retire un étudiant des membres du groupe.
 */
function retirerMembre(id: number): void {
    membres.value = membres.value.filter((membreId) => membreId !== id);
}

/**
 * Ajoute la thématique sélectionnée, jusqu'à trois.
 */
function ajouterThematique(): void {
    if (
        thematiqueSelectionnee.value !== null &&
        thematiquesChoisies.value.length < 3 &&
        !thematiquesChoisies.value.includes(thematiqueSelectionnee.value)
    ) {
        thematiquesChoisies.value = [
            ...thematiquesChoisies.value,
            thematiqueSelectionnee.value,
        ];
    }

    thematiqueSelectionnee.value = null;
}

/**
 * Retire une thématique du groupe.
 */
function retirerThematique(id: number): void {
    thematiquesChoisies.value = thematiquesChoisies.value.filter(
        (thematiqueId) => thematiqueId !== id,
    );
}
</script>

<template>
    <div class="grid gap-3">
        <Label for="membre-selection">
            {{ $t('classes.groupes.modal_invite_members') }}
        </Label>
        <div class="flex items-center gap-2">
            <Select v-model="membreSelectionne">
                <SelectTrigger id="membre-selection" class="flex-1">
                    <SelectValue
                        :placeholder="
                            $t('classes.groupes.modal_invite_members')
                        "
                    />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem
                        v-for="etudiant in etudiants.filter(
                            (etudiant) => !membres.includes(etudiant.id),
                        )"
                        :key="etudiant.id"
                        :value="etudiant.id"
                    >
                        {{ etudiant.prenom }} {{ etudiant.nom }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <Button
                type="button"
                variant="outline"
                :disabled="membreSelectionne === null"
                @click="ajouterMembre"
            >
                <Plus class="mr-2 h-4 w-4" />
                {{ $t('common.add') }}
            </Button>
        </div>
        <div v-if="membresSelectionnes.length > 0" class="flex flex-wrap gap-2">
            <span
                v-for="etudiant in membresSelectionnes"
                :key="etudiant.id"
                class="flex items-center gap-1 rounded-full bg-muted px-3 py-1 text-sm"
            >
                {{ etudiant.prenom }} {{ etudiant.nom }}
                <button
                    type="button"
                    class="text-muted-foreground hover:text-foreground"
                    :aria-label="`Retirer ${etudiant.prenom} ${etudiant.nom}`"
                    @click="retirerMembre(etudiant.id)"
                >
                    <X class="size-3" />
                </button>
            </span>
        </div>
        <p
            v-else-if="etudiants.length === 0"
            class="text-sm text-muted-foreground"
        >
            {{ $t('classes.groupes.modal_no_other_students') }}
        </p>
        <p v-if="erreurs.membres" class="text-sm text-destructive">
            {{ erreurs.membres }}
        </p>
    </div>

    <div class="grid gap-3">
        <Label for="thematique-selection">
            {{ $t('classes.groupes.modal_thematic') }}
            <span class="text-xs font-normal text-muted-foreground">
                ({{ thematiquesChoisies.length }}/3)
            </span>
        </Label>
        <div class="flex items-center gap-2">
            <Select v-model="thematiqueSelectionnee">
                <SelectTrigger id="thematique-selection" class="flex-1">
                    <SelectValue
                        :placeholder="$t('classes.groupes.modal_thematic')"
                    />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem
                        v-for="thematique in thematiques.filter(
                            (thematique) =>
                                !thematiquesChoisies.includes(thematique.id),
                        )"
                        :key="thematique.id"
                        :value="thematique.id"
                    >
                        {{ thematique.nom }}
                        <span
                            v-if="thematique.periode_historique"
                            class="text-xs text-muted-foreground"
                        >
                            — {{ thematique.periode_historique }}
                        </span>
                    </SelectItem>
                </SelectContent>
            </Select>
            <Button
                type="button"
                variant="outline"
                :disabled="
                    thematiqueSelectionnee === null ||
                    thematiquesChoisies.length >= 3
                "
                @click="ajouterThematique"
            >
                <Plus class="mr-2 h-4 w-4" />
                {{ $t('common.add') }}
            </Button>
        </div>
        <div
            v-if="thematiquesSelectionnees.length > 0"
            class="flex flex-wrap gap-2"
        >
            <span
                v-for="thematique in thematiquesSelectionnees"
                :key="thematique.id"
                class="flex items-center gap-1 rounded-full bg-muted px-3 py-1 text-sm"
            >
                {{ thematique.nom }}
                <button
                    type="button"
                    class="text-muted-foreground hover:text-foreground"
                    :aria-label="`Retirer ${thematique.nom}`"
                    @click="retirerThematique(thematique.id)"
                >
                    <X class="size-3" />
                </button>
            </span>
        </div>
        <p v-if="erreurs.thematiques" class="text-sm text-destructive">
            {{ erreurs.thematiques }}
        </p>
    </div>

    <!-- Témoin : réservé à l'enseignant (liste vide pour un étudiant) -->
    <div v-if="temoins.length > 0" class="grid gap-3">
        <Label for="temoin-selection">
            {{ $t('classes.groupes.witness') }}
        </Label>
        <div class="flex items-center gap-2">
            <Select
                v-model="temoin"
                :disabled="thematiquesChoisies.length === 0"
            >
                <SelectTrigger id="temoin-selection" class="flex-1">
                    <SelectValue
                        :placeholder="$t('classes.groupes.witness_placeholder')"
                    />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem
                        v-for="candidat in temoinsCompatibles"
                        :key="candidat.id"
                        :value="candidat.id"
                    >
                        {{ candidat.prenom }} {{ candidat.nom }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <Button
                type="button"
                variant="outline"
                :disabled="temoin === null"
                @click="temoin = null"
            >
                <X class="mr-2 h-4 w-4" />
                {{ $t('classes.groupes.witness_clear') }}
            </Button>
        </div>
        <p
            v-if="thematiquesChoisies.length === 0"
            class="text-sm text-muted-foreground"
        >
            {{ $t('classes.groupes.witness_choose_theme_first') }}
        </p>
        <p
            v-else-if="temoinsCompatibles.length === 0"
            class="text-sm text-muted-foreground"
        >
            {{ $t('classes.groupes.witness_none_compatible') }}
        </p>
        <p v-if="erreurs.personne_agee_id" class="text-sm text-destructive">
            {{ erreurs.personne_agee_id }}
        </p>
    </div>
</template>
