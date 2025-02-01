import { onBeforeUnmount, onMounted } from 'vue';

/**
 * Calls the function periodically while the page is visible. An interval of 0 seconds disables it.
 */
export function usePolling(callback, seconds) {
    let timer = null;

    onMounted(() => {
        if (seconds > 0) {
            timer = setInterval(() => document.hidden || callback(), seconds * 1000);
        }
    });
    onBeforeUnmount(() => clearInterval(timer));
}
