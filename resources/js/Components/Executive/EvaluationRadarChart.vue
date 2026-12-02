<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import {
    Chart,
    RadarController,
    RadialLinearScale,
    PointElement,
    LineElement,
    Filler,
    Tooltip,
    Legend,
} from 'chart.js';

Chart.register(
    RadarController,
    RadialLinearScale,
    PointElement,
    LineElement,
    Filler,
    Tooltip,
    Legend,
);

const props = defineProps({
    scores: {
        type: Array,
        default: () => [],
    },
});

const canvasRef = ref(null);
let chartInstance = null;

const buildChart = () => {
    if (!canvasRef.value) return;
    if (chartInstance) chartInstance.destroy();

    const labels = props.scores.map((item) => item.label);
    const values = props.scores.map((item) => Number(item.skor || 0));

    chartInstance = new Chart(canvasRef.value, {
        type: 'radar',
        data: {
            labels,
            datasets: [
                {
                    label: 'Skor Penilaian (1-5)',
                    data: values,
                    borderColor: '#1e3a8a',
                    backgroundColor: 'rgba(30, 58, 138, 0.16)',
                    borderWidth: 2,
                    pointBackgroundColor: '#1e3a8a',
                    pointRadius: 3.5,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                r: {
                    min: 0,
                    max: 5,
                    ticks: {
                        stepSize: 1,
                        color: '#475569',
                        backdropColor: 'transparent',
                        font: { size: 10 },
                    },
                    grid: { color: '#cbd5e1' },
                    angleLines: { color: '#e2e8f0' },
                    pointLabels: {
                        color: '#1e293b',
                        font: { size: 11, weight: '600' },
                    },
                },
            },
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
        },
    });
};

onMounted(buildChart);
watch(() => props.scores, buildChart, { deep: true });
onBeforeUnmount(() => {
    if (chartInstance) chartInstance.destroy();
});
</script>

<template>
    <div class="relative h-64 w-full">
        <canvas ref="canvasRef" aria-label="Grafik radar penilaian lima aspek administrasi BUMDes" role="img"></canvas>
    </div>
</template>
