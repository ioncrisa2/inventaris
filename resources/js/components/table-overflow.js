// Di layar >=1200px wadah tabel data dibuat overflow:visible supaya header
// bisa sticky terhadap halaman (lihat custom.css). Kalau tabel lebih lebar
// dari kartunya (mis. Inventaris Barang di 1200–1365px), kolom akan menjorok
// keluar kartu. Untuk kasus itu wadah diberi .is-overflowing: scroll
// horizontal dikembalikan di dalam kartu dan header sticky dimatikan khusus
// untuk tabel tersebut. Tabel yang muat tetap sticky.
export const TABLE_WRAPPER_SELECTOR = '.data-table-section > .table-responsive';

export const syncTableOverflow = (wrapper) => {
    const table = wrapper.querySelector(':scope > table');
    if (!table) return false;

    const overflowing = table.offsetWidth > wrapper.clientWidth + 1;
    wrapper.classList.toggle('is-overflowing', overflowing);
    return overflowing;
};

export const watchTableOverflow = (root = document) => {
    const wrappers = [...root.querySelectorAll(TABLE_WRAPPER_SELECTOR)];
    if (!wrappers.length) return null;

    wrappers.forEach(syncTableOverflow);
    if (typeof ResizeObserver === 'undefined') return null;

    const observer = new ResizeObserver((entries) => {
        new Set(entries.map((entry) => entry.target.closest(TABLE_WRAPPER_SELECTOR)))
            .forEach((wrapper) => wrapper && syncTableOverflow(wrapper));
    });

    wrappers.forEach((wrapper) => {
        observer.observe(wrapper);
        const table = wrapper.querySelector(':scope > table');
        if (table) observer.observe(table);
    });

    return observer;
};

document.addEventListener('DOMContentLoaded', () => {
    watchTableOverflow();
});
