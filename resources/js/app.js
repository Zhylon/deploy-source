import '../css/app.css';
import { Toast } from 'bootstrap';
import { createApp } from 'vue';
import './forms';
import './theme';
import ActionList from './components/ActionList.vue';
import ActivityLog from './components/ActivityLog.vue';
import CommitList from './components/CommitList.vue';
import ConfirmForms from './components/ConfirmForms.vue';
import ExecutionOutput from './components/ExecutionOutput.vue';

document.querySelectorAll('.toast').forEach((element) => Toast.getOrCreateInstance(element).show());

const components = { ActionList, ActivityLog, CommitList, ExecutionOutput };

// <x-vue name="ActionList" :props="[...]" /> renders the placeholder of a component.
document.querySelectorAll('[data-vue]').forEach((element) => {
    createApp(components[element.dataset.vue], JSON.parse(element.dataset.props)).mount(element);
});

// Ask before forms with the attribute "data-confirm" are submitted.
if (document.querySelector('form[data-confirm]')) {
    createApp(ConfirmForms).mount(document.body.appendChild(document.createElement('div')));
}
