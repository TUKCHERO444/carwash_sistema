import Chart from 'chart.js/auto';

const FORMATO_SOLES = new Intl.NumberFormat('es-PE', {
    style: 'currency',
    currency: 'PEN',
    minimumFractionDigits: 2,
});

const FORMATO_MONTO = new Intl.NumberFormat('es-PE', { maximumFractionDigits: 0 });

const FORMATO_EJE = new Intl.NumberFormat('es-PE', {
    notation: 'compact',
    maximumFractionDigits: 1,
});

const COLORES_FUENTE = {
    ventas: '#3b82f6',
    lavados: '#10b981',
    cambios: '#f59e0b',
    devoluciones: '#ef4444',
};

/** Fuentes de ingreso en el orden en que se grafican y se listan. */
const FUENTES = [
    { clave: 'ventas', etiqueta: 'Ventas' },
    { clave: 'lavados', etiqueta: 'Lavados' },
    { clave: 'cambios', etiqueta: 'Cambio de aceite' },
    { clave: 'devoluciones', etiqueta: 'Devoluciones' },
];

function colorTexto() {
    return document.documentElement.classList.contains('dark') ? '#94a3b8' : '#6b7280';
}

function colorBordes() {
    return document.documentElement.classList.contains('dark') ? '#1e293b' : '#e5e7eb';
}

function suma(valores) {
    return (Array.isArray(valores) ? valores : [])
        .reduce((total, valor) => total + (Number(valor) || 0), 0);
}

const ABREVIATURAS_MESES = {
    '01': 'ene',
    '02': 'feb',
    '03': 'mar',
    '04': 'abr',
    '05': 'may',
    '06': 'jun',
    '07': 'jul',
    '08': 'ago',
    '09': 'sep',
    '10': 'oct',
    '11': 'nov',
    '12': 'dic',
};

export function etiquetaDia(fechaKey) {
    const [, mes, dia] = /\d{4}-(\d{2})-(\d{2})/.exec(fechaKey) ?? [];
    if (!dia || !ABREVIATURAS_MESES[mes]) {
        return fechaKey;
    }

    return `${dia} ${ABREVIATURAS_MESES[mes]}`;
}

export function actividadDominante(dia) {
    if (!dia || !Number.isFinite(dia.ventas) || !Number.isFinite(dia.lavados) || !Number.isFinite(dia.cambios)) {
        return null;
    }

    const total = dia.ventas + dia.lavados + dia.cambios;
    if (total <= 0) return null;

    const dominante = ['ventas', 'lavados', 'cambios']
        .map((clave) => [clave, dia[clave] / total])
        .reduce((a, b) => (b[1] > a[1] ? b : a), ['', -Infinity]);

    return dominante[1] >= 0.5 ? dominante[0] : null;
}

/**
 * Etiqueta de leyenda con el total del rango para cada fuente. Ayuda a
 * interpretar el gráfico sin tener que sumar las barras día por día.
 */
function etiquetaFuente(fuente, total) {
    return `${fuente.etiqueta} · S/ ${FORMATO_MONTO.format(total)}`;
}

function initIngresos() {
    const canvas = document.getElementById('chart-reporte-ingresos');
    const serie = window.reportesIngresos;
    if (!canvas || !serie || !Array.isArray(serie.dias)) return;

    // Barras agrupadas (mismo tratamiento que «Atenciones por día» del resumen
    // operativo): cada fuente se compara día a día en lugar de apilarse, de
    // modo que un importe pequeño no quede oculto dentro de la barra total.
    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: serie.dias.map((d) => etiquetaDia(d)),
            datasets: FUENTES.map((fuente) => ({
                label: etiquetaFuente(fuente, suma(serie[fuente.clave])),
                data: serie[fuente.clave] ?? [],
                backgroundColor: COLORES_FUENTE[fuente.clave],
                borderRadius: 4,
                maxBarThickness: 26,
                categoryPercentage: 0.72,
                barPercentage: 0.86,
            })),
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    position: 'top',
                    align: 'end',
                    labels: {
                        color: colorTexto(),
                        usePointStyle: true,
                        boxWidth: 8,
                        boxHeight: 8,
                        padding: 14,
                    },
                },
                tooltip: {
                    callbacks: {
                        label: (ctx) => {
                            const nombre = String(ctx.dataset.label).split(' · ')[0];
                            return `${nombre}: ${FORMATO_SOLES.format(ctx.parsed.y)}`;
                        },
                        footer: (items) => {
                            const total = items.reduce((acumulado, item) => {
                                const valor = Number(item.parsed.y) || 0;
                                return acumulado + (item.dataset.label.startsWith('Devoluciones') ? -valor : valor);
                            }, 0);
                            return `Total neto del día: ${FORMATO_SOLES.format(total)}`;
                        },
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        color: colorTexto(),
                        autoSkip: true,
                        maxTicksLimit: 12,
                        maxRotation: 0,
                    },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: colorBordes() },
                    ticks: {
                        color: colorTexto(),
                        callback: (valor) => `S/ ${FORMATO_EJE.format(valor)}`,
                    },
                },
            },
        },
    });
}

function initMetodoPago() {
    const canvas = document.getElementById('chart-reporte-metodo-pago');
    const pagos = window.reportesMetodoPago;
    if (!canvas || !pagos) return;

    const labels = pagos.labels ?? [];
    const data = pagos.data ?? [];
    const palette = ['#10b981', '#8b5cf6', '#3b82f6', '#f59e0b', '#ef4444', '#14b8a6'];

    new Chart(canvas, {
        type: 'doughnut',
        data: {
            labels,
            datasets: [{
                data,
                backgroundColor: labels.map((_, i) => palette[i % palette.length]),
                borderWidth: 0,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { color: colorTexto() } },
                tooltip: {
                    callbacks: {
                        label: (ctx) => `${ctx.label}: ${FORMATO_SOLES.format(ctx.parsed)}`,
                    },
                },
            },
            cutout: '55%',
        },
    });
}

if (typeof document !== 'undefined') {
    document.addEventListener('DOMContentLoaded', () => {
        initIngresos();
        initMetodoPago();
    });
}
