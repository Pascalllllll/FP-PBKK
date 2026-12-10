function adalahTeks(elemen) {
    return elemen.matches('input[type="search"], input[type="text"]');
}

function siapkan(formulir) {
    let pengendali = null;
    let jeda = 0;
    const galat = document.querySelector(`[data-saring-galat="${formulir.id}"]`);
    const penanda = document.querySelector(`[data-saring-memuat="${formulir.id}"]`);
    const status = document.querySelector(`[data-saring-status="${formulir.id}"]`);

    async function muat() {
        const alamat = new URL(formulir.getAttribute('action') || location.href, location.href);
        const parameter = new URLSearchParams();

        new FormData(formulir).forEach((nilai, kunci) => {
            if (String(nilai).trim() !== '') {
                parameter.append(kunci, nilai);
            }
        });

        alamat.search = parameter.toString();
        pengendali?.abort();
        const pengendaliIni = new AbortController();
        pengendali = pengendaliIni;

        const wilayah = Array.from(document.querySelectorAll('[data-wilayah]'));
        wilayah.forEach((elemen) => elemen.setAttribute('aria-busy', 'true'));

        if (galat) {
            galat.hidden = true;
        }

        if (penanda) {
            penanda.hidden = false;
        }

        try {
            const respons = await fetch(alamat, {
                signal: pengendaliIni.signal,
                headers: { Accept: 'text/html', 'X-Saring': '1' },
            });

            if (!respons.ok) {
                throw new Error(String(respons.status));
            }

            const dokumen = new DOMParser().parseFromString(await respons.text(), 'text/html');

            wilayah.forEach((elemen) => {
                const pengganti = dokumen.querySelector(`[data-wilayah="${elemen.dataset.wilayah}"]`);

                if (pengganti) {
                    elemen.replaceWith(document.importNode(pengganti, true));
                } else {
                    elemen.removeAttribute('aria-busy');
                }
            });

            history.replaceState(history.state, '', alamat);
            document.title = dokumen.title || document.title;

            if (status) {
                status.textContent = dokumen.querySelector('[data-ringkasan]')?.dataset.ringkasan ?? '';
            }
        } catch (kesalahan) {
            if (kesalahan.name === 'AbortError') {
                return;
            }

            wilayah.forEach((elemen) => elemen.removeAttribute('aria-busy'));

            if (galat) {
                galat.hidden = false;
            }
        } finally {
            if (penanda && pengendali === pengendaliIni) {
                penanda.hidden = true;
            }
        }
    }

    document.addEventListener('input', (peristiwa) => {
        if (peristiwa.target.form !== formulir || !adalahTeks(peristiwa.target)) {
            return;
        }

        clearTimeout(jeda);
        jeda = setTimeout(muat, 280);
    });

    document.addEventListener('change', (peristiwa) => {
        if (peristiwa.target.form !== formulir || adalahTeks(peristiwa.target)) {
            return;
        }

        clearTimeout(jeda);
        muat();
    });

    formulir.addEventListener('submit', (peristiwa) => {
        if (peristiwa.defaultPrevented) {
            return;
        }

        peristiwa.preventDefault();
        clearTimeout(jeda);
        muat();
    });

    formulir.addEventListener('reset', () => {
        setTimeout(muat);
    });
}

document.querySelectorAll('form[data-saring]').forEach(siapkan);
