<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
    commits: { type: Array, required: true },
    page: { type: Number, required: true },
    url: { type: String, required: true },
    interval: { type: Number, default: 0 },
});

const commits = ref(props.commits);
const page = ref(props.page);
const loading = ref(false);
const failed = ref(false);
let timer = null;

const formatDate = (date) => new Date(date).toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' });

async function load(number) {
    loading.value = true;
    try {
        const response = await fetch(`${props.url}?page=${number}`, { headers: { Accept: 'application/json' } });
        if (!response.ok) {
            throw new Error(response.statusText);
        }
        commits.value = (await response.json()).data;
        page.value = number;
        failed.value = false;
    } catch {
        failed.value = true;
    } finally {
        loading.value = false;
    }
}

onMounted(() => {
    if (props.interval > 0) {
        timer = setInterval(() => load(page.value), props.interval * 1000);
    }
});
onBeforeUnmount(() => clearInterval(timer));
</script>

<template>
    <h2 class="h4 mb-3">Latest Commits</h2>

    <div v-if="failed" class="alert alert-warning">The commits could not be loaded.</div>
    <p v-if="commits.length === 0" class="text-body-secondary">There are no commits to show.</p>

    <ul class="list-group mb-3" :aria-busy="loading">
        <li v-for="commit in commits" :key="commit.sha" class="list-group-item d-flex justify-content-between align-items-start gap-3">
            <div class="text-break">
                <div class="fw-semibold">
                    <i v-if="commit.merge" class="bi bi-sign-merge-right text-success" title="Merge" aria-hidden="true"></i>
                    {{ commit.message }}
                </div>
                <small class="text-body-secondary">{{ commit.author }}, <time :datetime="commit.date">{{ formatDate(commit.date) }}</time></small>
            </div>
            <div class="text-end text-nowrap">
                <a :href="commit.url" target="_blank" rel="noopener noreferrer" class="font-monospace">{{ commit.sha.slice(0, 7) }}</a>
                <div v-if="commit.deployed"><span class="badge text-bg-success">deployed</span></div>
            </div>
        </li>
    </ul>

    <nav aria-label="Commits" class="d-flex justify-content-between">
        <button type="button" class="btn btn-sm btn-outline-secondary" :disabled="loading || page === 1" @click="load(page - 1)">Newer</button>
        <button type="button" class="btn btn-sm btn-outline-secondary" :disabled="loading || commits.length === 0" @click="load(page + 1)">Older</button>
    </nav>
</template>
