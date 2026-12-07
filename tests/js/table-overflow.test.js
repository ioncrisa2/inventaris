import { describe, expect, it } from 'vitest';
import { syncTableOverflow, watchTableOverflow } from '../../resources/js/components/table-overflow';

// jsdom tidak menghitung layout, jadi lebar tabel dan wadahnya disimulasikan.
const makeTable = (tableWidth, wrapperWidth) => {
    document.body.innerHTML = `
        <section class="card data-table-section">
            <div class="table-responsive"><table class="table"><thead><tr><th>Kode</th></tr></thead></table></div>
        </section>`;
    const wrapper = document.querySelector('.table-responsive');
    const table = wrapper.querySelector('table');
    Object.defineProperty(table, 'offsetWidth', { configurable: true, value: tableWidth });
    Object.defineProperty(wrapper, 'clientWidth', { configurable: true, value: wrapperWidth });
    return { wrapper, table };
};

describe('table overflow', () => {
    it('menandai wadah ketika tabel lebih lebar dari kartunya', () => {
        const { wrapper } = makeTable(1026, 946);

        expect(syncTableOverflow(wrapper)).toBe(true);
        expect(wrapper.classList.contains('is-overflowing')).toBe(true);
    });

    it('tidak menandai tabel yang muat, termasuk selisih pembulatan 1px', () => {
        const { wrapper } = makeTable(1107, 1106);

        expect(syncTableOverflow(wrapper)).toBe(false);
        expect(wrapper.classList.contains('is-overflowing')).toBe(false);
    });

    it('melepas tanda ketika tabel kembali muat', () => {
        const { wrapper, table } = makeTable(1026, 946);
        syncTableOverflow(wrapper);

        Object.defineProperty(table, 'offsetWidth', { configurable: true, value: 900 });
        syncTableOverflow(wrapper);

        expect(wrapper.classList.contains('is-overflowing')).toBe(false);
    });

    it('memeriksa semua tabel data saat halaman dimuat', () => {
        const { wrapper } = makeTable(1200, 866);

        watchTableOverflow();

        expect(wrapper.classList.contains('is-overflowing')).toBe(true);
    });
});
