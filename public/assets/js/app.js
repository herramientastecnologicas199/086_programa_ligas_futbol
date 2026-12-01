document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    const message = form.getAttribute('data-confirm');
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

const syncNav = () => {
    const open = document.body.classList.contains('nav-open');
    document.querySelectorAll('.nav-backdrop').forEach((el) => {
        if (open) el.removeAttribute('hidden');
        else el.setAttribute('hidden', '');
    });
};

document.querySelectorAll('[data-nav-toggle]').forEach((el) => {
    el.addEventListener('click', () => {
        document.body.classList.toggle('nav-open');
        syncNav();
    });
});

document.querySelectorAll('[data-auto-submit]').forEach((element) => {
    element.addEventListener('change', () => {
        if (element.form) element.form.submit();
    });
});
