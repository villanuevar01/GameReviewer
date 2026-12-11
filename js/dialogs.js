document.addEventListener('click', function (event) {
    const openButton = event.target.closest('[data-dialog-open]');

    if (openButton) {
        const dialog = document.getElementById(
            openButton.dataset.dialogOpen
        );

        if (dialog instanceof HTMLDialogElement) {
            dialog.showModal();
        }
    }

    const closeButton = event.target.closest('[data-dialog-close]');

    if (closeButton) {
        closeButton.closest('dialog')?.close();
    }
});

document.addEventListener('submit', function (event) {
    const message = event.target.dataset.confirm;

    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});