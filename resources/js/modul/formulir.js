function pesanUntuk(elemen) {
    const keadaan = elemen.validity;

    if (keadaan.valueMissing) {
        if (elemen.type === 'radio' || elemen.type === 'checkbox' || elemen.tagName === 'SELECT') {
            return 'Pilih salah satu.';
        }

        return 'Wajib diisi.';
    }

    if (keadaan.typeMismatch) {
        return elemen.type === 'email' ? 'Format email belum benar, contoh: nama@contoh.id.' : 'Format belum benar.';
    }

    if (keadaan.badInput) {
        return elemen.type === 'date' ? 'Tanggal belum lengkap.' : 'Isi dengan angka.';
    }

    if (keadaan.rangeUnderflow) {
        return elemen.dataset.pesanMin ?? `Minimal ${elemen.min}.`;
    }

    if (keadaan.rangeOverflow) {
        return elemen.dataset.pesanMaks ?? `Maksimal ${elemen.max}.`;
    }

    if (keadaan.stepMismatch) {
        return 'Isi dengan angka bulat.';
    }

    if (keadaan.tooShort) {
        return `Minimal ${elemen.minLength} karakter.`;
    }

    if (keadaan.tooLong) {
        return `Maksimal ${elemen.maxLength} karakter.`;
    }

    if (keadaan.patternMismatch) {
        return elemen.dataset.pesanPola ?? 'Format belum sesuai.';
    }

    return elemen.validationMessage;
}

function wadahGalat(elemen) {
    const kunci = elemen.type === 'radio' ? elemen.name : elemen.id || elemen.name;
    const pemilih = `[data-galat-untuk="${kunci}"]`;

    return elemen.form?.querySelector(pemilih) ?? document.querySelector(pemilih);
}

function tandai(elemen, pesan) {
    if (pesan) {
        elemen.setAttribute('aria-invalid', 'true');
    } else {
        elemen.removeAttribute('aria-invalid');
    }

    const wadah = wadahGalat(elemen);

    if (wadah) {
        wadah.textContent = pesan;
        wadah.hidden = !pesan;
    }
}

function periksaRentang(formulir) {
    formulir.querySelectorAll('[data-tidak-sebelum]').forEach((elemen) => {
        const acuan = document.getElementById(elemen.dataset.tidakSebelum);
        const salah = acuan && acuan.value && elemen.value && elemen.value < acuan.value;
        elemen.setCustomValidity(salah ? elemen.dataset.pesanRentang ?? 'Tanggal ini harus setelah tanggal awal.' : '');
    });
}

function perbaruiWajib(formulir) {
    formulir.querySelectorAll('[data-wajib-jika]').forEach((elemen) => {
        const [nama, nilai] = elemen.dataset.wajibJika.split(':');
        const terpilih = formulir.querySelector(`[name="${nama}"]:checked`)?.value;
        const wajib = terpilih === nilai;
        elemen.required = wajib;

        document.querySelectorAll(`[data-tanda-wajib="${elemen.id}"]`).forEach((tanda) => {
            tanda.dataset.aktif = String(wajib);
        });

        if (!wajib && elemen.getAttribute('aria-invalid') === 'true') {
            tandai(elemen, '');
        }
    });
}

function pulihkanTombol(formulir) {
    delete formulir.dataset.terkirim;
    delete formulir.dataset.dikonfirmasi;

    formulir.querySelectorAll('[data-memuat][aria-busy="true"]').forEach((tombol) => {
        tombol.removeAttribute('aria-busy');
        const label = tombol.querySelector('[data-label]') ?? tombol;

        if (tombol.dataset.labelAsli) {
            label.textContent = tombol.dataset.labelAsli;
        }
    });
}

document.addEventListener(
    'submit',
    (peristiwa) => {
        const formulir = peristiwa.target;

        if (!(formulir instanceof HTMLFormElement) || formulir.method === 'dialog') {
            return;
        }

        if (formulir.dataset.terkirim !== undefined) {
            peristiwa.preventDefault();
            return;
        }

        if (formulir.hasAttribute('data-periksa')) {
            periksaRentang(formulir);
            let pertama = null;

            Array.from(formulir.elements).forEach((elemen) => {
                if (!elemen.willValidate) {
                    return;
                }

                const pesan = elemen.checkValidity() ? '' : pesanUntuk(elemen);
                tandai(elemen, pesan);
                pertama ??= pesan ? elemen : null;
            });

            if (pertama) {
                peristiwa.preventDefault();
                pertama.focus();
                return;
            }
        }

        const konfirmasi = document.getElementById(formulir.dataset.konfirmasi ?? '');

        if (konfirmasi instanceof HTMLDialogElement && formulir.dataset.dikonfirmasi === undefined) {
            peristiwa.preventDefault();
            konfirmasi.querySelectorAll('[data-nilai-dari]').forEach((elemen) => {
                elemen.textContent = formulir.elements.namedItem(elemen.dataset.nilaiDari)?.value ?? '';
            });
            konfirmasi.showModal();
            return;
        }

        const tombol = peristiwa.submitter;

        if (tombol?.dataset.memuat && !formulir.hasAttribute('data-saring')) {
            formulir.dataset.terkirim = '';
            const label = tombol.querySelector('[data-label]') ?? tombol;
            tombol.dataset.labelAsli = label.textContent;
            tombol.setAttribute('aria-busy', 'true');
            label.textContent = tombol.dataset.memuat;
        }
    },
    true,
);

function bersihkanSaatValid(peristiwa) {
    const elemen = peristiwa.target;

    if (elemen.form && elemen.hasAttribute?.('data-tidak-sebelum')) {
        periksaRentang(elemen.form);
    }

    if (elemen.getAttribute?.('aria-invalid') === 'true' && elemen.checkValidity()) {
        if (elemen.type === 'radio') {
            elemen.form?.querySelectorAll(`[name="${elemen.name}"]`).forEach((radio) => tandai(radio, ''));
        } else {
            tandai(elemen, '');
        }
    }
}

document.addEventListener('input', bersihkanSaatValid);

document.addEventListener('reset', (peristiwa) => {
    const formulir = peristiwa.target;

    if (!(formulir instanceof HTMLFormElement)) {
        return;
    }

    setTimeout(() => {
        Array.from(formulir.elements).forEach((elemen) => {
            elemen.setCustomValidity?.('');

            if (elemen.getAttribute('aria-invalid') === 'true') {
                tandai(elemen, '');
            }
        });
        perbaruiWajib(formulir);
        pulihkanTombol(formulir);
    });
});

document.addEventListener('focusin', (peristiwa) => {
    if (peristiwa.target.matches?.('input[data-pilih-isi]')) {
        peristiwa.target.select();
    }
});

document.addEventListener('change', (peristiwa) => {
    bersihkanSaatValid(peristiwa);

    if (peristiwa.target.type === 'radio' && peristiwa.target.form) {
        perbaruiWajib(peristiwa.target.form);
    }
});

document.addEventListener('click', (peristiwa) => {
    const lanjut = peristiwa.target.closest('[data-konfirmasi-lanjut]');

    if (lanjut) {
        const formulir = document.getElementById(lanjut.dataset.konfirmasiLanjut);

        if (formulir instanceof HTMLFormElement) {
            formulir.dataset.dikonfirmasi = '';
            lanjut.closest('dialog')?.close();
            formulir.requestSubmit(formulir.querySelector('button[type="submit"]'));
        }

        return;
    }

    const tombol = peristiwa.target.closest('[data-tampil-sandi]');

    if (!tombol) {
        return;
    }

    const masukan = document.getElementById(tombol.dataset.tampilSandi);

    if (!masukan) {
        return;
    }

    const tampil = masukan.type === 'password';
    masukan.type = tampil ? 'text' : 'password';
    tombol.setAttribute('aria-pressed', String(tampil));
    tombol.setAttribute('aria-label', tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    tombol.querySelector('[data-ikon-tampil]')?.toggleAttribute('hidden', tampil);
    tombol.querySelector('[data-ikon-sembunyi]')?.toggleAttribute('hidden', !tampil);
});

document.querySelectorAll('form').forEach(perbaruiWajib);

addEventListener('pageshow', (peristiwa) => {
    if (peristiwa.persisted) {
        document.querySelectorAll('form').forEach(pulihkanTombol);
    }
});
