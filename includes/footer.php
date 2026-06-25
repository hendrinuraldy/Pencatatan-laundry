</div><!-- /.container-fluid -->
</div><!-- /.main-wrapper -->

<!-- ════════ FOOTER ════════ -->
<footer class="footer-fnr">
    <span>&copy; <?= date('Y') ?> <strong>F&amp;R Laundry</strong> &mdash; Sistem Manajemen Kasir</span>
    <span><i class="bi bi-clock me-1"></i><?= date('d M Y, H:i') ?> WIB</span>
</footer>

<!-- Toast Container -->
<div class="toast-container" id="toast-container"></div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

<script>
    /* ── GLOBAL TOAST ── */
    function showToast(msg, type = 'success') {
        const container = document.getElementById('toast-container');
        const id = 'toast-' + Date.now();
        const icon = type === 'success' ? 'check-circle-fill' : 'x-circle-fill';
        const color = type === 'success' ? '#34D399' : '#FB7185';

        const el = document.createElement('div');
        el.id = id;
        el.className = `toast toast-${type} show align-items-center`;
        el.setAttribute('role', 'alert');
        el.innerHTML = `
        <div class="toast-body d-flex align-items-center gap-2">
            <i class="bi bi-${icon}" style="color:${color};font-size:1rem;flex-shrink:0;"></i>
            <span>${msg}</span>
            <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="toast"></button>
        </div>`;
        container.appendChild(el);

        setTimeout(() => {
            el.classList.remove('show');
            setTimeout(() => el.remove(), 300);
        }, 3500);
    }

    /* ── CHART.JS DEFAULTS ── */
    if (typeof Chart !== 'undefined') {
        Chart.defaults.font.family = "'DM Sans', sans-serif";
        Chart.defaults.color = '#64748B';

        /* Pendapatan Bar Chart */
        const canvasPend = document.getElementById('chartPendapatan');
        if (canvasPend) {
            const labels = JSON.parse(canvasPend.dataset.labels || '[]');
            const values = JSON.parse(canvasPend.dataset.values || '[]');
            new Chart(canvasPend, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                        label: 'Pendapatan',
                        data: values,
                        backgroundColor: 'rgba(59,130,246,.15)',
                        borderColor: '#3B82F6',
                        borderWidth: 2,
                        borderRadius: 8,
                        borderSkipped: false,
                        hoverBackgroundColor: 'rgba(59,130,246,.3)',
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: ctx => ' Rp ' + Number(ctx.parsed.y).toLocaleString('id-ID')
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                display: false
                            },
                            border: {
                                display: false
                            }
                        },
                        y: {
                            grid: {
                                color: 'rgba(148,163,184,.12)',
                                drawBorder: false
                            },
                            border: {
                                display: false
                            },
                            ticks: {
                                callback: v => 'Rp ' + (v >= 1000000 ?
                                    (v / 1000000).toFixed(1) + 'jt' :
                                    (v / 1000).toFixed(0) + 'rb')
                            }
                        }
                    }
                }
            });
        }

        /* Status Donut Chart */
        const canvasStat = document.getElementById('chartStatus');
        if (canvasStat) {
            const labels = JSON.parse(canvasStat.dataset.labels || '[]');
            const values = JSON.parse(canvasStat.dataset.values || '[]');
            const palette = ['#3B82F6', '#14B8A6', '#8B5CF6', '#F59E0B', '#F43F5E', '#64748B'];
            new Chart(canvasStat, {
                type: 'doughnut',
                data: {
                    labels,
                    datasets: [{
                        data: values,
                        backgroundColor: palette.slice(0, labels.length),
                        borderWidth: 2,
                        borderColor: '#fff',
                        hoverOffset: 6,
                    }]
                },
                options: {
                    responsive: true,
                    cutout: '65%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 12,
                                boxWidth: 10,
                                boxHeight: 10,
                                borderRadius: 5
                            }
                        }
                    }
                }
            });
        }
    }
</script>
</body>

</html>