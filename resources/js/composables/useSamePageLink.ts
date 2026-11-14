import { useRoute } from 'vue-router';

/**
 * Vue Router ignores a click on a link to the location you are already on.
 * The legacy site reloaded the page or re-scrolled to the anchor in that case,
 * so we scroll to the target (or the top) ourselves.
 */
export function useSamePageLink() {
    const route = useRoute();

    return function scrollIfCurrent(to: string): void {
        if (route.fullPath !== to) {
            return;
        }

        const hashIndex = to.indexOf('#');
        const target = hashIndex >= 0 ? document.querySelector(to.slice(hashIndex)) : null;

        if (target) {
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } else {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    };
}
