import { umumkan } from './umumkan';

function alihSeri(tombol) {
    const grafik = tombol.closest('[data-grafik]');
    const seri = tombol.dataset.seriTombol;
    const tampil = tombol.getAttribute('aria-pressed') === 'true';
    const lainTampil = Array.from(grafik.querySelectorAll('[data-seri-tombol]')).some(
        (lain) => lain !== tombol && lain.getAttribute('aria-pressed') === 'true',
    );

    if (tampil && !lainTampil) {
        umumkan('Minimal satu seri tetap ditampilkan.');
        return;
    }

    tombol.setAttribute('aria-pressed', String(!tampil));
    grafik.toggleAttribute(`data-sembunyi-${seri}`, tampil);
}

document.addEventListener('click', (peristiwa) => {
    const sasaran = peristiwa.target;
    const tombolTutup = sasaran.closest('[data-tutup-pemberitahuan]');

    if (tombolTutup) {
        tombolTutup.closest('[data-pemberitahuan]')?.remove();
        document.getElementById('konten')?.focus();
        return;
    }

    const tombolSeri = sasaran.closest('[data-seri-tombol]');

    if (tombolSeri) {
        alihSeri(tombolSeri);
    }
});

document.addEventListener('keydown', (peristiwa) => {
    const slot = peristiwa.target.closest?.('[data-slot]');
    const arah = { ArrowLeft: -1, ArrowRight: 1, Home: -Infinity, End: Infinity }[peristiwa.key];

    if (!slot || arah === undefined) {
        return;
    }

    const semua = Array.from(slot.parentElement.querySelectorAll(':scope > [data-slot]'));
    const tujuan = semua[Math.max(0, Math.min(semua.length - 1, semua.indexOf(slot) + arah))];

    peristiwa.preventDefault();
    semua.forEach((lain) => {
        lain.tabIndex = lain === tujuan ? 0 : -1;
    });
    tujuan.focus();
});

document.addEventListener('keydown', (peristiwa) => {
    if (peristiwa.key !== '/' || peristiwa.ctrlKey || peristiwa.metaKey || peristiwa.altKey) {
        return;
    }

    const aktif = document.activeElement;

    if (aktif && (aktif.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(aktif.tagName))) {
        return;
    }

    const cari = document.querySelector('[data-pintasan-cari]');

    if (!cari || document.querySelector('dialog[open]')) {
        return;
    }

    peristiwa.preventDefault();
    cari.focus();
    cari.select();
});
