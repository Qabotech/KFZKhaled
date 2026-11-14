<script setup lang="ts">
import SiteNav from './components/SiteNav.vue';
import SiteFooter from './components/SiteFooter.vue';
</script>

<template>
    <SiteNav />
    <RouterView />
    <SiteFooter />
</template>
