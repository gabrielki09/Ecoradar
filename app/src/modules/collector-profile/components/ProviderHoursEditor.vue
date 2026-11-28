<template>
    <section
        class="min-w-0 space-y-3"
        data-error-field="opening_hours"
        tabindex="-1"
    >
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="m-0 text-lg font-bold text-eco-900">
                    Horários de atendimento
                </h2>
                <p class="m-0 text-sm text-muted">
                    {{ allowRepeatedDays
                        ? 'Adicione uma faixa para cada período em que atende, inclusive no mesmo dia.'
                        : 'No cadastro inicial, informe uma faixa por dia. Depois, você poderá adicionar outros períodos no perfil.' }}
                </p>
            </div>

            <q-btn
                flat
                color="primary"
                icon="add"
                label="Adicionar horário"
                :disable="disable"
                @click="addHour"
            />
        </div>

        <p
            v-if="errors.opening_hours"
            role="alert"
            class="m-0 text-negative"
        >
            {{ errors.opening_hours }}
        </p>

        <div
            v-for="(hour, index) in modelValue"
            :key="hour.id ?? `new-${index}`"
            class="grid min-w-0 gap-3 rounded-xl border border-line p-4 sm:grid-cols-[1fr_1fr_1fr_auto]"
        >
            <q-select
                :model-value="hour.opening_day"
                :name="`opening_hours.${index}.opening_day`"
                :options="dayOptions"
                label="Dia da semana *"
                outlined
                emit-value
                map-options
                :disable="disable || Boolean(hour.id)"
                :error="Boolean(errors[`opening_hours.${index}.opening_day`])"
                :error-message="errors[`opening_hours.${index}.opening_day`]"
                @update:model-value="updateHour(index, 'opening_day', $event)"
            />

            <q-input
                :model-value="hour.scheduled_time_start"
                :name="`opening_hours.${index}.scheduled_time_start`"
                label="Início *"
                type="time"
                outlined
                stack-label
                :disable="disable"
                :error="Boolean(errors[`opening_hours.${index}.scheduled_time_start`])"
                :error-message="errors[`opening_hours.${index}.scheduled_time_start`]"
                @update:model-value="updateHour(index, 'scheduled_time_start', String($event ?? ''))"
            />

            <q-input
                :model-value="hour.scheduled_time_end"
                :name="`opening_hours.${index}.scheduled_time_end`"
                label="Fim *"
                type="time"
                outlined
                stack-label
                :disable="disable"
                :error="Boolean(errors[`opening_hours.${index}.scheduled_time_end`])"
                :error-message="errors[`opening_hours.${index}.scheduled_time_end`]"
                @update:model-value="updateHour(index, 'scheduled_time_end', String($event ?? ''))"
            />

            <q-btn
                flat
                color="negative"
                icon="delete"
                :aria-label="`Remover horário de ${dayLabels[hour.opening_day ?? -1] ?? 'atendimento'}`"
                :disable="disable"
                @click="removeHour(index)"
            />
        </div>
    </section>
</template>

<script setup lang="ts">
import { dayLabels } from '@/modules/collection-points/types';
import type { ProviderOpeningHour } from '../types/provider-hours.types';

const props = defineProps<{
    modelValue: ProviderOpeningHour[];
    errors: Record<string, string>;
    disable?: boolean;
    allowRepeatedDays?: boolean;
}>();

const emit = defineEmits<{
    'update:modelValue': [hours: ProviderOpeningHour[]];
    remove: [hour: ProviderOpeningHour];
}>();

const dayOptions = dayLabels.map((label, value) => ({ label, value }));
const allowRepeatedDays = props.allowRepeatedDays ?? true;

function addHour() {
    emit('update:modelValue', [
        ...props.modelValue,
        {
            opening_day: null,
            scheduled_time_start: '',
            scheduled_time_end: '',
        },
    ]);
}

function removeHour(index: number) {
    const hour = props.modelValue[index];
    if (!hour) {
        return;
    }

    emit('remove', hour);
    emit('update:modelValue', props.modelValue.filter((_, position) => position !== index));
}

function updateHour(index: number, field: keyof ProviderOpeningHour, value: number | string | null) {
    emit('update:modelValue', props.modelValue.map((hour, position) =>
        position === index ? { ...hour, [field]: value } : hour,
    ));
}
</script>
