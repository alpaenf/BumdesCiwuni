<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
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
    strokeColor: { type: String, default: 'rgb(37, 99, 235)' },
    secondaryValues: { type: Array, default: null },
    secondaryLabel: { type: String, default: 'Pengeluaran' },
    secondaryColor: { type: String, default: 'rgb(220, 38, 38)' },
    valueFormat: { type: String, default: 'currency' }, // 'currency' | 'number'
});

const canvasRef = ref(null);
let chartInstance = null;

const hasSecondary = computed(() => Array.isArray(props.secondaryValues) && props.secondaryValues.length > 0);

const toAlphaColor = (color, alpha = 0.1) => {
    if (!color) return `rgba(37, 99, 235, ${alpha})`;
    const rgbMatch = color.match(/^rgb\((\d+),\s*(\d+),\s*(\d+)\)$/);
    if (rgbMatch) {
        return `rgba(${rgbMatch[1]}, ${rgbMatch[2]}, ${rgbMatch[3]}, ${alpha})`;
    }
    const hexMatch = color.match(/^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i);
    if (hexMatch) {
        return `rgba(${parseInt(hexMatch[1], 16)}, ${parseInt(hexMatch[2], 16)}, ${parseInt(hexMatch[3], 16)}, ${alpha})`;
    }
    return `rgba(37, 99, 235, ${alpha})`;
};

const formatTooltipValue = (val) => {
    if (props.valueFormat === 'number') {
        return `${Number(val || 0).toLocaleString('id-ID')}`;
    }
    return 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(val || 0));
};

const buildChart = () => {
    if (!canvasRef.value) return;
    if (chartInstance) chartInstance.destroy();

    const datasets = [
        {
            label: props.seriesLabel,
            data: props.values,
            borderColor: props.strokeColor,
            backgroundColor: toAlphaColor(props.strokeColor, 0.1),
            borderWidth: 3,
            tension: 0.4,
            fill: true,
            pointRadius: 4,
            pointHoverRadius: 6,
            pointBackgroundColor: props.strokeColor,
        },
    ];

    if (hasSecondary.value) {
        datasets.push({
            label: props.secondaryLabel,
            data: props.secondaryValues,
            borderColor: props.secondaryColor,
            backgroundColor: toAlphaColor(props.secondaryColor, 0.1),
            borderWidth: 3,
            tension: 0.4,
            fill: true,
            pointRadius: 4,
            pointHoverRadius: 6,
            pointBackgroundColor: props.secondaryColor,
        });
    }

    chartInstance = new Chart(canvasRef.value, {
        type: 'line',
        data: {
            labels: props.labels,
            datasets,
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                intersect: false,
                mode: 'index',
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    padding: 10,
                    titleFont: { size: 12, weight: 'bold' },
                    bodyFont: { size: 12 },
                    callbacks: {
                        label: (ctx) => `${ctx.dataset.label}: ${formatTooltipValue(ctx.parsed.y)}`,
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: '#64748b', font: { size: 10 } },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(0, 0, 0, 0.05)' },
                    ticks: {
                        color: '#64748b',
                        font: { size: 10 },
                        maxTicksLimit: 5,
                        callback: (value) => {
                            if (props.valueFormat === 'number') return value;
                            return 'Rp ' + new Intl.NumberFormat('id-ID', {
                                notation: 'compact',
                                compactDisplay: 'short',
                            }).format(value);
                        },
                    },
                },
            },
        },
    });
};

onMounted(buildChart);
watch(() => [props.labels, props.values, props.secondaryValues], buildChart, { deep: true });
onBeforeUnmount(() => {
    if (chartInstance) chartInstance.destroy();
});
</script>

<template>
    <div>
        <div class="relative h-44 w-full">
            <canvas ref="canvasRef"></canvas>
        </div>
        <div v-if="hasSecondary" class="mt-2.5 flex justify-center gap-5 text-[11px] text-slate-600">
            <div class="flex items-center">
                <span class="mr-1.5 h-3 w-3 rounded" :style="{ backgroundColor: strokeColor }"></span>
                <span>{{ seriesLabel }}</span>
            </div>
            <div class="flex items-center">
                <span class="mr-1.5 h-3 w-3 rounded" :style="{ backgroundColor: secondaryColor }"></span>
                <span>{{ secondaryLabel }}</span>
            </div>
        </div>
    </div>
</template>
