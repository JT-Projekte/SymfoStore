/*
 * Back-office behaviour without inline event handlers (CSP):
 * <form data-confirm="Really?"> asks before submitting.
 */
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form instanceof HTMLFormElement && form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
        event.stopImmediatePropagation();
    }
}, true);
