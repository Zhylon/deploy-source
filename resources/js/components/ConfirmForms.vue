<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import ConfirmDialog from './ConfirmDialog.vue';

const dialog = ref(null);
const form = ref(null);
let confirmed = false;

function submit(event) {
    if (event.target.dataset.confirm && !confirmed) {
        event.preventDefault();
        form.value = event.target;
        dialog.value.show();
    }
}

function confirm() {
    confirmed = true;
    form.value.requestSubmit();
    confirmed = false;
}

// Run before the listener that disables the buttons of submitted forms.
onMounted(() => document.addEventListener('submit', submit, true));
onBeforeUnmount(() => document.removeEventListener('submit', submit, true));
</script>

<template>
    <ConfirmDialog ref="dialog" title="Are you sure?" button="Continue" @confirm="confirm">{{ form?.dataset.confirm }}</ConfirmDialog>
</template>
