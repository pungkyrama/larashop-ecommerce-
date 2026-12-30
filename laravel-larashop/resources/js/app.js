import {
    ArrowDown,
    ArrowUp,
    Award,
    BadgeCheck,
    Bell,
    Boxes,
    ChevronDown,
    CircleAlert,
    CircleCheck,
    createIcons,
    CreditCard,
    Download,
    ExternalLink,
    Image,
    Layers,
    LayoutDashboard,
    LogOut,
    Menu,
    Package,
    PanelBottom,
    PanelLeft,
    Pencil,
    Plus,
    Receipt,
    Search,
    ShoppingBag,
    Star,
    Store,
    Tags,
    TicketPercent,
    Trash2,
    Truck,
    Undo2,
    User,
    UserPlus,
    Users,
    Wallet,
    X,
} from 'lucide';

// Hanya ikon yang dipakai di Blade. tests/Feature/Admin/LayoutTest.php gagal jika ada ikon yang belum didaftarkan.
createIcons({
    icons: {
        ArrowDown,
        ArrowUp,
        Award,
        BadgeCheck,
        Bell,
        Boxes,
        ChevronDown,
        CircleAlert,
        CircleCheck,
        CreditCard,
        Download,
        ExternalLink,
        Image,
        Layers,
        LayoutDashboard,
        LogOut,
        Menu,
        Package,
        PanelBottom,
        PanelLeft,
        Pencil,
        Plus,
        Receipt,
        Search,
        ShoppingBag,
        Star,
        Store,
        Tags,
        TicketPercent,
        Trash2,
        Truck,
        Undo2,
        User,
        UserPlus,
        Users,
        Wallet,
        X,
    },
});

/* ================= SIDEBAR ================= */

const sidebar = document.getElementById('sidebar');

if (sidebar) {
    const page = document.getElementById('page');
    const backdrop = document.getElementById('sidebar-backdrop');
    const openButton = document.querySelector('[data-sidebar-open]');
    const miniButton = document.querySelector('[data-sidebar-mini]');
    const root = document.documentElement;

    // Ponsel: panel geser. Isi halaman tidak bisa difokus selama panel terbuka.
    const setOpen = (open) => {
        sidebar.toggleAttribute('data-open', open);
        backdrop.classList.toggle('hidden', !open);
        page.inert = open;
        openButton.setAttribute('aria-expanded', String(open));

        if (open) {
            sidebar.querySelector('[data-sidebar-close]').focus();
        } else {
            openButton.focus();
        }
    };

    openButton.addEventListener('click', () => setOpen(true));
    document.querySelectorAll('[data-sidebar-close]').forEach((element) => element.addEventListener('click', () => setOpen(false)));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebar.hasAttribute('data-open')) {
            setOpen(false);
        }
    });
    window.matchMedia('(min-width: 1024px)').addEventListener('change', (event) => {
        if (event.matches && sidebar.hasAttribute('data-open')) {
            setOpen(false);
        }
    });

    // Desktop: mode ikon. Pilihannya diterapkan di <head> sebelum halaman tampil.
    const showMini = () => miniButton.setAttribute('aria-expanded', String(root.dataset.sidebar !== 'mini'));

    miniButton.addEventListener('click', () => {
        const mini = root.dataset.sidebar !== 'mini';
        root.dataset.sidebar = mini ? 'mini' : 'full';
        localStorage.setItem('admin-sidebar', root.dataset.sidebar);
        showMini();
    });
    showMini();
}

/* ================= MENU <details> ================= */

const dropdowns = document.querySelectorAll('details[data-dropdown]');

document.addEventListener('click', (event) => {
    dropdowns.forEach((dropdown) => {
        if (!dropdown.contains(event.target)) {
            dropdown.open = false;
        }
    });
});

dropdowns.forEach((dropdown) => {
    dropdown.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && dropdown.open) {
            dropdown.open = false;
            dropdown.querySelector('summary').focus();
        }
    });
});

/* ================= GRAFIK ================= */

// Nilai tiap batang muncul saat disentuh, diarahkan, atau dipilih dengan tombol panah.
document.querySelectorAll('[data-chart]').forEach((chart) => {
    const bars = [...chart.querySelectorAll('[data-bar]')];
    const tooltip = chart.querySelector('[data-tooltip]');
    let active = -1;

    const show = (index) => {
        bars[active]?.removeAttribute('data-active');
        active = index;
        tooltip.classList.toggle('invisible', index < 0);

        if (index < 0) {
            return;
        }

        const bar = bars[index];
        bar.setAttribute('data-active', '');
        tooltip.querySelector('[data-value]').textContent = bar.dataset.value;
        tooltip.querySelector('[data-name]').textContent = bar.dataset.name;

        const center = bar.offsetLeft + bar.offsetWidth / 2;
        const half = tooltip.offsetWidth / 2;
        tooltip.style.left = `${Math.min(Math.max(center, half), chart.offsetWidth - half)}px`;
    };

    bars.forEach((bar, index) => {
        bar.addEventListener('pointerenter', () => show(index));
        bar.addEventListener('click', () => show(index));
    });
    chart.addEventListener('pointerleave', () => show(-1));
    chart.addEventListener('blur', () => show(-1));
    chart.addEventListener('focus', () => show(active < 0 ? bars.length - 1 : active));
    chart.addEventListener('keydown', (event) => {
        const next = { ArrowLeft: active - 1, ArrowRight: active + 1, Home: 0, End: bars.length - 1 }[event.key];

        if (next === undefined) {
            return;
        }
        event.preventDefault();
        show(Math.min(Math.max(next, 0), bars.length - 1));
    });
});

/* ================= FORMULIR ================= */

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

document.querySelectorAll('input[type=file][data-preview]').forEach((input) => {
    input.addEventListener('change', () => {
        const preview = document.querySelector(input.dataset.preview);
        const file = input.files?.[0];

        if (preview && file) {
            preview.src = URL.createObjectURL(file);
            preview.classList.remove('hidden');
        }
    });
});
