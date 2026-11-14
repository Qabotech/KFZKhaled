import { onMounted, onUnmounted, type Ref } from 'vue';

/**
 * Moves `element` vertically at `factor` × the scroll offset
 * (legacy/script.js hero parallax used 0.5).
 */
export function useParallax(element: Ref<HTMLElement | null>, factor = 0.5): void {
    function onScroll(): void {
        if (element.value) {
            element.value.style.transform = `translateY(${window.scrollY * factor}px)`;
        }
    }

    onMounted(() => window.addEventListener('scroll', onScroll));
    onUnmounted(() => window.removeEventListener('scroll', onScroll));
}
