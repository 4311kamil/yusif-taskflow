document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!(form instanceof HTMLFormElement)) {
        return;
    }
    var message = form.getAttribute('data-confirm');
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

document.addEventListener('change', function (event) {
    var el = event.target;
    if (!(el instanceof HTMLSelectElement)) {
        return;
    }
    if (el.hasAttribute('data-autosubmit') && el.form) {
        el.form.submit();
    }
});
