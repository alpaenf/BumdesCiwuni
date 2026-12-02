<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import {
    Chart,
    BarController,
    BarElement,
    LineController,
    LineElement,
    PointElement,
    CategoryScale,
    LinearScale,
    Tooltip,
    Legend,
} from 'chart.js';

Chart.register(
    BarController,
    BarElement,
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
    const totalPendapatan = props.series.map((row) => Number(row.total_pendapatan || 0));
    const totalPengeluaran = props.series.map((row) => Number(row.total_pengeluaran || 0));

    chartInstance = new Chart(canvasRef.value, {
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    label: 'Pendapatan BUMDes',
                    data: totalPendapatan,
                    backgroundColor: '#1e3a8a',
                    borderRadius: 6,
                    barPercentage: 0.6,
                },
                {
                    label: 'Pengeluaran Tercatat',
                    data: totalPengeluaran,
                    backgroundColor: '#94a3b8',
                    borderRadius: 6,
                    barPercentage: 0.6,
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
                        font: { family: 'Poppins', size: 11 },
                    },
                },
                tooltip: {
                    callbacks: {
                        label: (ctx) => ` ${ctx.dataset.label}: ${formatCurrency(ctx.raw)}`,
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: '#475569', font: { family: 'Poppins', size: 11 } },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: '#f1f5f9' },
                    ticks: {
                        color: '#475569',
                        font: { family: 'Poppins', size: 11 },
                        callback: (value) => {
                            if (value >= 1000000) return 'Rp ' + (value / 1000000).toFixed(1) + ' Jt';
                            if (value >= 1000) return 'Rp ' + (value / 1000).toFixed(0) + ' Rb';
                            return 'Rp ' + value;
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
        <canvas ref="canvasRef"></canvas>
    </div>
</template>
