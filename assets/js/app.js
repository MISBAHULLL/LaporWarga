document.documentElement.classList.add('js-enabled');

const sidebarToggle = document.getElementById('sidebar-toggle');
const sidebarOverlay = document.getElementById('sidebar-overlay');
const desktopMediaQuery = window.matchMedia('(min-width: 901px)');

function setSidebarOpen(isOpen) {
    document.body.classList.toggle('sidebar-open', isOpen);

    sidebarToggle.setAttribute(
        'aria-expanded',
        String(isOpen)
    );

    sidebarToggle.setAttribute(
        'aria-label',
        isOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi'
    );
}

if (sidebarToggle !== null && sidebarOverlay !== null) {
    sidebarToggle.addEventListener('click', function () {
        const isOpen = document.body.classList.contains('sidebar-open');

        setSidebarOpen(!isOpen);
    });

    sidebarOverlay.addEventListener('click', function () {
        setSidebarOpen(false);
    });

    document.addEventListener('keydown', function (event) {
        const isOpen = document.body.classList.contains('sidebar-open');

        if (event.key === 'Escape' && isOpen) {
            setSidebarOpen(false);
            sidebarToggle.focus();
        }
    });

    desktopMediaQuery.addEventListener('change', function (event) {
        if (event.matches) {
            setSidebarOpen(false);
        }
    });
}