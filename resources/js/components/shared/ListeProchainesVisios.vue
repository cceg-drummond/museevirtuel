<script setup lang="ts">
import { Video } from 'lucide-vue-next';
import { useI18n } from 'vue-i18n';
import CarteListe from '@/components/enseignant/tableau-bord/CarteListe.vue';
import { Button } from '@/components/ui/button';
import type { ProchaineVisio } from '@/types/enseignant';

withDefaults(
    defineProps<{
        visios: ProchaineVisio[];
        taille?: number;
    }>(),
    { taille: 4 },
);

const { t, locale } = useI18n();

/**
 * Formate le jour abrégé et le numéro du jour d'une visio pour l'encadré de date.
 */
function jourVisio(iso: string): { jour: string; numero: string } {
    const date = new Date(iso);

    return {
        jour: date.toLocaleDateString(locale.value, { weekday: 'short' }),
        numero: date.toLocaleDateString(locale.value, { day: 'numeric' }),
    };
}

/**
 * Formate l'heure de début d'une visio.
 */
function heureVisio(iso: string): string {
    return new Date(iso).toLocaleTimeString(locale.value, {
        hour: '2-digit',
        minute: '2-digit',
    });
}

/**
 * Ouvre la salle Jitsi d'une visio déjà démarrée dans un nouvel onglet.
 */
function rejoindreVisio(jitsiRoom: string): void {
    window.open(
        `https://meet.jit.si/${jitsiRoom}`,
        '_blank',
        'noopener,noreferrer',
    );
}
</script>

<template>
    <CarteListe
        :titre="t('enseignant.index.dashboard.upcoming_visios')"
        :vide="visios.length === 0"
        :message-vide="t('enseignant.index.dashboard.no_visios')"
    >
        <li
            v-for="visio in visios.slice(0, taille)"
            :key="visio.id"
            class="flex items-center gap-3 py-2.5"
        >
            <div
                class="w-11 shrink-0 overflow-hidden rounded-md border text-center"
            >
                <small
                    class="block bg-primary py-0.5 text-[10px] font-semibold text-primary-foreground uppercase"
                >
                    {{ jourVisio(visio.scheduled_at).jour }}
                </small>
                <b class="block py-0.5">
                    {{ jourVisio(visio.scheduled_at).numero }}
                </b>
            </div>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold">
                    {{ visio.titre }}
                </p>
                <p class="truncate text-xs text-muted-foreground">
                    {{ heureVisio(visio.scheduled_at) }} ·
                    {{ visio.cours.code }}-{{ visio.cours.groupe }}
                    ·
                    {{
                        visio.groupe_numero
                            ? t('classes.groupes.group_number', {
                                  n: visio.groupe_numero,
                              })
                            : t('enseignant.index.dashboard.all_groups')
                    }}
                </p>
            </div>
            <Button
                v-if="visio.started_at"
                size="sm"
                @click="rejoindreVisio(visio.jitsi_room)"
            >
                <Video class="h-4 w-4" />
                {{ t('enseignant.index.dashboard.join') }}
            </Button>
        </li>
    </CarteListe>
</template>
