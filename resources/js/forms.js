/**
 * Deployments may take a while, so prevent that a form is submitted twice.
 */
document.addEventListener('submit', (event) => {
    if (event.defaultPrevented) {
        return;
    }

    // A disabled button is not part of the submitted data, so wait until the data was collected.
    setTimeout(() => {
        event.target.querySelectorAll('button[type=submit]').forEach((button) => {
            button.disabled = true;
        });
    });
});

// The browser restores the page from its cache after the back button.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('button[type=submit]:disabled').forEach((button) => {
        button.disabled = false;
    });
});
