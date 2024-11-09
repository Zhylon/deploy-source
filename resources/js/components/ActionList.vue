<script setup>
import { ref, watch } from 'vue';
import ConfirmDialog from './ConfirmDialog.vue';

const props = defineProps({
    actions: { type: Array, required: true },
    selected: { type: String, default: null },
    defaultView: { type: String, default: 'cards' },
    url: { type: String, required: true },
    token: { type: String, required: true },
});

const views = { cards: 'grid', list: 'list-ul', compact: 'menu-button-wide' };
const saved = localStorage.getItem('action-view') ?? props.defaultView;
const view = ref(saved in views ? saved : 'cards');
const environment = ref(props.actions.some((action) => action.key === props.selected) ? props.selected : '');

const dialog = ref(null);
const pending = ref(null);
let confirmed = false;

/**
 * Critical actions are submitted again after the user has confirmed the dialog.
 */
function submit(event) {
    const key = event.submitter?.name === 'environment' ? event.submitter.value : environment.value;
    const action = props.actions.find((item) => item.key === key);

    if (action?.critical && !confirmed) {
        event.preventDefault();
        pending.value = { action, form: event.target, submitter: event.submitter };
        dialog.value.show();
    }
}

function confirm() {
    confirmed = true;
    pending.value.form.requestSubmit(pending.value.submitter);
    confirmed = false;
}

watch(view, (value) => localStorage.setItem('action-view', value));
</script>

<template>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4 mb-0">Actions</h2>
        <div class="btn-group btn-group-sm" role="group" aria-label="View">
            <button
                v-for="(icon, name) in views" :key="name" type="button" class="btn btn-outline-secondary"
                :class="{ active: view === name }" :aria-pressed="view === name" :title="name" @click="view = name"
            >
                <i class="bi" :class="`bi-${icon}`" aria-hidden="true"></i><span class="visually-hidden">{{ name }}</span>
            </button>
        </div>
    </div>

    <p v-if="actions.length === 0" class="text-body-secondary">There is no action configured.</p>

    <form v-else method="post" :action="url" @submit="submit">
        <input type="hidden" name="_token" :value="token">

        <div v-if="view === 'cards'" class="row row-cols-1 row-cols-sm-2 g-3">
            <div v-for="action in actions" :key="action.key" class="col">
                <div class="card h-100" :class="{ 'border-primary': action.key === environment }">
                    <div class="card-body d-flex flex-column">
                        <h3 class="card-title h5">{{ action.label }}</h3>
                        <p class="card-text text-body-secondary flex-grow-1">{{ action.description }}</p>
                        <button type="submit" name="environment" :value="action.key" class="btn" :class="action.critical ? 'btn-danger' : 'btn-primary'">
                            <i class="bi bi-rocket-takeoff" aria-hidden="true"></i> Deploy
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <ul v-else-if="view === 'list'" class="list-group">
            <li v-for="action in actions" :key="action.key" class="list-group-item d-flex justify-content-between align-items-center gap-3">
                <div>
                    <div class="fw-semibold">{{ action.label }}</div>
                    <small class="text-body-secondary">{{ action.description }}</small>
                </div>
                <button type="submit" name="environment" :value="action.key" class="btn btn-sm" :class="action.critical ? 'btn-danger' : 'btn-primary'">Deploy</button>
            </li>
        </ul>

        <div v-else class="input-group">
            <select v-model="environment" name="environment" class="form-select" aria-label="Environment" required>
                <option value="" disabled>Select Environment</option>
                <option v-for="action in actions" :key="action.key" :value="action.key">{{ action.label }}</option>
            </select>
            <button type="submit" class="btn btn-primary">Deploy</button>
        </div>
    </form>

    <ConfirmDialog ref="dialog" :title="`Deploy ${pending?.action.label}?`" button="Deploy" @confirm="confirm">
        This action is critical. Do you really want to execute <strong>{{ pending?.action.label }}</strong>?
    </ConfirmDialog>
</template>
