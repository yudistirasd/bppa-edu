export interface AppNotification {
    id: string;
    category: string;
    title: string;
    message: string;
    variant: 'info' | 'success' | 'warning' | string;
    action_url: string;
    status: string | null;
    is_read: boolean;
    created_at: string | null;
}

class NotificationStore {
    items = $state<AppNotification[]>([]);
    unreadCount = $state(0);

    set(unreadCount: number, items: AppNotification[]): void {
        this.unreadCount = unreadCount;
        this.items = items;
    }

    prepend(item: AppNotification): boolean {
        if (this.items.some((existing) => existing.id === item.id)) {
            return false;
        }
        this.items = [item, ...this.items].slice(0, 20);
        if (!item.is_read) {
            this.unreadCount += 1;
        }
        return true;
    }

    private csrfHeaders(): Record<string, string> {
        const xsrfCookie = document.cookie
            .split('; ')
            .find((row) => row.startsWith('XSRF-TOKEN='))
            ?.split('=')[1];
        const csrfMeta =
            document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
                ?.content ?? '';

        const headers: Record<string, string> = {
            Accept: 'application/json',
        };
        if (xsrfCookie) {
            headers['X-XSRF-TOKEN'] = decodeURIComponent(xsrfCookie);
        } else if (csrfMeta) {
            headers['X-CSRF-TOKEN'] = csrfMeta;
        }
        return headers;
    }

    async markAsRead(id: string): Promise<void> {
        const target = this.items.find((item) => item.id === id);
        if (!target || target.is_read) return;

        this.items = this.items.map((item) =>
            item.id === id ? { ...item, is_read: true } : item,
        );
        this.unreadCount = Math.max(0, this.unreadCount - 1);

        try {
            await fetch(`/notifications/${encodeURIComponent(id)}/read`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: this.csrfHeaders(),
            });
        } catch {
            // Ignored; next poll reconciles state
        }
    }

    async markAllAsRead(): Promise<void> {
        this.items = this.items.map((item) => ({ ...item, is_read: true }));
        this.unreadCount = 0;

        try {
            await fetch('/notifications/read-all', {
                method: 'POST',
                credentials: 'same-origin',
                headers: this.csrfHeaders(),
            });
        } catch {
            // Ignored; next poll reconciles state
        }
    }
}

export const notificationStore = new NotificationStore();
