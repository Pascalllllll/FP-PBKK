function namaIsian(kunci) {
    return kunci.slice(3).replace(/^./, (huruf) => huruf.toLowerCase());
}

function isiDialog(dialog, pembuka) {
    Object.entries(pembuka.dataset).forEach(([kunci, nilai]) => {
        if (!kunci.startsWith('isi') || kunci.length <= 3) {
            return;
        }

        dialog.querySelectorAll(`[data-isi="${namaIsian(kunci)}"]`).forEach((elemen) => {
            if (elemen.matches('input, textarea, select')) {
                elemen.value = nilai;
            } else if (elemen.matches('fieldset')) {
                elemen.querySelectorAll('input[type="radio"]').forEach((radio) => {
                    radio.checked = radio.value === nilai;
                    radio.dispatchEvent(new Event('change', { bubbles: true }));
                });
            } else {
                elemen.textContent = nilai;
            }
        });
    });

    if (pembuka.dataset.aksi) {
        dialog.querySelectorAll('form[data-aksi-dinamis]').forEach((formulir) => {
            formulir.action = pembuka.dataset.aksi;
        });
    }
}

document.addEventListener('click', (peristiwa) => {
    const pembuka = peristiwa.target.closest('[data-dialog-buka]');

    if (pembuka) {
        const dialog = document.getElementById(pembuka.dataset.dialogBuka);

        if (dialog instanceof HTMLDialogElement) {
            isiDialog(dialog, pembuka);
            dialog.showModal();
            dialog.querySelector('[autofocus], input:not([type="hidden"]):not([disabled]), textarea, select')?.focus();
        }

        return;
    }

    const penutup = peristiwa.target.closest('[data-dialog-tutup]');

    if (penutup) {
        const dialog = penutup.closest('dialog');
        dialog?.querySelectorAll('form').forEach((formulir) => formulir.reset());
        dialog?.close();
        return;
    }

    if (peristiwa.target instanceof HTMLDialogElement && peristiwa.target.open) {
        const kotak = peristiwa.target.getBoundingClientRect();
        const diDalam =
            peristiwa.clientX >= kotak.left &&
            peristiwa.clientX <= kotak.right &&
            peristiwa.clientY >= kotak.top &&
            peristiwa.clientY <= kotak.bottom;

        if (!diDalam) {
            peristiwa.target.close();
        }
    }
});

document.querySelectorAll('dialog[data-buka-otomatis]').forEach((dialog) => {
    dialog.showModal();
    dialog.querySelector('[aria-invalid="true"]')?.focus();
});
