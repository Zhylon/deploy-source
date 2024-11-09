<script setup>
import { Modal } from 'bootstrap';
import { onBeforeUnmount, onMounted, ref } from 'vue';

defineProps({
    title: { type: String, required: true },
    button: { type: String, required: true },
});
const emit = defineEmits(['confirm']);

const element = ref(null);
let modal = null;

onMounted(() => {
    modal = new Modal(element.value);
});
onBeforeUnmount(() => modal.dispose());

function confirm() {
    modal.hide();
    emit('confirm');
}

defineExpose({ show: () => modal.show() });
</script>

<template>
    <div ref="element" class="modal fade" tabindex="-1" aria-labelledby="confirm-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 id="confirm-title" class="modal-title h5">{{ title }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body"><slot /></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" @click="confirm">{{ button }}</button>
                </div>
            </div>
        </div>
    </div>
</template>
