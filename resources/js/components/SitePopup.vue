<script lang="ts">
// Module scope (not per component instance): survives navigating away from
// and back to the homepage within the SPA.
let shownThisVisit = false;

/**
 * After the visitor closes a popup it stays closed on later visits too. Only
 * written on that explicit close and holds no identifier, just "popup <id>,
 * version <updated_at> was closed" (same reasoning as storing the cookie
 * choice itself: it carries out the visitor's own decision). Editing the
 * popup or creating a new one changes the key, so it shows again.
 */
const DISMISSED_KEY = 'kfz.popup.dismissed';

function dismissedKey(popup: { id: number; version: number }): string {
    return `${popup.id}:${popup.version}`;
}

function wasDismissed(popup: { id: number; version: number }): boolean {
    try {
        return window.localStorage.getItem(DISMISSED_KEY) === dismissedKey(popup);
    } catch {
        return false; // storage blocked: fall back to once per visit
    }
}

function rememberDismissed(popup: { id: number; version: number }): void {
    try {
        window.localStorage.setItem(DISMISSED_KEY, dismissedKey(popup));
    } catch {
        // storage blocked: the in-memory flag still prevents a repeat this visit
    }
}
</script>

<script setup lang="ts">
import { nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { useConsent } from '../consent/useConsent';

interface PopupData {
    id: number;
    version: number;
    title: string;
    body: string;
    imageUrl: string | null;
    button: { label: string; url: string } | null;
}

/**
 * News/offer popup on the homepage (managed in /admin/popups, API: /api/popup).
 * Shown until the visitor closes it (remembered across visits, see
 * DISMISSED_KEY). Waits until the cookie banner has been answered so two
 * overlays never stack.
 */
const popup = ref<PopupData | null>(null);
const dialog = ref<HTMLDialogElement | null>(null);
const router = useRouter();
const { decided } = useConsent();
let timer: ReturnType<typeof setTimeout> | undefined;
let stopWatching: (() => void) | undefined;

const isInternal = (url: string): boolean => url.startsWith('/') && !url.startsWith('//');

async function open(): Promise<void> {
    if (shownThisVisit || !popup.value) {
        return;
    }
    shownThisVisit = true;
    await nextTick();
    dialog.value?.showModal();
}

function close(): void {
    dialog.value?.close();
}

// Fires for every way of closing: ×, "Schließen", the popup's button, Esc, backdrop.
function onClosed(): void {
    if (popup.value) {
        rememberDismissed(popup.value);
    }
}

function onBackdropClick(event: MouseEvent): void {
    // A click on the <dialog> itself (not its content) is a click on the backdrop.
    if (event.target === dialog.value) {
        close();
    }
}

function follow(url: string): void {
    close();
    void router.push(url);
}

onMounted(async () => {
    if (shownThisVisit) {
        return;
    }
    try {
        const response = await fetch('/api/popup', { headers: { Accept: 'application/json' } });
        popup.value = response.ok ? ((await response.json()) as { popup: PopupData | null }).popup : null;
    } catch {
        return;
    }
    if (!popup.value || wasDismissed(popup.value)) {
        return;
    }

    // Let the hero animation finish; wait for the cookie decision if pending.
    const schedule = (): void => {
        timer = setTimeout(() => void open(), 1200);
    };
    if (decided.value) {
        schedule();
    } else {
        stopWatching = watch(decided, (isDecided) => {
            if (isDecided) {
                stopWatching?.();
                schedule();
            }
        });
    }
});

onUnmounted(() => {
    clearTimeout(timer);
    stopWatching?.();
});
</script>

<template>
    <dialog
        v-if="popup"
        ref="dialog"
        class="site-popup"
        aria-labelledby="site-popup-title"
        aria-describedby="site-popup-body"
        @click="onBackdropClick"
        @close="onClosed"
    >
        <div class="site-popup__card">
            <button type="button" class="site-popup__close" aria-label="Schließen" @click="close">
                <i class="fas fa-xmark" aria-hidden="true"></i>
            </button>
            <img v-if="popup.imageUrl" :src="popup.imageUrl" alt="" class="site-popup__image">
            <div class="site-popup__content">
                <h2 id="site-popup-title" class="site-popup__title">{{ popup.title }}</h2>
                <p id="site-popup-body" class="site-popup__body">{{ popup.body }}</p>
                <div class="site-popup__actions">
                    <template v-if="popup.button">
                        <button v-if="isInternal(popup.button.url)" type="button" class="btn btn-primary" @click="follow(popup.button.url)">
                            {{ popup.button.label }}
                        </button>
                        <a v-else class="btn btn-primary" :href="popup.button.url" target="_blank" rel="noopener" @click="close">
                            {{ popup.button.label }}<span class="visually-hidden"> (öffnet in neuem Tab)</span>
                        </a>
                    </template>
                    <button type="button" class="btn btn-outline" @click="close">Schließen</button>
                </div>
            </div>
        </div>
    </dialog>
</template>
