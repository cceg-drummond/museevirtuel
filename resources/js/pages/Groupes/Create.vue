<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import { computed } from 'vue';
import ChampsCompositionGroupe from '@/components/classes/ChampsCompositionGroupe.vue';
import Heading from '@/components/shared/Heading.vue';
import { Button } from '@/components/ui/button';
import { useFilAriane } from '@/composables/useFilAriane';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import type {
    EtudiantChoix,
    TemoinChoix,
    ThematiqueChoix,
} from '@/types/groupe';

type Cours = {
    id: number;
    nom_cours: string;
    code: string;
    groupe: string;
};

type Classe = {
    id: number;
    code: string;
    cours_id: number;
};

type Props = {
    cours: Cours;
    classe: Classe;
    autresEtudiants: EtudiantChoix[];
    thematiques: ThematiqueChoix[];
    /** Témoins approuvés — vide pour un étudiant, qui ne peut pas en assigner. */
    temoins: TemoinChoix[];
};

const props = defineProps<Props>();

const form = useForm({
    membres: [] as number[],
    thematiques: [] as number[],
    personne_agee_id: null as number | null,
});

function submit(): void {
    form.post(`/cours/${props.cours.id}/classes/${props.classe.id}/groupes`);
}

const filAriane = useFilAriane();
const breadcrumbs = computed<BreadcrumbItem[]>(() =>
    filAriane.cheminDepuisUrl(),
);
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head
            :title="`${$t('classes.groupes.heading')} — ${cours.nom_cours}`"
        />

        <div class="flex flex-col gap-6 p-6">
            <div>
                <Button variant="ghost" size="sm" as-child>
                    <Link :href="`/cours/${cours.id}/classes/${classe.id}`">
                        <ArrowLeft class="mr-2 h-4 w-4" />
                        {{ $t('classes.groupes.back') }}
                    </Link>
                </Button>
            </div>

            <Heading
                :title="`${$t('classes.groupes.create_group')} — ${cours.nom_cours}`"
                :description="`${cours.code} — Groupe ${cours.groupe} · Section ${classe.code}`"
            />

            <form
                class="mx-auto flex w-full max-w-2xl flex-col gap-6"
                @submit.prevent="submit"
            >
                <ChampsCompositionGroupe
                    v-model:membres="form.membres"
                    v-model:thematiques-choisies="form.thematiques"
                    v-model:temoin="form.personne_agee_id"
                    :etudiants="autresEtudiants"
                    :thematiques="thematiques"
                    :temoins="temoins"
                    :erreurs="form.errors"
                />

                <div class="flex justify-end gap-2">
                    <Button type="button" variant="outline" as-child>
                        <Link :href="`/cours/${cours.id}/classes/${classe.id}`">
                            {{ $t('common.cancel') }}
                        </Link>
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ $t('classes.groupes.modal_create') }}
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
