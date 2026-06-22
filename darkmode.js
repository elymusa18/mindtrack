/**
 * MindTrack — Dark Mode Manager
 * Работи на всички страници. Запомня избора в localStorage.
 * Графиките на Chart.js се преинициализират при смяна.
 */

(function () {
    const KEY = 'mt-dark';
    const html = document.documentElement;

    /* ── прилага тема ── */
    function applyTheme(dark) {
        html.classList.toggle('dark', dark);
        document.body.classList.toggle('dark', dark);
        // index.php ползва #root
        const root = document.getElementById('root');
        if (root) root.classList.toggle('dark', dark);

        // обновяване на иконката
        ['darkToggleBtn', 'darkToggle'].forEach(id => {
            const btn = document.getElementById(id);
            if (!btn) return;
            const icon = btn.querySelector('#darkToggleIcon') || btn;
            const isSpan = icon !== btn;
            if (isSpan) icon.textContent = dark ? '☀️' : '🌙';
            else        btn.textContent  = dark ? '☀️' : '🌙';
        });

        localStorage.setItem(KEY, dark ? '1' : '0');

        // Ако има Chart.js графики — обнови цветовете им
        if (typeof window._mtCharts !== 'undefined') {
            refreshCharts(dark);
        }
    }

    /* ── toggle при клик ── */
    function attachToggle() {
        ['darkToggleBtn', 'darkToggle'].forEach(id => {
            const btn = document.getElementById(id);
            if (btn) {
                btn.addEventListener('click', () => {
                    applyTheme(!html.classList.contains('dark'));
                });
            }
        });
    }

    /* ── Chart.js dark refresh ── */
    function refreshCharts(dark) {
        const gridColor  = dark ? 'rgba(148,163,184,0.10)' : 'rgba(124,58,237,0.07)';
        const tickColor  = dark ? '#94a3b8' : '#6b7280';
        const borderCol  = dark ? '#1e293b' : '#ffffff';

        (window._mtCharts || []).forEach(chart => {
            if (!chart || chart.config.type === 'doughnut') {
                // doughnut: само border між segmentами
                if (chart && chart.config.type === 'doughnut') {
                    chart.data.datasets[0].borderColor = borderCol;
                    chart.update('none');
                }
                return;
            }
            // line charts
            const scales = chart.options.scales;
            if (scales) {
                ['x', 'y'].forEach(axis => {
                    if (!scales[axis]) return;
                    if (scales[axis].grid)  scales[axis].grid.color  = gridColor;
                    if (scales[axis].ticks) scales[axis].ticks.color = tickColor;
                });
            }
            chart.update('none');
        });
    }

    /* ── стартиране ── */
    function init() {
        const saved = localStorage.getItem(KEY);
        const sys   = window.matchMedia('(prefers-color-scheme: dark)').matches;
        const dark  = saved === '1' || (saved === null && sys);
        applyTheme(dark);
        attachToggle();
    }

    // Стартирай веднага (преди DOMContentLoaded за да няма светкавица)
    init();

    // Re-attach след DOM зареждане (на случай че бутонът не е в DOM още)
    document.addEventListener('DOMContentLoaded', attachToggle);

    // Expose за ползване от страниците
    window._mtApplyTheme = applyTheme;
})();
