import { onMounted, onUnmounted, type Ref } from 'vue';

/**
 * Adds the `fade-in-up` class (style.css) to matching elements inside `root`
 * when they scroll into view. Same observer options as legacy/script.js.
 */
export function useFadeInOnScroll(root: Ref<HTMLElement | null>, selector: string): void {
    let observer: IntersectionObserver | null = null;

    onMounted(() => {
        if (!root.value) {
            return;
        }

        observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('fade-in-up');
                    }
                });
            },
            { threshold: 0.1, rootMargin: '0px 0px -50px 0px' },
        );

        root.value.querySelectorAll(selector).forEach((element) => observer?.observe(element));
    });

    onUnmounted(() => {
        observer?.disconnect();
        observer = null;
    });
}
