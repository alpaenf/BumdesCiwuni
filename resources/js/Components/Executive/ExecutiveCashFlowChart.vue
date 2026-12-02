<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import {
    Chart,
    BarController,
    BarElement,
    CategoryScale,
    LinearScale,
    Tooltip,
    Legend,
} from 'chart.js';

Chart.register(
    BarController,
    BarElement,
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

const formatCurrency = (val) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(val || 0);

const buildChart = () => {
    if (!canvasRef.value) return;
    if (chartInstance) {
        chartInstance.destroy();
    }

    const labels = props.series.map((row) => row.bulan);
    const kasMasuk = props.series.map((row) => Number(row.kas_masuk || 0));
    const kasKeluar = props.series.map((row) => Number(row.kas_keluar || 0));

    chartInstance = new Chart(canvasRef.value, {
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    label: 'Arus Kas Masuk (KP + PB)',
                    data: kasMasuk,
                    backgroundColor: '#0f766e',
                    borderRadius: 6,
                    barPercentage: 0.65,
                },
                {
                    label: 'Arus Kas Keluar (KP + PB)',
                    data: kasKeluar,
                    backgroundColor: '#e11d48',
                    borderRadius: 6,
                    barPercentage: 0.65,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        boxWidth: 10,
                        boxHeight: 10,
                        color: '#334155',
                        font: { size: 11 },
                    },
                },
                tooltip: {
                    callbacks: {
                        label: (ctx) => `${ctx.dataset.label}: ${formatCurrency(ctx.parsed.y)}`,
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: '#475569', font: { size: 11 } },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: '#e2e8f0' },
                    ticks: {
                        color: '#475569',
                        font: { size: 11 },
                        callback: (val) => {
                            if (val >= 1000000) return `${(val / 1000000).toFixed(1)} Jt`;
                            if (val >= 1000) return `${(val / 1000).toFixed(0)} Rb`;
                            return val;
                        },
                    },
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
        <canvas ref="canvasRef" aria-label="Grafik arus kas masuk dan keluar unit yang memiliki buku kas" role="img"></canvas>
    </div>
</template>
