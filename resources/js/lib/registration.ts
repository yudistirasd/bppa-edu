export function formatRupiah(amount: number): string {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(amount);
}

export function formatDateTime(value: string | null | undefined): string {
    if (!value) {
        return '-';
    }
    return new Date(value).toLocaleString('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

export const registrationStatusMeta: Record<
    string,
    { label: string; className: string }
> = {
    pending_review: {
        label: 'Menunggu Review Berkas',
        className:
            'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300',
    },
    needs_revision: {
        label: 'Perlu Koreksi Berkas',
        className:
            'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300',
    },
    awaiting_payment: {
        label: 'Menunggu Pembayaran',
        className:
            'bg-sky-100 text-sky-800 dark:bg-sky-950/60 dark:text-sky-300',
    },
    payment_verification: {
        label: 'Verifikasi Pembayaran',
        className:
            'bg-indigo-100 text-indigo-800 dark:bg-indigo-950/60 dark:text-indigo-300',
    },
    paid: {
        label: 'Lunas',
        className:
            'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300',
    },
    rejected: {
        label: 'Ditolak',
        className:
            'bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
    },
};

export const documentStatusMeta: Record<
    string,
    { label: string; className: string }
> = {
    pending: {
        label: 'Menunggu Review',
        className:
            'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300',
    },
    approved: {
        label: 'Disetujui',
        className:
            'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300',
    },
    needs_revision: {
        label: 'Perlu Koreksi',
        className:
            'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300',
    },
};

export const finalProjectStatusMeta: Record<
    string,
    { label: string; className: string }
> = {
    submitted: {
        label: 'Menunggu Review',
        className:
            'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300',
    },
    needs_revision: {
        label: 'Perlu Revisi',
        className:
            'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300',
    },
    approved: {
        label: 'Disetujui',
        className:
            'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300',
    },
};

export function getStatusMeta(
    map: Record<string, { label: string; className: string }>,
    status: string,
): { label: string; className: string } {
    return (
        map[status] ?? {
            label: status,
            className:
                'bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
        }
    );
}

export function downloadParticipantPhotosBulk(userIds: string[]): void {
    const uniqueIds = Array.from(new Set(userIds.filter(Boolean)));
    if (uniqueIds.length === 0) return;

    const csrfToken =
        document
            .querySelector('meta[name="csrf-token"]')
            ?.getAttribute('content') ?? '';

    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '/admin/users/photos/download';
    form.style.display = 'none';

    const tokenInput = document.createElement('input');
    tokenInput.type = 'hidden';
    tokenInput.name = '_token';
    tokenInput.value = csrfToken;
    form.appendChild(tokenInput);

    for (const id of uniqueIds) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'user_ids[]';
        input.value = id;
        form.appendChild(input);
    }

    document.body.appendChild(form);
    form.submit();
    form.remove();
}
