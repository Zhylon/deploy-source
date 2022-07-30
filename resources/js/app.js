/**
 * Deployments may take a while, so prevent that a form is submitted twice.
 */
document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', () => {
        form.querySelectorAll('button[type=submit]').forEach((button) => {
            button.disabled = true;
        });
    });
});
