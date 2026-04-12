type BridgeResponse<T> = {
    status?: 'success' | 'error';
    data?: T;
    message?: string;
};

export type LocalNotificationPermissionStatus = 'granted' | 'denied' | 'notDetermined' | 'pending' | 'unsupported';

export type NotificationTappedPayload = {
    id?: string;
    title?: string;
    body?: string;
    data?: {
        url?: string;
        [key: string]: unknown;
    } | null;
};

const bridgeUrl = '/_native/api/call';

async function bridgeCall<T>(method: string, params: Record<string, unknown> = {}): Promise<T> {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

    const response = await fetch(bridgeUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        },
        body: JSON.stringify({ method, params }),
    });

    if (!response.ok) {
        throw new Error(`Native bridge failed with HTTP ${response.status}`);
    }

    const result = await response.json() as BridgeResponse<T>;

    if (result.status === 'error') {
        throw new Error(result.message || 'Native bridge call failed');
    }

    return (result.data ?? {}) as T;
}

export async function requestLocalNotificationPermission(): Promise<{ granted: boolean; status?: string }> {
    return bridgeCall<{ granted: boolean; status?: string }>('LocalNotifications.RequestPermission');
}

export async function checkLocalNotificationPermission(): Promise<{ status: string }> {
    return bridgeCall<{ status: string }>('LocalNotifications.CheckPermission');
}

export const localNotificationEvents = {
    NotificationTapped: 'Ikromjon\\LocalNotifications\\Events\\NotificationTapped',
    PermissionGranted: 'Ikromjon\\LocalNotifications\\Events\\PermissionGranted',
    PermissionDenied: 'Ikromjon\\LocalNotifications\\Events\\PermissionDenied',
} as const;