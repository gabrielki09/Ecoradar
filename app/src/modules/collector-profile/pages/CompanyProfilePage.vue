<template>
    <q-page class="bg-cream px-4 py-8">
        <main class="mx-auto max-w-[850px]">
            <RouterLink
                to="/area"
                class="text-eco-700"
            >
                ← Minha área
            </RouterLink>

            <h1 class="text-3xl font-extrabold text-eco-900">
                Perfil da empresa
            </h1>
            <p class="text-muted">
                Configure as cidades atendidas e os materiais aceitos para receber solicitações aplicáveis.
            </p>

            <q-select
                v-if="companyOptions.length > 1"
                :model-value="store.selectedCompanyId"
                :options="companyOptions"
                :disable="saving"
                label="Empresa"
                outlined
                emit-value
                map-options
                class="mb-4"
                @update:model-value="store.selectCompany"
            />

            <p v-if="loading" role="status">Carregando perfil…</p>
            <div v-else-if="loadError" role="alert" class="text-negative">
                {{ loadError }}
                <q-btn flat label="Tentar novamente" @click="load" />
            </div>

            <q-form
                v-else-if="form"
                class="grid gap-5"
                @submit.prevent="save"
            >
                <div
                    v-if="successMessage"
                    role="status"
                    aria-live="polite"
                    class="flex items-center gap-3 rounded-2xl border border-[#c8ddcf] bg-[#f4faf6] p-4 text-sm text-eco-800"
                >
                    <q-icon
                        name="check_circle"
                        size="22px"
                    />
                    {{ successMessage }}
                </div>

                <section class="grid min-w-0 gap-4 rounded-3xl border border-line bg-white p-5 shadow-eco sm:grid-cols-2 sm:p-7">
                    <q-input
                        :model-value="form.document"
                        label="CNPJ"
                        outlined
                        readonly
                        class="sm:col-span-2"
                    />
                    <q-input
                        v-for="field in fields"
                        :key="field.key"
                        v-model="form[field.key]"
                        :name="field.key"
                        :label="field.label"
                        :error="Boolean(errors[field.key])"
                        :error-message="errors[field.key]"
                        :maxlength="field.max"
                        :disable="saving"
                        outlined
                    />

                    <section class="min-w-0 space-y-3 sm:col-span-2">
                        <h2 class="m-0 text-lg font-bold text-eco-900">
                            Cidades atendidas
                        </h2>

                        <CitySelect
                            v-model="form.cities"
                            name="cities"
                            multiple
                            label="Cidades atendidas"
                            :error="errors.cities ?? ''"
                            :disable="saving"
                        />
                    </section>

                    <section
                        class="min-w-0 space-y-3 sm:col-span-2"
                        data-error-field="waste_categories"
                        tabindex="-1"
                    >
                        <h2 class="m-0 text-lg font-bold text-eco-900">
                            Resíduos aceitos
                        </h2>
                        <p class="m-0 text-sm text-muted">
                            Selecione uma ou mais categorias.
                        </p>

                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            <button
                                v-for="category in categoryOptions"
                                :key="category.value"
                                type="button"
                                :disabled="saving"
                                :aria-pressed="isSelected(category.value)"
                                class="min-h-[64px] rounded-2xl border px-3 py-3 text-left text-sm font-bold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-eco-600 disabled:opacity-60"
                                :class="isSelected(category.value)
                                    ? 'border-eco-600 bg-eco-100 text-eco-900 shadow-sm'
                                    : 'border-line bg-white text-ink hover:border-eco-200 hover:bg-eco-50'"
                                @click="toggleCategory(category.value)"
                            >
                                <span class="flex items-center gap-2">
                                    <q-icon
                                        :name="isSelected(category.value) ? 'check_circle' : 'radio_button_unchecked'"
                                        size="20px"
                                        class="shrink-0 text-eco-600"
                                    />
                                    {{ category.label }}
                                </span>
                            </button>
                        </div>

                        <p
                            v-if="errors.waste_categories"
                            role="alert"
                            class="m-0 text-sm text-negative"
                        >
                            {{ errors.waste_categories }}
                        </p>
                    </section>

                    <ProviderHoursEditor
                        v-model="form.opening_hours"
                        :errors="errors"
                        :disable="saving"
                        class="sm:col-span-2"
                        @remove="removeHour"
                    />
                </section>

                <p
                    v-if="saveError"
                    role="alert"
                    class="text-negative"
                >
                    {{ saveError }}
                </p>

                <section class="rounded-3xl border border-[#d5e4dc] bg-eco-50 p-5 sm:flex sm:items-center sm:justify-between sm:gap-5 sm:p-6">
                    <div class="mb-4 sm:mb-0">
                        <strong class="block text-base text-eco-900">
                            Revise antes de salvar
                        </strong>
                        <p class="mb-0 mt-1 text-sm leading-5 text-muted">
                            As alterações nas cidades, categorias e horários serão salvas na configuração da empresa.
                        </p>
                    </div>
                    <button
                        type="submit"
                        :disabled="saving"
                        :aria-busy="saving"
                        class="inline-flex min-h-[50px] w-full shrink-0 items-center justify-center gap-2 rounded-xl bg-eco-600 px-6 text-sm font-extrabold text-white disabled:opacity-60 sm:w-auto"
                    >
                        <q-spinner
                            v-if="saving"
                            size="20px"
                            color="white"
                        />
                        <q-icon
                            v-else
                            name="save"
                            size="20px"
                        />
                        {{ saving ? 'Salvando…' : 'Salvar configuração' }}
                    </button>
                </section>
            </q-form>
        </main>
    </q-page>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useQuasar } from 'quasar';

import { api } from '@/boot/axios';
import CitySelect from '@/components/CitySelect.vue';
import cpfCnpjMask from '@/helpers/document/maskDocument';
import { scrollToFirstError } from '@/helpers/pages/scrollToFirstError';
import { useAuthStore } from '@/modules/auth/stores/auth.store';
import { readFormError } from '@/modules/auth/utils/form-errors';
import { usePointStore } from '@/modules/collection-points/store';
import type { ApiResponse } from '@/types/api/api.types';
import { cepDigits, formatCep } from '@/utils/cep';
import { collectorProfileService } from '../services/collector-profile.service';
import ProviderHoursEditor from '../components/ProviderHoursEditor.vue';
import {
    displayOpeningHours,
    openingHourErrorField,
    openingHoursMatch,
    validateOpeningHours,
    type ProviderOpeningHour,
    type SavedProviderOpeningHour,
} from '../types/provider-hours.types';

const fields = [
    { key: 'company_name', label: 'Razão social', max: 255 },
    { key: 'responsible', label: 'Responsável', max: 120 },
    { key: 'contact_email', label: 'E-mail de contato', max: 255 },
    { key: 'cep', label: 'CEP', max: 9 },
    { key: 'neighborhood', label: 'Bairro', max: 255 },
    { key: 'address', label: 'Endereço', max: 255 },
] as const;

type CompanyForm = Record<(typeof fields)[number]['key'], string> & {
    document: string;
    cities: number[];
    waste_categories: number[];
    opening_hours: ProviderOpeningHour[];
};
type CompanyProfile = Omit<CompanyForm, 'cities' | 'waste_categories' | 'opening_hours'> & {
    cities: { city_id: number }[];
    waste_categories: { waste_category_id: number }[];
    opening_hours?: SavedProviderOpeningHour[];
};

const $q = useQuasar();
const auth = useAuthStore();
const store = usePointStore();
const form = ref<CompanyForm>();
const previous = ref<CompanyForm>();
const deletedHourIds = ref<number[]>([]);
const categoryOptions = ref<{ label: string; value: number }[]>([]);
const loading = ref(false);
const saving = ref(false);
const loadError = ref('');
const saveError = ref('');
const successMessage = ref('');
const errors = ref<Record<string, string>>({});
const companyOptions = computed(() => store.companies.map(company => ({
    label: company.company_name,
    value: company.id,
})));
let sequence = 0;

function isSelected(id: number): boolean {
    return form.value?.waste_categories.includes(id) ?? false;
}

function toggleCategory(id: number): void {
    if (!form.value) {
        return;
    }

    const selected = new Set(form.value.waste_categories);
    if (selected.has(id)) {
        selected.delete(id);
    } else {
        selected.add(id);
    }

    form.value.waste_categories = [...selected];
    delete errors.value.waste_categories;
}

function sameIds(first: number[], second: number[]): boolean {
    return first.length === second.length && first.every(id => second.includes(id));
}

function removeHour(hour: ProviderOpeningHour): void {
    if (hour.id && !deletedHourIds.value.includes(hour.id)) {
        deletedHourIds.value.push(hour.id);
    }
}

async function load() {
    const current = ++sequence;
    form.value = undefined;
    previous.value = undefined;
    deletedHourIds.value = [];
    loadError.value = '';
    saveError.value = '';
    successMessage.value = '';
    errors.value = {};
    if (!store.selectedCompanyId) return;

    const companyId = store.selectedCompanyId;
    loading.value = true;
    try {
        const [response, catalog] = await Promise.all([
            api.get<ApiResponse<{ company: CompanyProfile }>>(`/company-profile/${companyId}`),
            collectorProfileService.getAllWasteCategories(),
        ]);
        if (current !== sequence) return;

        const company = response.data.data.company;
        form.value = {
            company_name: company.company_name,
            responsible: company.responsible,
            document: company.document,
            contact_email: company.contact_email ?? '',
            cep: formatCep(company.cep ?? ''),
            neighborhood: company.neighborhood ?? '',
            address: company.address ?? '',
            cities: company.cities.map(city => city.city_id),
            waste_categories: company.waste_categories.map(category => category.waste_category_id),
            opening_hours: displayOpeningHours(company.opening_hours ?? []),
        };
        previous.value = {
            ...form.value,
            cities: [...form.value.cities],
            waste_categories: [...form.value.waste_categories],
            opening_hours: form.value.opening_hours.map(hour => ({ ...hour })),
        };
        categoryOptions.value = catalog
            .filter(category => category.is_system || category.company_id === companyId)
            .map(category => ({ label: category.name, value: category.id }));
    } catch (cause) {
        if (current === sequence) {
            loadError.value = readFormError(cause, 'Não foi possível carregar o perfil da empresa.').message;
        }
    } finally {
        if (current === sequence) loading.value = false;
    }
}

async function save() {
    if (!form.value || !previous.value || !store.selectedCompanyId || saving.value) return;

    const profile = form.value;
    const current = previous.value;
    errors.value = {};
    saveError.value = '';
    successMessage.value = '';
    if (!profile.company_name.trim()) {
        errors.value.company_name = 'Informe a razão social.';
    }
    if (!profile.responsible.trim()) {
        errors.value.responsible = 'Informe o responsável.';
    }
    if (!profile.cities.length) {
        errors.value.cities = 'Selecione pelo menos uma cidade atendida.';
    }
    if (!profile.waste_categories.length) {
        errors.value.waste_categories = 'Selecione pelo menos uma categoria.';
    }
    validateOpeningHours(profile.opening_hours, errors.value, false, false);
    if (Object.keys(errors.value).length) {
        await scrollToFirstError(Object.keys(errors.value), errors.value);
        return;
    }

    const cityChanges = [
        ...current.cities
            .filter(id => !profile.cities.includes(id))
            .map(city_id => ({ city_id, delete: true })),
        ...profile.cities
            .filter(id => !current.cities.includes(id))
            .map(city_id => ({ city_id, delete: false })),
    ];
    const categoryChanges = [
        ...current.waste_categories
            .filter(id => !profile.waste_categories.includes(id))
            .map(waste_category_id => ({ waste_category_id, delete: true })),
        ...profile.waste_categories
            .filter(id => !current.waste_categories.includes(id))
            .map(waste_category_id => ({ waste_category_id, delete: false })),
    ];
    const previousHours = new Map(current.opening_hours.map(hour => [hour.id, hour]));
    const changedHours = profile.opening_hours.flatMap((hour, index) => {
        const old = previousHours.get(hour.id);
        const changed = !old || old.scheduled_time_start !== hour.scheduled_time_start ||
            old.scheduled_time_end !== hour.scheduled_time_end;
        return changed ? [{ hour, index }] : [];
    });
    const submittedHourIndexes: Array<number | null> = [
        ...deletedHourIds.value.map(() => null),
        ...changedHours.map(({ index }) => index),
    ];
    const hourChanges = [
        ...deletedHourIds.value.map(opening_day_id => ({ opening_day_id, delete: true as const })),
        ...changedHours.map(({ hour }) => ({
            ...(hour.id ? { opening_day_id: hour.id } : { opening_day: hour.opening_day }),
            scheduled_time_start: hour.scheduled_time_start,
            scheduled_time_end: hour.scheduled_time_end,
        })),
    ];
    const fieldChanges = Object.fromEntries(fields
        .filter(field => profile[field.key] !== current[field.key])
        .map(field => [
            field.key,
            field.key === 'cep'
                ? (profile.cep ? cepDigits(profile.cep) : null)
                : (profile[field.key].trim() || null),
        ]));
    const payload = {
        ...fieldChanges,
        ...(cityChanges.length ? { cities: cityChanges } : {}),
        ...(categoryChanges.length ? { waste_categories: categoryChanges } : {}),
        ...(hourChanges.length ? { opening_hours: hourChanges } : {}),
    };
    if (!Object.keys(payload).length) {
        $q.notify({ type: 'info', message: 'Nenhuma alteração para salvar.' });
        return;
    }

    saving.value = true;
    try {
        const response = await api.put<ApiResponse<{ company: CompanyProfile }>>(
            `/company-profile/${store.selectedCompanyId}`,
            payload,
        );
        const saved = response.data.data.company;
        const fieldsConfirmed = fields.every(field => {
            if (!Object.hasOwn(fieldChanges, field.key)) {
                return true;
            }

            if (field.key === 'cep') {
                return cepDigits(saved.cep ?? '') === cepDigits(profile.cep);
            }

            return String(saved[field.key] ?? '').trim() === profile[field.key].trim();
        });
        const citiesConfirmed = !cityChanges.length ||
            sameIds(profile.cities, saved.cities.map(city => city.city_id));
        const categoriesConfirmed = !categoryChanges.length ||
            sameIds(profile.waste_categories, saved.waste_categories.map(category => category.waste_category_id));
        const hoursConfirmed = !hourChanges.length ||
            openingHoursMatch(profile.opening_hours, saved.opening_hours);
        if (!fieldsConfirmed || !citiesConfirmed || !categoriesConfirmed || !hoursConfirmed) {
            saveError.value = 'A API não confirmou todas as alterações. Confira a configuração antes de tentar novamente.';
            return;
        }

        previous.value = {
            ...form.value,
            cities: [...form.value.cities],
            waste_categories: [...form.value.waste_categories],
            opening_hours: form.value.opening_hours.map(hour => ({ ...hour })),
        };
        if (saved.opening_hours) {
            form.value.opening_hours = displayOpeningHours(saved.opening_hours);
            previous.value.opening_hours = form.value.opening_hours.map(hour => ({ ...hour }));
        }
        deletedHourIds.value = [];

        successMessage.value = 'Configuração atualizada com sucesso.';
        await auth.refreshCurrentUser().catch(() => {
            // A configuração já foi salva. O rótulo da sessão será atualizado no próximo carregamento.
        });
    } catch (cause) {
        const parsed = readFormError(cause, 'Não foi possível salvar a configuração.');
        errors.value = Object.fromEntries(Object.entries(parsed.fields).map(([key, value]) => [
            key.startsWith('opening_hours.') ? openingHourErrorField(key, submittedHourIndexes) : key.split('.')[0],
            value,
        ]));
        saveError.value = parsed.message;
        await scrollToFirstError([
            ...fields.map(field => field.key),
            'cities',
            'waste_categories',
            ...Object.keys(errors.value).filter(key => key.startsWith('opening_hours')),
        ], errors.value);
    } finally {
        saving.value = false;
    }
}

watch(() => store.selectedCompanyId, load, { immediate: true });
</script>
