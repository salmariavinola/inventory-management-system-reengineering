{{-- Penyesuaian tampilan InventoryHub. Ditulis sebagai CSS biasa supaya tidak perlu proses build (npm). --}}
<style>
    /* Kartu, section, dan widget: sudut lebih bulat dan bayangan lembut */
    .fi-section,
    .fi-wi-stats-overview-stat,
    .fi-wi-chart,
    .fi-ta-ctn {
        border-radius: 1rem !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 4px 16px rgba(15, 23, 42, .06) !important;
    }

    /* Latar halaman sedikit kebiruan agar kartu putih lebih menonjol */
    .fi-body {
        background-color: rgb(248, 250, 252);
    }

    .dark .fi-body {
        background-color: rgb(2, 6, 23);
    }

    /* Menu aktif di sidebar diberi garis aksen warna utama */
    .fi-sidebar-item-active > a {
        box-shadow: inset 3px 0 0 rgb(var(--primary-500));
    }

    /* Judul halaman sedikit lebih tegas */
    .fi-header-heading {
        letter-spacing: -0.02em;
    }

    /* Kartu ringkasan: angka utama diberi warna utama */
    .fi-wi-stats-overview-stat-value {
        color: rgb(var(--primary-600));
    }

    .dark .fi-wi-stats-overview-stat-value {
        color: rgb(var(--primary-400));
    }
</style>
