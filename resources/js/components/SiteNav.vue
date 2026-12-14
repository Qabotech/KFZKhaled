<script setup lang="ts">
import { onMounted, onUnmounted, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { useSamePageLink } from '../composables/useSamePageLink';

// Markup and classes ported 1:1 from legacy/nav.html; behaviour from legacy/script.js.
const links = [
    { to: '/', label: 'Home' },
    { to: '/leistungen', label: 'Leistungen' },
    { to: '/ueber-uns', label: 'Über uns' },
    { to: '/kontakt', label: 'Kontakt' },
    { to: '/impressum', label: 'Impressum' },
    { to: '/datenschutz', label: 'Datenschutz' },
    { to: '/agb', label: 'AGB' },
] as const;

// Shown as an icon at the end of the menu; the label stays for screen readers
// and is visible in the opened mobile menu.
const accountLink = { to: '/konto', label: 'Mein Konto' } as const;

const menuOpen = ref(false);
const route = useRoute();
const scrollIfCurrent = useSamePageLink();

const navContainer = ref<HTMLElement | null>(null);
// Where the opened mobile menu starts: right below the visible part of the
// nav (it scrolls with the page), so the menu covers everything under it.
const menuTop = ref(0);

function toggleMenu(): void {
    if (!menuOpen.value) {
        menuTop.value = Math.max(0, Math.round(navContainer.value?.getBoundingClientRect().bottom ?? 0));
    }
    menuOpen.value = !menuOpen.value;
}

function onLinkClick(to: string): void {
    menuOpen.value = false;
    scrollIfCurrent(to);
}

function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && menuOpen.value) {
        menuOpen.value = false;
    }
}

watch(() => route.fullPath, () => {
    menuOpen.value = false;
});

// While the mobile menu is open the page behind it must not scroll
// (html.nav-open → overflow: hidden, components/mobile-nav.css).
watch(menuOpen, (open) => {
    document.documentElement.classList.toggle('nav-open', open);
});

// Rotating to / resizing into the desktop layout closes the mobile menu.
const desktop = window.matchMedia('(min-width: 769px)');
function onBreakpoint(event: MediaQueryListEvent): void {
    if (event.matches) {
        menuOpen.value = false;
    }
}

onMounted(() => {
    document.addEventListener('keydown', onKeydown);
    desktop.addEventListener('change', onBreakpoint);
});
onUnmounted(() => {
    document.removeEventListener('keydown', onKeydown);
    desktop.removeEventListener('change', onBreakpoint);
    document.documentElement.classList.remove('nav-open');
});
</script>

<template>
    <div id="nav-container" ref="navContainer" style="background: var(--bg-tertiary);">
        <nav class="nav container">
            <div class="nav-brand">
                <img src="/media/Logo.png" alt="Logo Kfz Meisterbetrieb Khaled" class="nav-logo">
            </div>

            <button
                class="nav-toggle"
                id="nav-toggle"
                type="button"
                :aria-label="menuOpen ? 'Navigation schließen' : 'Navigation öffnen'"
                :aria-expanded="menuOpen ? 'true' : 'false'"
                aria-controls="nav-menu"
                @click="toggleMenu"
            >
                <!-- Plain icon swap, no animation. -->
                <i class="fas" :class="menuOpen ? 'fa-xmark' : 'fa-bars'" aria-hidden="true"></i>
            </button>

            <ul id="nav-menu" class="nav-menu" :class="{ active: menuOpen }" :style="{ '--nav-menu-top': `${menuTop}px` }">
                <li v-for="link in links" :key="link.to">
                    <RouterLink :to="link.to" class="nav-link" @click="onLinkClick(link.to)">{{ link.label }}</RouterLink>
                </li>
                <li>
                    <RouterLink
                        :to="accountLink.to"
                        class="nav-link nav-link--account"
                        :title="accountLink.label"
                        @click="onLinkClick(accountLink.to)"
                    >
                        <i class="fas fa-circle-user" aria-hidden="true"></i>
                        <span class="nav-link__label">{{ accountLink.label }}</span>
                    </RouterLink>
                </li>
            </ul>
        </nav>
    </div>
</template>
