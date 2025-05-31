<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
    initial: { type: Object, required: true },
    url: { type: String, required: true },
});

const state = ref(props.initial);
const output = ref(props.initial.output);
const element = ref(null);
let timer = null;

async function load() {
    try {
        const response = await fetch(`${props.url}?offset=${state.value.offset}`, { headers: { Accept: 'application/json' } });
        if (response.ok) {
            // Only follow the output if the user did not scroll up.
            const { scrollHeight, scrollTop, clientHeight } = element.value;
            const follow = scrollHeight - scrollTop - clientHeight < 20;

            state.value = await response.json();
            output.value += state.value.output;
            await nextTick();
            if (follow) {
                element.value.scrollTop = element.value.scrollHeight;
            }
        }
    } catch {
        // The next request may succeed again.
    }

    schedule();
}

function schedule() {
    if (!state.value.finished) {
        timer = setTimeout(load, 1000);
    }
}

onMounted(() => {
    element.value.scrollTop = element.value.scrollHeight;
    schedule();
});
onBeforeUnmount(() => clearTimeout(timer));
</script>

<template>
    <div class="d-flex align-items-center gap-2 mb-3">
        <h2 class="h4 mb-0">Output</h2>
        <span class="badge" :class="`text-bg-${state.color}`">{{ state.status }}</span>
        <span v-if="!state.finished" class="spinner-border spinner-border-sm" role="status"><span class="visually-hidden">Running</span></span>
    </div>
    <pre ref="element" class="execution-output bg-body-tertiary border rounded p-3" tabindex="0">{{ output || 'There is no output.' }}</pre>
</template>
