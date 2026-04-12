export function formatCurrency(value: number, currency = 'DOP') {
    return new Intl.NumberFormat('es-DO', {
        style: 'currency',
        currency,
        maximumFractionDigits: 2,
    }).format(value || 0);
}

export function formatDate(value?: string | null) {
    if (!value) {
        return 'Sin fecha';
    }

    return new Intl.DateTimeFormat('es-ES', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(new Date(value));
}

export function formatDistance(value?: number | null, unit = 'km') {
    if (value === null || value === undefined) {
        return 'Sin registro';
    }

    return `${new Intl.NumberFormat('es-ES').format(value)} ${unit}`;
}

export function formatVolume(value?: number | null, unit = 'L') {
    if (value === null || value === undefined) {
        return 'Sin registro';
    }

    return `${new Intl.NumberFormat('es-ES', {
        minimumFractionDigits: 1,
        maximumFractionDigits: 2,
    }).format(value)} ${unit}`;
}

export function statusLabel(status: string) {
    return {
        active: 'Activo',
        upcoming: 'Próximo',
        overdue: 'Vencido',
        completed: 'Completado',
    }[status] ?? status;
}

export function reminderBadgeClass(status: string) {
    return {
        active: 'bg-white/10 text-white/70',
        upcoming: 'bg-amber-500/18 text-amber-200',
        overdue: 'bg-rose-500/18 text-rose-200',
        completed: 'bg-emerald-500/18 text-emerald-200',
    }[status] ?? 'bg-white/10 text-white/70';
}

export function reminderPanelClass(status: string) {
    return {
        active: 'bg-[linear-gradient(180deg,rgba(18,18,31,0.94),rgba(9,8,17,0.94))]',
        upcoming: 'bg-[linear-gradient(180deg,rgba(61,33,10,0.94),rgba(22,14,7,0.94))]',
        overdue: 'bg-[linear-gradient(180deg,rgba(63,13,28,0.94),rgba(21,8,14,0.94))]',
        completed: 'bg-[linear-gradient(180deg,rgba(11,43,30,0.94),rgba(7,19,14,0.94))]',
    }[status] ?? 'bg-[linear-gradient(180deg,rgba(18,18,31,0.94),rgba(9,8,17,0.94))]';
}