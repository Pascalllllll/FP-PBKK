const sidebar = document.querySelector('[data-sidebar]');
const tirai = document.querySelector('[data-sidebar-tirai]');
const pembuka = document.querySelector('[data-sidebar-buka]');
const layarLebar = matchMedia('(min-width: 64rem)');

function sidebarTerbuka() {
    return sidebar?.hasAttribute('data-terbuka') ?? false;
}

function aturInert() {
    if (!sidebar) {
        return;
    }

    sidebar.inert = !layarLebar.matches && !sidebarTerbuka();
}

function bukaSidebar() {
    sidebar.setAttribute('data-terbuka', '');
    tirai.hidden = false;
    pembuka.setAttribute('aria-expanded', 'true');
    document.documentElement.style.overflow = 'hidden';
    aturInert();
    sidebar.querySelector('[aria-current="page"], a, button')?.focus();
}

function tutupSidebar(kembalikanFokus = true) {
    sidebar.removeAttribute('data-terbuka');
    tirai.hidden = true;
    pembuka.setAttribute('aria-expanded', 'false');
    document.documentElement.style.overflow = '';
    aturInert();

    if (kembalikanFokus) {
        pembuka.focus();
    }
}

if (sidebar && tirai && pembuka) {
    aturInert();

    pembuka.addEventListener('click', bukaSidebar);
    tirai.addEventListener('click', () => tutupSidebar());

    sidebar.querySelectorAll('[data-sidebar-tutup]').forEach((tombol) => {
        tombol.addEventListener('click', () => tutupSidebar());
    });

    document.addEventListener('keydown', (peristiwa) => {
        if (peristiwa.key === 'Escape' && sidebarTerbuka()) {
            tutupSidebar();
        }
    });

    layarLebar.addEventListener('change', () => {
        if (layarLebar.matches && sidebarTerbuka()) {
            tutupSidebar(false);
        }

        aturInert();
    });
}

document.querySelectorAll('[data-lipat-tombol]').forEach((tombol) => {
    const sasaran = document.getElementById(tombol.getAttribute('aria-controls'));

    if (!sasaran) {
        return;
    }

    tombol.addEventListener('click', () => {
        const terbuka = tombol.getAttribute('aria-expanded') === 'true';
        tombol.setAttribute('aria-expanded', String(!terbuka));
        sasaran.toggleAttribute('data-terbuka', !terbuka);
    });
});
