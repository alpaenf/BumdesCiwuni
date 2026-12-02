<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import {
    Chart,
    LineController,
    LineElement,
    PointElement,
    CategoryScale,
    LinearScale,
    Filler,
    Tooltip,
} from 'chart.js';

Chart.register(LineController, LineElement, PointElement, CategoryScale, LinearScale, Filler, Tooltip);

const props = defineProps({
    labels: { type: Array, default: () => [] },
    values: { type: Array, default: () => [] },
    seriesLabel: { type: String, default: 'Pendapatan' },
    strokeColor: { type: String, default: '#1e3a8a' },
    valueFormat: { type: String, default: 'currency' }, // 'currency' | 'number'
});

const canvasRef = ref(null);
let chartInstance = null;

const formatTooltipValue = (val) => {
    if (props.valueFormat === 'number') {
        return `${Number(val || 0).toLocaleString('id-ID')}`;
    }
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(val || 0);
};

const buildChart = () => {
    if (!canvasRef.value) return;
    if (chartInstance) chartInstance.destroy();

    chartInstance = new Chart(canvasRef.value, {
        type: 'line',
        data: {
            labels: props.labels,
            datasets: [
                {
                    label: props.seriesLabel,
                    data: props.values,
                    borderColor: props.strokeColor,
                    backgroundColor: 'rgba(30, 58, 138, 0.08)',
                    borderWidth: 2,
                    tension: 0.3,
                    fill: true,
                    pointRadius: 2.5,
                    pointBackgroundColor: props.strokeColor,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (ctx) => ` ${props.seriesLabel}: ${formatTooltipValue(ctx.raw)}`,
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: '#64748b', font: { family: 'Poppins', size: 10 } },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: '#f1f5f9' },
                    ticks: {
                        color: '#64748b',
                        font: { family: 'Poppins', size: 10 },
                        maxTicksLimit: 4,
                        callback: (value) => {
                            if (props.valueFormat === 'number') return value;
                            if (value >= 1000000) return (value / 1000000).toFixed(1) + 'Jt';
                            if (value >= 1000) return (value / 1000).toFixed(0) + 'Rb';
                            return value;
                        },
                    },
                },
            },
        },
    });
};

onMounted(buildChart);
watch(() => [props.labels, props.values], buildChart, { deep: true });
onBeforeUnmount(() => {
    if (chartInstance) chartInstance.destroy();
});
</script>

<template>
    <div class="relative h-32 w-full">
        <canvas ref="canvasRef"></canvas>
    </div>
</template>
