<script setup>
import { ref } from 'vue';
import { usePolling } from '../usePolling';

const props = defineProps({
    entries: { type: Array, required: true },
    url: { type: String, required: true },
    interval: { type: Number, default: 0 },
});

const entries = ref(props.entries);
const formatDate = (date) => new Date(date).toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'medium' });

usePolling(async () => {
    try {
        const response = await fetch(props.url, { headers: { Accept: 'application/json' } });
        if (response.ok) {
            entries.value = (await response.json()).data;
        }
    } catch {
        // The next request may succeed again.
    }
}, props.interval);
</script>

<template>
    <h2 class="h4 mb-3">Recent activity</h2>
    <p v-if="entries.length === 0" class="text-body-secondary">Nothing happened yet.</p>
    <ul v-else class="list-group">
        <li v-for="entry in entries" :key="entry.id" class="list-group-item d-flex flex-wrap justify-content-between gap-2">
            <span class="text-break"><i class="bi bi-circle-fill small me-1" :class="`text-${entry.color}`" aria-hidden="true"></i> <a v-if="entry.url" :href="entry.url">{{ entry.message }}</a><template v-else>{{ entry.message }}</template></span>
            <small class="text-body-secondary"><span v-if="entry.user">{{ entry.user }}, </span><time :datetime="entry.date">{{ formatDate(entry.date) }}</time></small>
        </li>
    </ul>
</template>
