import '../css/app.css';
import { Toast } from 'bootstrap';
import { createApp } from 'vue';
import './theme';
import ActivityLog from './components/ActivityLog.vue';
import CommitList from './components/CommitList.vue';

document.querySelectorAll('.toast').forEach((element) => Toast.getOrCreateInstance(element).show());

const components = { ActivityLog, CommitList };

// <x-vue name="CommitList" :props="[...]" /> renders the placeholder of a component.
document.querySelectorAll('[data-vue]').forEach((element) => {
    createApp(components[element.dataset.vue], JSON.parse(element.dataset.props)).mount(element);
});
