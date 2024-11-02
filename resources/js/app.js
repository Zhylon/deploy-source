import '../css/app.css';
import { Toast } from 'bootstrap';
import { createApp } from 'vue';
import './forms';
import './theme';
import ActionList from './components/ActionList.vue';
import CommitList from './components/CommitList.vue';

document.querySelectorAll('.toast').forEach((element) => Toast.getOrCreateInstance(element).show());

const components = { ActionList, CommitList };

// <x-vue name="ActionList" :props="[...]" /> renders the placeholder of a component.
document.querySelectorAll('[data-vue]').forEach((element) => {
    createApp(components[element.dataset.vue], JSON.parse(element.dataset.props)).mount(element);
});
