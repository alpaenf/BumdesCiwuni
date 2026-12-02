<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import {
    Chart,
    LineController,
    LineElement,
    PointElement,
    CategoryScale,
    LinearScale,
    Tooltip,
    Legend,
} from 'chart.js';

Chart.register(
    LineController,
    LineElement,
    PointElement,
    CategoryScale,
    LinearScale,
    Tooltip,
    Legend,
);

const props = defineProps({
    series: {
        type: Array,
        default: () => [],
    },
});

const canvasRef = ref(null);
let chartInstance = null;

const buildChart = () => {
    if (!canvasRef.value) return;
    if (chartInstance) chartInstance.destroy();

    const labels = props.series.map((row) => row.label);
    const avgScores = props.series.map((row) => Number(row.rata_skor || 0));
    const completionPct = props.series.map((row) => Number(row.kelengkapan_persen || 0));

    chartInstance = new Chart(canvasRef.value, {
        type: 'line',
        data: {
            labels,
            datasets: [
                {
                    label: 'Rata-Rata Skor (1-5)',
                    data: avgScores,
                    borderColor: '#1e3a8a',
                    backgroundColor: '#1e3a8a',
                    yAxisID: 'yScore',
                    tension: 0.25,
                    borderWidth: 2.5,
                    pointRadius: 4,
                },
                {
                    label: 'Kelengkapan Dokumen (%)',
                    data: completionPct,
                    borderColor: '#0f766e',
                    backgroundColor: '#0f766e',
                    yAxisID: 'yPct',
                    tension: 0.25,
                    borderWidth: 2,
                    borderDash: [4, 4],
                    pointRadius: 3.5,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        boxWidth: 10,
                        color: '#334155',
                        font: { size: 11 },
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: '#475569', font: { size: 11 } },
                },
                yScore: {
                    type: 'linear',
                    position: 'left',
                    min: 0,
                    max: 5,
                    ticks: { stepSize: 1, color: '#1e3a8a', font: { size: 11 } },
                    grid: { color: '#e2e8f0' },
                },
                yPct: {
                    type: 'linear',
                    position: 'right',
                    min: 0,
                    max: 100,
                    ticks: {
                        color: '#0f766e',
                        font: { size: 11 },
                        callback: (v) => `${v}%`,
                    },
                    grid: { drawOnChartArea: false },
                },
            },
        },
    });
};

onMounted(buildChart);
watch(() => props.series, buildChart, { deep: true });
onBeforeUnmount(() => {
    if (chartInstance) chartInstance.destroy();
});
</script>

<template>
    <div class="relative h-64 w-full">
        <canvas ref="canvasRef" aria-label="Grafik tren hasil monitoring administrasi antarperiode" role="img"></canvas>
    </div>
</template>
