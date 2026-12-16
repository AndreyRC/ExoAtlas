import { onBeforeUnmount, onMounted, ref, type Ref } from 'vue';

/** True when the user asked the system to reduce motion. */
export function useReducedMotion(): Ref<boolean> {
    const reduced = ref(false);
    let query: MediaQueryList | undefined;
    const update = (): void => {
        reduced.value = query?.matches ?? false;
    };

    onMounted(() => {
        query = window.matchMedia('(prefers-reduced-motion: reduce)');
        update();
        query.addEventListener('change', update);
    });

    onBeforeUnmount(() => query?.removeEventListener('change', update));

    return reduced;
}
