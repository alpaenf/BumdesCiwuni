<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Chart, DoughnutController, ArcElement, Tooltip, Legend } from 'chart.js';

Chart.register(DoughnutController, ArcElement, Tooltip, Legend);

const props = defineProps({
    financialTable: {
        type: Array,
        default: () => [],
    },
});

const canvasRef = ref(null);
let chartInstance = null;

const total = computed(() =>
    props.financialTable.reduce((acc, row) => acc + Math.max(0, Number(row.pendapatan || 0)), 0),
);

const formatCurrency = (val) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(val || 0);

const buildChart = () => {
    if (!canvasRef.value) return;
    if (chartInstance) chartInstance.destroy();

    const values = props.financialTable.map((row) => Math.max(0, Number(row.pendapatan || 0)));
    const labels = props.financialTable.map((row) => row.nama.replace(/^Unit\s+/i, ''));
    const isZero = total.value <= 0;

    chartInstance = new Chart(canvasRef.value, {
        type: 'doughnut',
        data: {
            labels,
            datasets: [
                {
                    data: isZero ? [1] : values,
                    backgroundColor: isZero
                        ? ['#e2e8f0']
                        : ['#1e3a8a', '#2563eb', '#15803d', '#0f766e'],
                    borderWidth: 2,
                    borderColor: '#ffffff',
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '68%',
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
                    enabled: !isZero,
                    callbacks: {
                        label: (ctx) => {
                            const val = Number(ctx.raw || 0);
                            const pct = total.value > 0 ? ((val / total.value) * 100).toFixed(1) : '0';
                            return ` ${ctx.label}: ${formatCurrency(val)} (${pct}%)`;
                        },
                    },
                },
            },
        },
    });
};

onMounted(buildChart);
watch(() => props.financialTable, buildChart, { deep: true });
onBeforeUnmount(() => {
    if (chartInstance) chartInstance.destroy();
});
</script>

<template>
    <div class="relative h-64 w-full">
        <canvas ref="canvasRef"></canvas>
        <div
            v-if="total <= 0"
            class="pointer-events-none absolute inset-0 flex items-center justify-center pb-8"
        >
            <span class="text-xs font-medium text-slate-500">Belum ada pendapatan tercatat</span>
        </div>
    </div>
</template>
