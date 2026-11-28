export interface ProviderOpeningHour {
    id?: number;
    opening_day: number | null;
    scheduled_time_start: string;
    scheduled_time_end: string;
}

export interface ProviderOpeningHourUpdate {
    opening_day_id: number;
    scheduled_time_start: string;
    scheduled_time_end: string;
}

export interface ProviderOpeningHourDeletion {
    opening_day_id: number;
    delete: true;
}

export type SavedProviderOpeningHour = {
    id: number;
    opening_day: number;
    scheduled_time_start: string | null;
    scheduled_time_end: string | null;
};

export function displayOpeningHours(hours: SavedProviderOpeningHour[]): ProviderOpeningHour[] {
    return hours.map(hour => ({
        id: hour.id,
        opening_day: Number(hour.opening_day),
        scheduled_time_start: hour.scheduled_time_start?.slice(0, 5) ?? '',
        scheduled_time_end: hour.scheduled_time_end?.slice(0, 5) ?? '',
    }));
}

export function openingHoursMatch(
    requested: ProviderOpeningHour[],
    saved: SavedProviderOpeningHour[] | undefined,
): boolean {
    if (!saved || requested.length !== saved.length) {
        return false;
    }

    const normalized = displayOpeningHours(saved);
    return requested.every(hour => normalized.some(current =>
        (hour.id === undefined || hour.id === current.id) &&
        hour.opening_day === current.opening_day &&
        hour.scheduled_time_start === current.scheduled_time_start &&
        hour.scheduled_time_end === current.scheduled_time_end,
    ));
}

export function validateOpeningHours(
    hours: ProviderOpeningHour[],
    errors: Record<string, string>,
    uniqueDays = false,
    required = true,
): boolean {
    if (!hours.length) {
        if (required) {
            errors.opening_hours = 'Adicione pelo menos uma faixa de atendimento.';
            return false;
        }

        return true;
    }

    const timeFormat = /^(?:[01]\d|2[0-3]):[0-5]\d$/;
    hours.forEach((hour, index) => {
        if (hour.opening_day === null || hour.opening_day < 0 || hour.opening_day > 6) {
            errors[`opening_hours.${index}.opening_day`] = 'Selecione um dia da semana.';
        } else if (uniqueDays && hours.slice(0, index).some(other => other.opening_day === hour.opening_day)) {
            errors[`opening_hours.${index}.opening_day`] = 'No cadastro inicial, selecione cada dia apenas uma vez.';
        }

        if (!timeFormat.test(hour.scheduled_time_start)) {
            errors[`opening_hours.${index}.scheduled_time_start`] = 'Informe um horário inicial válido.';
        }

        if (!timeFormat.test(hour.scheduled_time_end)) {
            errors[`opening_hours.${index}.scheduled_time_end`] = 'Informe um horário final válido.';
        } else if (timeFormat.test(hour.scheduled_time_start) &&
            hour.scheduled_time_end <= hour.scheduled_time_start) {
            errors[`opening_hours.${index}.scheduled_time_end`] = 'O horário final deve ser posterior ao inicial.';
        }

        if (hour.opening_day === null ||
            !timeFormat.test(hour.scheduled_time_start) ||
            !timeFormat.test(hour.scheduled_time_end)) {
            return;
        }

        const overlaps = hours.slice(0, index).some(other =>
            other.opening_day === hour.opening_day &&
            hour.scheduled_time_start < other.scheduled_time_end &&
            hour.scheduled_time_end > other.scheduled_time_start,
        );
        if (overlaps) {
            errors[`opening_hours.${index}.scheduled_time_start`] =
                'Esta faixa se sobrepõe a outro horário do mesmo dia.';
        }
    });

    return !Object.keys(errors).some(key => key.startsWith('opening_hours'));
}

export function openingHourErrorField(
    key: string,
    submittedIndexes?: Array<number | null>,
): string {
    const match = /^opening_hours\.(\d+)(?:\.(.+))?$/.exec(key);
    if (!match) {
        return key;
    }

    const submittedIndex = Number(match[1]);
    const formIndex = submittedIndexes ? submittedIndexes[submittedIndex] : submittedIndex;
    if (formIndex === null || formIndex === undefined || !match[2]) {
        return 'opening_hours';
    }

    const field = match[2] === 'opening_day_id' ? 'opening_day' : match[2];
    return `opening_hours.${formIndex}.${field}`;
}
