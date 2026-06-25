// assets/js/app.js
// F&R Laundry - Main JS

document.addEventListener('DOMContentLoaded', () => {

    // =============================================
    // Auto-dismiss alerts after 5 seconds
    // =============================================
    const alerts = document.querySelectorAll('.alert-animated');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) bsAlert.close();
        }, 5000);
    });

    // =============================================
    // Confirm delete dialogs
    // =============================================
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', function (e) {
            const msg = this.dataset.confirm || 'Yakin ingin menghapus data ini?';
            if (!confirm(msg)) e.preventDefault();
        });
    });

    // =============================================
    // Currency formatter inputs
    // =============================================
    document.querySelectorAll('.currency-input').forEach(input => {
        input.addEventListener('input', function () {
            let val = this.value.replace(/\D/g, '');
            this.value = val ? parseInt(val).toLocaleString('id-ID') : '';
            // Update hidden raw value
            const raw = document.getElementById(this.dataset.target);
            if (raw) raw.value = val;
        });
    });

    // =============================================
    // Order form: dynamic total calculation
    // =============================================
    function recalcOrderTotal() {
        let total = 0;
        document.querySelectorAll('.item-row').forEach(row => {
            const harga = parseFloat(row.querySelector('.item-harga')?.value || 0);
            const jumlah = parseFloat(row.querySelector('.item-jumlah')?.value || 0);
            const sub = harga * jumlah;
            const subEl = row.querySelector('.item-subtotal');
            if (subEl) subEl.textContent = 'Rp ' + sub.toLocaleString('id-ID');
            total += sub;
        });
        const disc = parseFloat(document.getElementById('diskon_val')?.value || 0);
        const net = Math.max(0, total - disc);
        const elTotal = document.getElementById('display-total');
        const elNet = document.getElementById('display-net');
        if (elTotal) elTotal.textContent = 'Rp ' + total.toLocaleString('id-ID');
        if (elNet) elNet.textContent = 'Rp ' + net.toLocaleString('id-ID');
        const hidden = document.getElementById('total_hidden');
        if (hidden) hidden.value = net;
        recalcKembalian();
    }

    function recalcKembalian() {
        const total = parseFloat(document.getElementById('total_hidden')?.value || 0);
        const nominal = parseFloat(document.getElementById('nominal_bayar')?.value?.replace(/\D/g, '') || 0);
        const kembalian = nominal - total;
        const elKem = document.getElementById('display-kembalian');
        if (elKem) {
            if (nominal > 0) {
                elKem.textContent = kembalian >= 0
                    ? 'Kembalian: Rp ' + kembalian.toLocaleString('id-ID')
                    : 'Kurang: Rp ' + Math.abs(kembalian).toLocaleString('id-ID');
                elKem.className = kembalian >= 0 ? 'text-success fw-bold' : 'text-danger fw-bold';
            } else {
                elKem.textContent = '';
            }
        }
        const hidKem = document.getElementById('kembalian_hidden');
        if (hidKem) hidKem.value = Math.max(0, kembalian);
    }

    // Bind recalc
    document.querySelectorAll('.item-jumlah, .item-harga').forEach(el => {
        el.addEventListener('input', recalcOrderTotal);
    });
    document.getElementById('nominal_bayar')?.addEventListener('input', recalcKembalian);
    document.getElementById('diskon_val')?.addEventListener('input', recalcOrderTotal);
    recalcOrderTotal();

    // =============================================
    // Select2-like: customer search with results
    // =============================================
    const custSearch = document.getElementById('cust-search');
    if (custSearch) {
        let timer;
        custSearch.addEventListener('input', function () {
            clearTimeout(timer);
            const q = this.value.trim();
            if (q.length < 2) { hideCustomerDropdown(); return; }
            timer = setTimeout(() => {
                fetch(`../api/search_pelanggan.php?q=${encodeURIComponent(q)}`)
                    .then(r => r.json())
                    .then(data => showCustomerDropdown(data))
                    .catch(() => { });
            }, 300);
        });
    }

    function showCustomerDropdown(customers) {
        let dd = document.getElementById('cust-dropdown');
        if (!dd) {
            dd = document.createElement('div');
            dd.id = 'cust-dropdown';
            dd.className = 'dropdown-menu show shadow w-100';
            document.getElementById('cust-search').parentNode.appendChild(dd);
        }
        dd.innerHTML = '';
        if (customers.length === 0) {
            dd.innerHTML = '<div class="dropdown-item text-muted small">Tidak ditemukan</div>';
            return;
        }
        customers.forEach(c => {
            const item = document.createElement('a');
            item.className = 'dropdown-item d-flex align-items-center gap-2';
            item.href = '#';
            item.innerHTML = `<div class="avatar-sm" style="width:28px;height:28px;font-size:.75rem;">${c.nama[0]}</div>
                <div><div class="fw-600">${c.nama}</div><small class="text-muted">${c.no_hp}</small></div>`;
            item.addEventListener('click', e => {
                e.preventDefault();
                document.getElementById('cust-search').value = c.nama;
                document.getElementById('pelanggan_id').value = c.id;
                document.getElementById('display-cust-hp').textContent = c.no_hp;
                hideCustomerDropdown();
            });
            dd.appendChild(item);
        });
    }

    function hideCustomerDropdown() {
        const dd = document.getElementById('cust-dropdown');
        if (dd) dd.remove();
    }

    document.addEventListener('click', e => {
        if (!e.target.closest('#cust-search')) hideCustomerDropdown();
    });

    // =============================================
    // Add order item row dynamically
    // =============================================
    document.getElementById('btn-add-item')?.addEventListener('click', () => {
        const container = document.getElementById('order-items-container');
        const idx = container.querySelectorAll('.item-row').length;
        const tmpl = document.getElementById('item-row-template');
        if (!tmpl) return;
        const clone = tmpl.content.cloneNode(true);
        clone.querySelectorAll('[data-idx]').forEach(el => {
            const attr = el.getAttribute('name') || el.getAttribute('id') || '';
            if (el.getAttribute('name')) el.setAttribute('name', attr.replace('__idx__', idx));
            if (el.getAttribute('id')) el.setAttribute('id', attr.replace('__idx__', idx));
        });
        container.appendChild(clone);
        container.lastElementChild.classList.add('row-enter');
        bindItemRowEvents(container.lastElementChild);
        recalcOrderTotal();
    });

    function bindItemRowEvents(row) {
        row.querySelector('.btn-remove-item')?.addEventListener('click', () => {
            row.style.opacity = '0';
            row.style.transform = 'scale(.95)';
            setTimeout(() => { row.remove(); recalcOrderTotal(); }, 220);
        });
        row.querySelector('.sel-layanan')?.addEventListener('change', function () {
            const hargaId = this.options[this.selectedIndex]?.dataset.hargaId;
            const harga = this.options[this.selectedIndex]?.dataset.harga;
            const tipe = this.options[this.selectedIndex]?.dataset.tipe;
            const hargaInput = row.querySelector('.item-harga');
            const tipeInput = row.querySelector('.item-tipe');
            const jumlahLabel = row.querySelector('.jumlah-label');
            if (hargaInput) hargaInput.value = harga || '';
            if (tipeInput) tipeInput.value = tipe || '';
            if (jumlahLabel) jumlahLabel.textContent = tipe === 'kiloan' ? 'kg' : 'pcs';
            row.querySelector('.item-harga-id')?.setAttribute('value', hargaId || '');
            recalcOrderTotal();
        });
        row.querySelectorAll('.item-jumlah,.item-harga').forEach(el => {
            el.addEventListener('input', recalcOrderTotal);
        });
    }

    // Bind existing rows
    document.querySelectorAll('.item-row').forEach(bindItemRowEvents);

    // =============================================
    // Toast notifications
    // =============================================
    window.showToast = function (message, type = 'success') {
        const container = document.getElementById('toast-container') || (() => {
            const el = document.createElement('div');
            el.id = 'toast-container';
            el.className = 'position-fixed bottom-0 end-0 p-3';
            el.style.zIndex = '9999';
            document.body.appendChild(el);
            return el;
        })();

        const toast = document.createElement('div');
        toast.className = `toast align-items-center text-bg-${type} border-0 show`;
        toast.setAttribute('role', 'alert');
        toast.innerHTML = `
            <div class="d-flex">
                <div class="toast-body">${message}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>`;
        container.appendChild(toast);
        const bsToast = new bootstrap.Toast(toast, { delay: 4000 });
        bsToast.show();
        toast.addEventListener('hidden.bs.toast', () => toast.remove());
    };

    // =============================================
    // Laporan chart init (if canvas present)
    // =============================================
    initLaporanChart();
});

function initLaporanChart() {
    const canvas = document.getElementById('chartPendapatan');
    if (!canvas) return;
    const labels = JSON.parse(canvas.dataset.labels || '[]');
    const values = JSON.parse(canvas.dataset.values || '[]');
    new Chart(canvas, {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label: 'Pendapatan (Rp)',
                data: values,
                backgroundColor: 'rgba(21,101,192,.75)',
                borderColor: 'rgba(21,101,192,1)',
                borderWidth: 2,
                borderRadius: 8,
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { callback: v => 'Rp ' + v.toLocaleString('id-ID') } }
            }
        }
    });

    const canvas2 = document.getElementById('chartStatus');
    if (!canvas2) return;
    const sLabels = JSON.parse(canvas2.dataset.labels || '[]');
    const sValues = JSON.parse(canvas2.dataset.values || '[]');
    new Chart(canvas2, {
        type: 'doughnut',
        data: {
            labels: sLabels,
            datasets: [{
                data: sValues,
                backgroundColor: ['#1E88E5', '#43A047', '#757575', '#EF5350'],
                borderWidth: 0,
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom' } }
        }
    });
}