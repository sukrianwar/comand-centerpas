import Dexie from 'dexie';

const db = new Dexie('sentinel-offline');

db.version(1).stores({
    scans: '++id, clientUuid, userId, status, createdAt',
    incidents: '++id, clientUuid, userId, status, createdAt',
});

db.version(2).stores({
    scans: '++id, clientUuid, userId, status, createdAt',
    incidents: '++id, clientUuid, userId, status, createdAt',
    bootstrap: 'key',
});

db.version(3).stores({
    scans: '++id, clientUuid, userId, status, createdAt',
    incidents: '++id, clientUuid, userId, status, createdAt',
    bootstrap: 'key',
    tankInspections: '++id, clientUuid, userId, status, createdAt',
});

const config = {
    endpoints: {
        scan: '/member/patrol/sync',
        incident: '/member/incidents/sync',
        tankInspection: '/member/tank-inspections/sync',
        bootstrap: '/member/offline/bootstrap',
    },
    userId: window.__MEMBER_USER_ID__ ?? null,
};

let syncing = false;
let autoStarted = false;

export function configureOfflineQueue(options = {}) {
    if (options.endpoints) {
        Object.assign(config.endpoints, options.endpoints);
    }

    if (options.userId !== undefined) {
        config.userId = options.userId;
    }
}

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function notify() {
    window.dispatchEvent(new CustomEvent('offline-queue:changed'));
}

export function onQueueChange(callback) {
    window.addEventListener('offline-queue:changed', callback);

    return () => window.removeEventListener('offline-queue:changed', callback);
}

export function newUuid() {
    if (window.crypto?.randomUUID) {
        return window.crypto.randomUUID();
    }

    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (char) => {
        const random = (Math.random() * 16) | 0;
        const value = char === 'x' ? random : (random & 0x3) | 0x8;

        return value.toString(16);
    });
}

export async function hmacSha256Base64Url(value, secret) {
    const encoder = new TextEncoder();
    const key = await crypto.subtle.importKey(
        'raw',
        encoder.encode(secret),
        { name: 'HMAC', hash: 'SHA-256' },
        false,
        ['sign']
    );
    const signature = await crypto.subtle.sign('HMAC', key, encoder.encode(value));
    const bytes = new Uint8Array(signature);
    let binary = '';

    bytes.forEach((byte) => {
        binary += String.fromCharCode(byte);
    });

    return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
}

export function formatDateTime(date = new Date()) {
    const pad = (value) => String(value).padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())} `
        + `${pad(date.getHours())}:${pad(date.getMinutes())}:${pad(date.getSeconds())}`;
}

/**
 * Kompres foto sebelum disimpan di antrean agar upload via Wi-Fi lemah
 * lebih cepat dan tidak menghabiskan kuota penyimpanan perangkat.
 */
export async function compressImage(file, maxDimension = 1600, quality = 0.7) {
    if (!file || !file.type?.startsWith('image/')) {
        return file;
    }

    try {
        let bitmap;

        try {
            bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
        } catch (error) {
            bitmap = await createImageBitmap(file);
        }

        const scale = Math.min(1, maxDimension / Math.max(bitmap.width, bitmap.height));

        if (scale === 1 && file.size <= 1.5 * 1024 * 1024) {
            bitmap.close?.();

            return file;
        }

        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(bitmap.width * scale));
        canvas.height = Math.max(1, Math.round(bitmap.height * scale));
        canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        bitmap.close?.();

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', quality));

        if (!blob) {
            return file;
        }

        const name = (file.name || 'foto').replace(/\.[^.]+$/, '');

        return new File([blob], `${name}.jpg`, { type: 'image/jpeg' });
    } catch (error) {
        return file;
    }
}

export async function enqueueScan(payload) {
    const photos = await Promise.all((payload.photos || []).map((photo) => compressImage(photo)));

    const item = {
        clientUuid: payload.clientUuid || newUuid(),
        userId: config.userId,
        scheduleId: payload.scheduleId,
        checkpointId: payload.checkpointId ?? null,
        barcode: payload.barcode ?? null,
        checkpointName: payload.checkpointName ?? null,
        areaName: payload.areaName ?? null,
        notes: payload.notes ?? null,
        photos,
        capturedAt: payload.capturedAt || formatDateTime(),
        status: 'pending',
        attempts: 0,
        lastError: null,
        createdAt: new Date().toISOString(),
    };

    await db.scans.add(item);
    notify();

    return item;
}

export async function enqueueIncident(payload) {
    const sourcePhotos = payload.photos?.length
        ? payload.photos
        : (payload.photo ? [payload.photo] : []);
    const photos = await Promise.all(sourcePhotos.map((photo) => compressImage(photo)));

    const item = {
        clientUuid: payload.clientUuid || newUuid(),
        userId: config.userId,
        title: payload.title,
        category: payload.category,
        priority: payload.priority,
        areaId: payload.areaId,
        description: payload.description,
        latitude: payload.latitude ?? null,
        longitude: payload.longitude ?? null,
        photos,
        // Kompatibilitas item lama yang masih membaca field foto tunggal.
        photo: photos[0] ?? null,
        capturedAt: payload.capturedAt || formatDateTime(),
        status: 'pending',
        attempts: 0,
        lastError: null,
        createdAt: new Date().toISOString(),
    };

    await db.incidents.add(item);
    notify();

    return item;
}

export async function enqueueTankInspection(payload) {
    const answers = await Promise.all((payload.answers || []).map(async (answer) => ({
        checklistItemId: answer.checklistItemId,
        itemName: answer.itemName ?? null,
        result: answer.result,
        notes: answer.notes ?? null,
        photos: await Promise.all((answer.photos || []).map((photo) => compressImage(photo))),
    })));

    const item = {
        clientUuid: payload.clientUuid || newUuid(),
        userId: config.userId,
        plateNumber: payload.plateNumber,
        driverName: payload.driverName,
        company: payload.company ?? null,
        notes: payload.notes ?? null,
        answers,
        inspectedAt: payload.inspectedAt || formatDateTime(),
        status: 'pending',
        attempts: 0,
        lastError: null,
        createdAt: new Date().toISOString(),
    };

    await db.tankInspections.add(item);
    notify();

    return item;
}

export async function pendingTankInspections() {
    const rows = (await db.tankInspections.toArray())
        .filter(belongsToCurrentUser)
        .sort((a, b) => a.id - b.id);

    return rows.map((item) => ({
        id: item.id,
        clientUuid: item.clientUuid,
        plateNumber: item.plateNumber,
        driverName: item.driverName,
        company: item.company,
        inspectedAt: item.inspectedAt,
        status: item.status,
        lastError: item.lastError,
        answers: (item.answers || []).map((answer) => ({
            checklistItemId: answer.checklistItemId,
            result: answer.result,
            notes: answer.notes,
        })),
        photoCount: (item.answers || []).reduce(
            (total, answer) => total + (answer.photos?.length || 0),
            0
        ),
    }));
}

function belongsToCurrentUser(item) {
    return config.userId === null || item.userId === config.userId;
}

export async function queueSummary() {
    const scans = (await db.scans.toArray()).filter(belongsToCurrentUser);
    const incidents = (await db.incidents.toArray()).filter(belongsToCurrentUser);
    const tankInspections = (await db.tankInspections.toArray()).filter(belongsToCurrentUser);
    const items = [...scans, ...incidents, ...tankInspections];

    return {
        pending: items.filter((item) => ['pending', 'syncing'].includes(item.status)).length,
        failed: items.filter((item) => item.status === 'failed').length,
        total: items.length,
        items,
    };
}

function errorMessageFrom(data, fallback) {
    if (data?.errors) {
        const first = Object.values(data.errors).flat()[0];

        if (first) {
            return first;
        }
    }

    return data?.message || fallback;
}

async function syncScan(item) {
    await db.scans.update(item.id, { status: 'syncing', lastError: null });
    notify();

    const form = new FormData();
    form.append('patrol_schedule_id', item.scheduleId);
    form.append('captured_at', item.capturedAt);
    form.append('client_uuid', item.clientUuid);

    if (item.barcode) {
        form.append('barcode', item.barcode);
    } else {
        form.append('checkpoint_id', item.checkpointId);
    }

    if (item.notes) {
        form.append('notes', item.notes);
    }

    (item.photos || []).forEach((photo, index) => {
        form.append('photos[]', photo, photo.name || `foto-${index + 1}.jpg`);
    });

    let response;
    let data = {};

    try {
        response = await fetch(config.endpoints.scan, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
            },
            body: form,
        });
        data = await response.json().catch(() => ({}));
    } catch (error) {
        await db.scans.update(item.id, {
            status: 'pending',
            attempts: item.attempts + 1,
            lastError: 'Koneksi terputus, akan dicoba lagi.',
        });

        return 'stop';
    }

    if (response.ok && data.success) {
        await db.scans.delete(item.id);
        notify();

        return 'synced';
    }

    if (response.status === 419) {
        await db.scans.update(item.id, {
            status: 'pending',
            attempts: item.attempts + 1,
            lastError: 'Sesi berakhir. Login ulang untuk melanjutkan sinkronisasi.',
        });

        return 'stop';
    }

    if (response.status === 429 || response.status >= 500) {
        await db.scans.update(item.id, {
            status: 'pending',
            attempts: item.attempts + 1,
            lastError: errorMessageFrom(data, 'Server sibuk, akan dicoba lagi.'),
        });

        return 'stop';
    }

    await db.scans.update(item.id, {
        status: 'failed',
        attempts: item.attempts + 1,
        lastError: errorMessageFrom(data, 'Ditolak server.'),
    });

    return 'failed';
}

async function syncIncident(item) {
    const photos = item.photos?.length
        ? item.photos
        : (item.photo ? [item.photo] : []);

    if (photos.length < 2) {
        await db.incidents.update(item.id, {
            status: 'failed',
            attempts: item.attempts + 1,
            lastError: 'Laporan tersimpan hanya memiliki 1 foto. Buat laporan baru dengan minimal 2 foto.',
        });
        notify();

        return 'failed';
    }

    await db.incidents.update(item.id, { status: 'syncing', lastError: null });
    notify();

    const form = new FormData();
    form.append('title', item.title);
    form.append('category', item.category);
    form.append('priority', item.priority);
    form.append('area_id', item.areaId);
    form.append('description', item.description);
    form.append('captured_at', item.capturedAt);
    form.append('client_uuid', item.clientUuid);

    if (item.latitude !== null && item.longitude !== null) {
        form.append('latitude', item.latitude);
        form.append('longitude', item.longitude);
    }

    photos.forEach((photo, index) => {
        form.append('photos[]', photo, photo.name || `foto-insiden-${index + 1}.jpg`);
    });

    let response;
    let data = {};

    try {
        response = await fetch(config.endpoints.incident, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
            },
            body: form,
        });
        data = await response.json().catch(() => ({}));
    } catch (error) {
        await db.incidents.update(item.id, {
            status: 'pending',
            attempts: item.attempts + 1,
            lastError: 'Koneksi terputus, akan dicoba lagi.',
        });

        return 'stop';
    }

    if (response.ok && data.success) {
        await db.incidents.delete(item.id);
        notify();

        return 'synced';
    }

    if (response.status === 419) {
        await db.incidents.update(item.id, {
            status: 'pending',
            attempts: item.attempts + 1,
            lastError: 'Sesi berakhir. Login ulang untuk melanjutkan sinkronisasi.',
        });

        return 'stop';
    }

    if (response.status === 429 || response.status >= 500) {
        await db.incidents.update(item.id, {
            status: 'pending',
            attempts: item.attempts + 1,
            lastError: errorMessageFrom(data, 'Server sibuk, akan dicoba lagi.'),
        });

        return 'stop';
    }

    await db.incidents.update(item.id, {
        status: 'failed',
        attempts: item.attempts + 1,
        lastError: errorMessageFrom(data, 'Ditolak server.'),
    });

    return 'failed';
}

async function syncTankInspection(item) {
    await db.tankInspections.update(item.id, { status: 'syncing', lastError: null });
    notify();

    const form = new FormData();
    form.append('plate_number', item.plateNumber ?? '');
    form.append('driver_name', item.driverName ?? '');
    form.append('inspected_at', item.inspectedAt);
    form.append('client_uuid', item.clientUuid);

    if (item.company) {
        form.append('company', item.company);
    }

    if (item.notes) {
        form.append('notes', item.notes);
    }

    (item.answers || []).forEach((answer, index) => {
        form.append(`answers[${index}][checklist_item_id]`, answer.checklistItemId);
        form.append(`answers[${index}][result]`, answer.result);

        if (answer.notes) {
            form.append(`answers[${index}][notes]`, answer.notes);
        }

        (answer.photos || []).forEach((photo, photoIndex) => {
            form.append(
                `answers[${index}][photos][]`,
                photo,
                photo.name || `foto-tangki-${index + 1}-${photoIndex + 1}.jpg`
            );
        });
    });

    let response;
    let data = {};

    try {
        response = await fetch(config.endpoints.tankInspection, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
            },
            body: form,
        });
        data = await response.json().catch(() => ({}));
    } catch (error) {
        await db.tankInspections.update(item.id, {
            status: 'pending',
            attempts: item.attempts + 1,
            lastError: 'Koneksi terputus, akan dicoba lagi.',
        });

        return 'stop';
    }

    if (response.ok && data.success) {
        await db.tankInspections.delete(item.id);
        notify();

        return 'synced';
    }

    if (response.status === 419) {
        await db.tankInspections.update(item.id, {
            status: 'pending',
            attempts: item.attempts + 1,
            lastError: 'Sesi berakhir. Login ulang untuk melanjutkan sinkronisasi.',
        });

        return 'stop';
    }

    if (response.status === 429 || response.status >= 500) {
        await db.tankInspections.update(item.id, {
            status: 'pending',
            attempts: item.attempts + 1,
            lastError: errorMessageFrom(data, 'Server sibuk, akan dicoba lagi.'),
        });

        return 'stop';
    }

    await db.tankInspections.update(item.id, {
        status: 'failed',
        attempts: item.attempts + 1,
        lastError: errorMessageFrom(data, 'Ditolak server.'),
    });

    return 'failed';
}

export async function syncPending() {
    if (syncing || !navigator.onLine) {
        return { ...(await queueSummary()), synced: 0 };
    }

    syncing = true;
    let synced = 0;
    let failed = 0;
    let stopped = false;

    try {
        const scans = (await db.scans.toArray())
            .filter((item) => belongsToCurrentUser(item) && ['pending', 'syncing'].includes(item.status))
            .sort((a, b) => a.id - b.id);

        for (const item of scans) {
            const result = await syncScan(item);

            if (result === 'synced') {
                synced++;
            } else if (result === 'failed') {
                failed++;
            } else {
                stopped = true;
                break;
            }
        }

        const incidents = stopped ? [] : (await db.incidents.toArray())
            .filter((item) => belongsToCurrentUser(item) && ['pending', 'syncing'].includes(item.status))
            .sort((a, b) => a.id - b.id);

        for (const item of incidents) {
            const result = await syncIncident(item);

            if (result === 'synced') {
                synced++;
            } else if (result === 'failed') {
                failed++;
            } else {
                stopped = true;
                break;
            }
        }

        const tankInspections = stopped ? [] : (await db.tankInspections.toArray())
            .filter((item) => belongsToCurrentUser(item) && ['pending', 'syncing'].includes(item.status))
            .sort((a, b) => a.id - b.id);

        for (const item of tankInspections) {
            const result = await syncTankInspection(item);

            if (result === 'synced') {
                synced++;
            } else if (result === 'failed') {
                failed++;
            } else {
                stopped = true;
                break;
            }
        }
    } finally {
        syncing = false;
        notify();
    }

    return { ...(await queueSummary()), synced, failed };
}

export async function saveBootstrap(payload) {
    if (config.userId === null) {
        return;
    }

    await db.bootstrap.put({
        key: `user:${config.userId}`,
        payload,
        fetchedAt: Date.now(),
    });
}

export async function loadBootstrap(maxAgeMs = 36 * 60 * 60 * 1000) {
    if (config.userId === null) {
        return null;
    }

    const row = await db.bootstrap.get(`user:${config.userId}`);

    if (!row) {
        return null;
    }

    if (maxAgeMs && Date.now() - row.fetchedAt > maxAgeMs) {
        return null;
    }

    return row.payload;
}

export async function refreshBootstrap() {
    if (!navigator.onLine) {
        return null;
    }

    try {
        const response = await fetch(config.endpoints.bootstrap, {
            method: 'GET',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        });

        if (!response.ok) {
            return null;
        }

        const data = await response.json();
        await saveBootstrap(data);

        return data;
    } catch (error) {
        return null;
    }
}

export async function clearBootstrap() {
    if (config.userId === null) {
        return;
    }

    await db.bootstrap.delete(`user:${config.userId}`);
}

export async function retryFailed() {
    await db.scans
        .filter((item) => item.status === 'failed' && belongsToCurrentUser(item))
        .modify({ status: 'pending', lastError: null });
    await db.incidents
        .filter((item) => item.status === 'failed' && belongsToCurrentUser(item))
        .modify({ status: 'pending', lastError: null });
    await db.tankInspections
        .filter((item) => item.status === 'failed' && belongsToCurrentUser(item))
        .modify({ status: 'pending', lastError: null });
    notify();

    return syncPending();
}

export function startAutoSync(intervalMs = 60000) {
    if (autoStarted) {
        return;
    }

    autoStarted = true;

    const run = () => {
        syncPending().catch(() => {});
    };

    window.addEventListener('online', run);
    window.addEventListener('focus', run);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            run();
        }
    });
    window.setInterval(run, intervalMs);

    run();
}
