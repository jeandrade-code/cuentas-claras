import Chart from 'chart.js/auto';

document.addEventListener('DOMContentLoaded', () => {
    const graficas = [];

    function obtenerColor(variable, respaldo) {
        const valor = getComputedStyle(document.documentElement)
            .getPropertyValue(variable)
            .trim();
        return valor || respaldo;
    }

    function coloresPorBloque() {
        return {
            necesidades: obtenerColor('--need', '#2563eb'),
            discrecionales: obtenerColor('--want', '#7c3aed'),
            ahorro: obtenerColor('--save', '#059669'),
            principal: obtenerColor('--primary', '#006948'),
        };
    }

    // Plugin personalizado para las bandas grises de fondo
    const fondoBandas = {
        id: 'fondoBandas',
        beforeDraw(chart) {
            const { ctx, chartArea: { top, bottom, left, right }, scales: { x } } = chart;
            if (!x || !x.getLabels) return;

            ctx.save();
            // Color de las bandas (puedes ajustarlo a var(--surface-container) si quieres)
            ctx.fillStyle = document.documentElement.getAttribute('data-theme') === 'oscuro' 
                ? 'rgba(255, 255, 255, 0.03)' 
                : 'rgba(0, 0, 0, 0.03)';

            const labels = x.getLabels();
            for (let i = 0; i < labels.length; i += 2) {
                const xPos = x.getPixelForValue(i);
                const nextXPos = i + 1 < labels.length 
                    ? x.getPixelForValue(i + 1) 
                    : right;
                const width = nextXPos - xPos;
                
                // Dibuja el rectángulo gris solo en el área de la gráfica
                ctx.fillRect(xPos, top, width, bottom - top);
            }
            ctx.restore();
        }
    };

    // Registrar el plugin globalmente
    Chart.register(fondoBandas);

    function actualizarColores() {
        const tema = document.documentElement.getAttribute('data-theme');
        const oscuro = tema === 'oscuro';

        const colorTexto = obtenerColor('--on-surface', oscuro ? '#e3e6ea' : '#0b1c30');
        const colorBorde = obtenerColor('--outline-variant', oscuro ? '#434944' : '#bccac0');
        const colorFondo = obtenerColor('--surface', oscuro ? '#0f1216' : '#f8f9ff');
        const colores = coloresPorBloque();

        graficas.forEach(({ chart, tipo }) => {
            if (tipo === 'distribucion') {
                chart.data.datasets[0].backgroundColor = [
                    colores.necesidades, colores.discrecionales, colores.ahorro,
                ];
                chart.data.datasets[0].borderColor = colorFondo;
            }

            if (tipo === 'categorias') {
                const datosCategorias = JSON.parse(chart.canvas.dataset.chartData || '[]');
                chart.data.datasets[0].backgroundColor = datosCategorias.map(item => {
                    switch (item.bloque) {
                        case 'necesidades': return colores.necesidades;
                        case 'discrecionales':
                        case 'deseos': return colores.discrecionales;
                        case 'ahorro': return colores.ahorro;
                        default: return colores.principal;
                    }
                });
                chart.data.datasets[0].borderColor = chart.data.datasets[0].backgroundColor;
            }

            // Gráficas de LÍNEA (Dashboard e Informe)
            if (tipo === 'ingresos-gastos' || tipo === 'comparativa-mes') {
                if (tipo === 'ingresos-gastos') {
                    chart.data.datasets[0].borderColor = colores.principal;
                    chart.data.datasets[0].pointBackgroundColor = colores.principal;
                    chart.data.datasets[1].borderColor = obtenerColor('--error', '#dc2626');
                    chart.data.datasets[1].pointBackgroundColor = obtenerColor('--error', '#dc2626');
                } else {
                    const cBase = colores.principal;
                    const cAdic = colores.ahorro;
                    const cGasto = obtenerColor('--error', '#dc2626');
                    
                    chart.data.datasets[0].borderColor = [cBase, cAdic, cGasto];
                    chart.data.datasets[0].pointBackgroundColor = [cBase, cAdic, cGasto];
                }
            }

            // Actualizar Ejes y Tooltips
            if (chart.options.plugins?.legend?.labels) {
                chart.options.plugins.legend.labels.color = colorTexto;
            }
            if (chart.options.plugins?.tooltip) {
                chart.options.plugins.tooltip.backgroundColor = colorFondo;
                chart.options.plugins.tooltip.titleColor = colorTexto;
                chart.options.plugins.tooltip.bodyColor = colorTexto;
                chart.options.plugins.tooltip.borderColor = colorBorde;
                chart.options.plugins.tooltip.borderWidth = 1;
            }
            if (chart.options.scales) {
                Object.values(chart.options.scales).forEach(escala => {
                    if (escala.ticks) escala.ticks.color = colorTexto;
                    if (escala.grid) escala.grid.color = colorBorde;
                });
            }
            chart.update('none');
        });
    }

    const formatoCOP = valor => Number(valor || 0).toLocaleString('es-CO', {
        style: 'currency', currency: 'COP', maximumFractionDigits: 0,
    });

    // ── Gráfica distribución (dona) ──
    const canvasDistribucion = document.getElementById('grafica-distribucion');
    if (canvasDistribucion) {
        const datos = JSON.parse(canvasDistribucion.dataset.chartData || '[]');
        if (datos.length > 0) {
            const chart = new Chart(canvasDistribucion, {
                type: 'doughnut',
                data: {
                    labels: datos.map(i => i.nombre),
                    datasets: [{ data: datos.map(i => Number(i.monto)), borderWidth: 2, hoverOffset: 6 }],
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { padding: 16 } },
                        tooltip: { callbacks: { label: ctx => `${ctx.label}: ${formatoCOP(ctx.raw)}` } },
                    },
                },
            });
            graficas.push({ chart, tipo: 'distribucion' });
        }
    }

    // ── Gráfica categorías (barras horizontal) ──
    const canvasCategorias = document.getElementById('grafica-categorias-chart');
    if (canvasCategorias) {
        const datos = JSON.parse(canvasCategorias.dataset.chartData || '[]');
        if (datos.length > 0) {
            const chart = new Chart(canvasCategorias, {
                type: 'bar',
                data: {
                    labels: datos.map(i => i.nombre),
                    datasets: [{ label: 'Dinero gastado', data: datos.map(i => Number(i.monto)), borderRadius: 6, maxBarThickness: 38 }],
                },
                options: {
                    indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                    scales: { x: { beginAtZero: true, ticks: { callback: v => '$' + Number(v).toLocaleString('es-CO') } } },
                    plugins: { legend: { display: false }, tooltip: { callbacks: { label: ctx => formatoCOP(ctx.raw) } } },
                },
            });
            graficas.push({ chart, tipo: 'categorias' });
        }
    }

    // ── Dashboard e Informe: Ingresos vs Gastos (Líneas Suavizadas) ──
    const canvasIngresosGastos = document.querySelector('[data-chart-ingresos-gastos]');
    if (canvasIngresosGastos) {
        const datos = JSON.parse(canvasIngresosGastos.dataset.chartData || '[]');
        if (datos.length > 0) {
            const chart = new Chart(canvasIngresosGastos, {
                type: 'line', // <-- CAMBIO A LÍNEA
                data: {
                    labels: datos.map(i => i.mes),
                    datasets: [
                        {
                            label: 'Ingresos',
                            data: datos.map(i => Number(i.ingresos)),
                            borderWidth: 3,
                            tension: 0.4, // <-- Curvatura suave
                            pointRadius: 4,
                            pointHoverRadius: 6,
                            fill: false,
                        },
                        {
                            label: 'Gastos',
                            data: datos.map(i => Number(i.gastos)),
                            borderWidth: 3,
                            tension: 0.4,
                            pointRadius: 4,
                            pointHoverRadius: 6,
                            fill: false,
                        },
                    ],
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { position: 'bottom', labels: { padding: 14, usePointStyle: true, boxWidth: 8 } },
                        tooltip: { callbacks: { label: ctx => `${ctx.dataset.label}: ${formatoCOP(ctx.parsed.y)}` } },
                    },
                    scales: {
                        x: { grid: { display: false } }, // Las bandas reemplazan la cuadrícula
                        y: { beginAtZero: true, ticks: { callback: v => formatoCOP(v) }, border: { display: false } },
                    },
                },
            });
            graficas.push({ chart, tipo: 'ingresos-gastos' });
        }
    }

    // ── Informe: Comparativa del mes (Líneas) ──
    const canvasComparativaMes = document.querySelector('[data-chart-comparativa-mes]');
    if (canvasComparativaMes) {
        const datos = JSON.parse(canvasComparativaMes.dataset.chartData || '{}');
        const labels = ['Ingreso base', 'Ingresos adicionales', 'Gastos del mes'];
        const valores = [
            Number(datos.ingreso_base || 0),
            Number(datos.ingreso_adicional || 0),
            Number(datos.total_gastado || 0),
        ];
        if (valores.some(v => v > 0)) {
            const chart = new Chart(canvasComparativaMes, {
                type: 'line', // <-- CAMBIO A LÍNEA
                data: {
                    labels,
                    datasets: [{
                        label: 'Monto del mes',
                        data: valores,
                        borderWidth: 3,
                        tension: 0.4,
                        pointRadius: 5,
                        pointHoverRadius: 7,
                        fill: false,
                    }],
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { callbacks: { label: ctx => formatoCOP(ctx.raw) } },
                    },
                    scales: {
                        x: { grid: { display: false } },
                        y: { beginAtZero: true, ticks: { callback: v => formatoCOP(v) }, border: { display: false } },
                    },
                },
            });
            graficas.push({ chart, tipo: 'comparativa-mes' });
        }
    }

    actualizarColores();

    const observadorTema = new MutationObserver(() => actualizarColores());
    observadorTema.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['data-theme', 'data-account-type'],
    });
});