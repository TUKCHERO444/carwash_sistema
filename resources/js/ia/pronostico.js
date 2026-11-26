/**
 * Módulo: ia/pronostico.js
 * Responsabilidad: gráfico de histórico + pronóstico de demanda (Chart.js).
 */

import Chart from 'chart.js/auto';

document.addEventListener('DOMContentLoaded', () => {
    const datos = window.iaPronostico ?? {};
    const canvas = document.getElementById('ia-pronostico-chart');

    if (!canvas || !Array.isArray(datos.dias) || datos.dias.length === 0) {
        return;
    }

    const oscuro = document.documentElement.classList.contains('dark');
    const texto = oscuro ? '#94a3b8' : '#6b7280';
    const bordes = oscuro ? '#1e293b' : '#e5e7eb';

    const formato = (iso) => {
        const [, mes, dia] = String(iso).split('-');
        return `${dia}/${mes}`;
    };

    const historico = (datos.serie?.fechas ?? [])
        .map((fecha, indice) => ({ fecha, valor: datos.serie.valores[indice] ?? 0 }))
        .slice(-30);

    const etiquetas = [
        ...historico.map((punto) => formato(punto.fecha)),
        ...datos.dias.map((dia) => formato(dia.fecha)),
    ];

    const nulos = new Array(historico.length).fill(null);

    const serieHistorica = [...historico.map((punto) => punto.valor), ...datos.dias.map(() => null)];
    const seriePronostico = [...nulos, ...datos.dias.map((dia) => dia.atenciones)];
    const bandaSuperior = [...nulos, ...datos.dias.map((dia) => dia.maximo)];
    const bandaInferior = [...nulos, ...datos.dias.map((dia) => dia.minimo)];

    new Chart(canvas, {
        type: 'line',
        data: {
            labels: etiquetas,
            datasets: [
                {
                    label: 'Histórico',
                    data: serieHistorica,
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.12)',
                    borderWidth: 2,
                    pointRadius: 0,
                    tension: 0.25,
                    spanGaps: true,
                },
                {
                    label: 'Pronóstico',
                    data: seriePronostico,
                    borderColor: '#10b981',
                    borderDash: [6, 4],
                    borderWidth: 2,
                    pointRadius: 3,
                    pointBackgroundColor: '#10b981',
                    tension: 0.25,
                    spanGaps: true,
                },
                {
                    label: 'Banda superior',
                    data: bandaSuperior,
                    borderWidth: 0,
                    pointRadius: 0,
                    fill: '+1',
                    backgroundColor: 'rgba(16, 185, 129, 0.12)',
                },
                {
                    label: 'Banda inferior',
                    data: bandaInferior,
                    borderWidth: 0,
                    pointRadius: 0,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    labels: {
                        color: texto,
                        filter: (item) => !item.text.startsWith('Banda'),
                    },
                },
                tooltip: {
                    callbacks: {
                        label: (contexto) => {
                            if (contexto.dataset.label.startsWith('Banda')) {
                                return null;
                            }

                            return `${contexto.dataset.label}: ${Math.round(contexto.parsed.y)} atenciones`;
                        },
                    },
                },
            },
            scales: {
                x: {
                    ticks: { color: texto, maxRotation: 0, autoSkip: true, maxTicksLimit: 12 },
                    grid: { color: bordes },
                },
                y: {
                    beginAtZero: true,
                    ticks: { color: texto, precision: 0 },
                    grid: { color: bordes },
                },
            },
        },
    });
});
