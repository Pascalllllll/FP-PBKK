let wadah = null;
let jeda = 0;

export function umumkan(pesan) {
    wadah ??= document.querySelector('[data-umumkan]');

    if (!wadah) {
        return;
    }

    wadah.textContent = pesan;
    wadah.dataset.tampil = '';
    clearTimeout(jeda);
    jeda = setTimeout(() => {
        delete wadah.dataset.tampil;
    }, 2600);
}
