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
    Filler,
} from 'chart.js';

Chart.register(
    LineController,
    LineElement,
    PointElement,
    CategoryScale,
    LinearScale,
    Tooltip,
    Legend,
    Filler,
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
    const values = props.series.map((row) => Number(row.laba_rugi_tercatat || 0));

    chartInstance = new Chart(canvasRef.value, {
        type: 'line',
        data: {
            labels,
            datasets: [
                {
                    label: 'Laba / Rugi Tercatat',
                    data: values,
                    borderColor: '#047857',
                    backgroundColor: 'rgba(4, 120, 87, 0.12)',
                    borderWidth: 2.5,
                    tension: 0.3,
                    fill: true,
                    pointRadius: 3.5,
                    pointBackgroundColor: values.map((v) => (v < 0 ? '#be123c' : '#047857')),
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
                    grid: { color: '#e2e8f0' },
                    ticks: {
                        color: '#475569',
                        font: { size: 11 },
                        callback: (val) => {
                            if (Math.abs(val) >= 1000000) return `${(val / 1000000).toFixed(1)} Jt`;
                            if (Math.abs(val) >= 1000) return `${(val / 1000).toFixed(0)} Rb`;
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
        <canvas ref="canvasRef" aria-label="Grafik perkembangan laba rugi tercatat bulanan" role="img"></canvas>
    </div>
</template>
