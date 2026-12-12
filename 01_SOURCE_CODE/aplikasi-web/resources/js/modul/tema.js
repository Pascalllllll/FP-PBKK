const KUNCI = 'rp-tema';
const akar = document.documentElement;
const mediaGelap = matchMedia('(prefers-color-scheme: dark)');
const mediaGerak = matchMedia('(prefers-reduced-motion: reduce)');

function bacaPilihan() {
    try {
        return localStorage.getItem(KUNCI) ?? 'sistem';
    } catch {
        return 'sistem';
    }
}

function simpanPilihan(pilihan) {
    try {
        localStorage.setItem(KUNCI, pilihan);
    } catch {
        return;
    }
}

function temaDari(pilihan) {
    if (pilihan === 'terang' || pilihan === 'gelap') {
        return pilihan;
    }

    return mediaGelap.matches ? 'gelap' : 'terang';
}

function sinkronkan() {
    const aktif = akar.dataset.theme;

    document.querySelectorAll('[data-tema-pilih]').forEach((tombol) => {
        tombol.setAttribute('aria-pressed', String(tombol.dataset.temaPilih === aktif));
    });

    document.querySelectorAll('[data-tema-ganti]').forEach((tombol) => {
        tombol.setAttribute('aria-pressed', String(aktif === 'gelap'));
    });
}

function terapkan(pilihan, asal = null) {
    const tujuan = temaDari(pilihan);

    if (akar.dataset.theme === tujuan) {
        sinkronkan();
        return;
    }

    const ganti = () => {
        akar.dataset.theme = tujuan;
        sinkronkan();
    };

    if (!document.startViewTransition || mediaGerak.matches || document.visibilityState !== 'visible') {
        ganti();
        return;
    }

    const kotak = asal?.getBoundingClientRect();
    const x = kotak ? kotak.left + kotak.width / 2 : innerWidth / 2;
    const y = kotak ? kotak.top + kotak.height / 2 : 0;
    const jari = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));

    akar.dataset.transisi = 'tema';
    const transisi = document.startViewTransition(ganti);

    transisi.ready
        .then(() => {
            akar.animate(
                { clipPath: [`circle(0px at ${x}px ${y}px)`, `circle(${jari}px at ${x}px ${y}px)`] },
                { duration: 460, easing: 'cubic-bezier(0.2, 0.7, 0.2, 1)', pseudoElement: '::view-transition-new(root)' },
            );
        })
        .catch(() => {});

    transisi.finished.catch(() => {}).finally(() => {
        delete akar.dataset.transisi;
    });
}

document.addEventListener('click', (peristiwa) => {
    const tombol = peristiwa.target.closest('[data-tema-pilih], [data-tema-ganti]');

    if (!tombol) {
        return;
    }

    const pilihan = tombol.dataset.temaPilih ?? (akar.dataset.theme === 'gelap' ? 'terang' : 'gelap');

    simpanPilihan(pilihan);
    terapkan(pilihan, tombol);
});

mediaGelap.addEventListener('change', () => {
    if (bacaPilihan() === 'sistem') {
        terapkan('sistem');
    }
});

addEventListener('storage', (peristiwa) => {
    if (peristiwa.key === KUNCI) {
        terapkan(peristiwa.newValue ?? 'sistem');
    }
});

addEventListener('pageshow', () => {
    akar.dataset.theme = temaDari(bacaPilihan());
    sinkronkan();
});

sinkronkan();
