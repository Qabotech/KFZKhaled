<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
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

// Burger icon → "X" (same inline transforms as legacy/script.js).
const spanStyles = computed(() =>
    menuOpen.value
        ? [
              { transform: 'rotate(45deg) translate(5px, 5px)' },
              { opacity: '0' },
              { transform: 'rotate(-45deg) translate(7px, -6px)' },
          ]
        : [{ transform: 'none' }, { opacity: '1' }, { transform: 'none' }],
);

function toggleMenu(): void {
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

onMounted(() => document.addEventListener('keydown', onKeydown));
onUnmounted(() => document.removeEventListener('keydown', onKeydown));
</script>

<template>
    <div id="nav-container" style="background: var(--bg-tertiary);">
        <nav class="nav container">
            <div class="nav-brand">
                <img src="/media/Logo.png" alt="Logo Kfz Meisterbetrieb Khaled" class="nav-logo">
            </div>

            <button
                class="nav-toggle"
                id="nav-toggle"
                type="button"
                aria-label="Navigation öffnen"
                :aria-expanded="menuOpen ? 'true' : 'false'"
                @click="toggleMenu"
            >
                <span :style="spanStyles[0]"></span>
                <span :style="spanStyles[1]"></span>
                <span :style="spanStyles[2]"></span>
            </button>

            <ul class="nav-menu" :class="{ active: menuOpen }">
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
