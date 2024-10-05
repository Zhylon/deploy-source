import '../css/app.css';
import { Toast } from 'bootstrap';
import './theme';

document.querySelectorAll('.toast').forEach((element) => Toast.getOrCreateInstance(element).show());

/**
 * Deployments may take a while, so prevent that a form is submitted twice.
 */
document.addEventListener('submit', (event) => {
    event.target.querySelectorAll('button[type=submit]').forEach((button) => {
        button.disabled = true;
    });
});

// The browser restores the page from its cache after the back button.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('button[type=submit]:disabled').forEach((button) => {
        button.disabled = false;
    });
});
