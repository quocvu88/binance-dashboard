<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import Card from 'primevue/card';
import Select from 'primevue/select';
import DatePicker from 'primevue/datepicker';
import Button from 'primevue/button';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Tag from 'primevue/tag';
import { ref, computed } from 'vue';

const props = defineProps({
    accounts: Array,
    filters: Object,
    kpis: Object,
    charts: Object,
    portfolio: Array,
});

const accountsDropdown = computed(() => {
    return [{ id: 'All', name: 'All Accounts' }, ...props.accounts];
});
const selectedAccount = ref(props.filters.account_id || 'All');
const dateRange = ref(props.filters.date_range);

const applyFilters = () => {
    router.get(route('dashboard'), {
        account_id: selectedAccount.value,
    }, { preserveState: true, preserveScroll: true });
};

// Chart Configurations
const portfolioChartOptions = computed(() => ({
    chart: { type: 'area', background: 'transparent', toolbar: { show: false } },
    colors: ['#3B82F6'],
    dataLabels: { enabled: false },
    stroke: { curve: 'smooth', width: 2 },
    xaxis: { categories: props.charts.categories, labels: { style: { cssClass: 'text-xs text-slate-500 font-sans' } } },
    yaxis: { labels: { formatter: (value) => { return (value > 1000 ? (value / 1000).toFixed(1) + "K" : value) }, style: { cssClass: 'text-xs text-slate-500 font-sans' } } },
    fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.4, opacityTo: 0.05 } },
    grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
    theme: { mode: 'light' }
}));
const portfolioSeries = computed(() => props.charts.series);

// Note: Using the portfolio data directly for the accounts summary table for simplicity 
// (or we can add top gainers/losers logic later)
const topAssets = computed(() => {
    return props.portfolio.sort((a, b) => b.market_value - a.market_value).slice(0, 5);
});

const allocationOptions = computed(() => ({
    chart: { type: 'donut' },
    labels: props.charts.allocation_labels,
    colors: ['#3B82F6', '#6366F1', '#8B5CF6', '#10B981', '#F59E0B', '#F97316'],
    plotOptions: { pie: { donut: { size: '75%', labels: { show: true, name: { show: true, fontSize: '12px', color: '#64748b' }, value: { show: true, fontSize: '18px', fontWeight: 'bold' }, total: { show: true, showAlways: true, label: 'Total', formatter: function (w) { return "$" + props.kpis.total_portfolio_value.toLocaleString() } } } } } },
    dataLabels: { enabled: false },
    legend: { show: false }
}));
const allocationSeries = computed(() => props.charts.allocation_series);

const formatCurrency = (val) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(val);
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <!-- Header area matching design -->
        <template #header>
            Dashboard
        </template>
        <template #headerActions>
            <Select v-model="selectedAccount" :options="accounts" class="w-48 bg-white" placeholder="All Accounts" />
            <DatePicker v-model="dateRange" selectionMode="range" placeholder="01/05/2024 - 31/05/2024" class="w-64 bg-white" showIcon iconDisplay="input" />
            <Button icon="pi pi-sync" outlined class="bg-white" />
            <Button icon="pi pi-sliders-h" label="Customize" outlined class="bg-white" />
        </template>

        <!-- KPI Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="flex items-center justify-between text-xs text-slate-500 mb-2">
                        <span>Total Portfolio Value <i class="pi pi-info-circle ml-1"></i></span>
                        <i class="pi pi-wallet text-blue-500 bg-blue-50 p-1 rounded"></i>
                    </div>
                    <div class="text-right">
                        <div class="text-xl font-bold mb-1">$ {{ kpis.total_portfolio_value.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</div>
                        <div class="text-xs text-slate-400">≈ {{ kpis.total_portfolio_value.toLocaleString(undefined, {minimumFractionDigits: 2}) }} USDT</div>
                    </div>
                </template>
            </Card>
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="flex items-center justify-between text-xs text-slate-500 mb-2">
                        <span>Total PnL <i class="pi pi-info-circle ml-1"></i></span>
                        <i class="pi pi-shield text-emerald-500 bg-emerald-50 p-1 rounded"></i>
                    </div>
                    <div class="text-right">
                        <div class="text-xl font-bold mb-1" :class="kpis.total_pnl >= 0 ? 'text-emerald-500' : 'text-red-500'">{{ kpis.total_pnl >= 0 ? '+' : '' }} $ {{ Math.abs(kpis.total_pnl).toLocaleString(undefined, {minimumFractionDigits: 2}) }}</div>
                        <div class="text-xs text-slate-400">All time</div>
                    </div>
                </template>
            </Card>
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="flex items-center justify-between text-xs text-slate-500 mb-2">
                        <span>Realized PnL <i class="pi pi-info-circle ml-1"></i></span>
                        <i class="pi pi-chart-line text-emerald-500 bg-emerald-50 p-1 rounded"></i>
                    </div>
                    <div class="text-right">
                        <div class="text-xl font-bold mb-1" :class="kpis.realized_pnl >= 0 ? 'text-emerald-500' : 'text-red-500'">{{ kpis.realized_pnl >= 0 ? '+' : '' }} $ {{ Math.abs(kpis.realized_pnl).toLocaleString(undefined, {minimumFractionDigits: 2}) }}</div>
                        <div class="text-xs text-slate-400">All time</div>
                    </div>
                </template>
            </Card>
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="flex items-center justify-between text-xs text-slate-500 mb-2">
                        <span>Unrealized PnL <i class="pi pi-info-circle ml-1"></i></span>
                        <i class="pi pi-layer-group text-emerald-500 bg-emerald-50 p-1 rounded"></i>
                    </div>
                    <div class="text-right">
                        <div class="text-xl font-bold mb-1" :class="kpis.unrealized_pnl >= 0 ? 'text-emerald-500' : 'text-red-500'">{{ kpis.unrealized_pnl >= 0 ? '+' : '' }} $ {{ Math.abs(kpis.unrealized_pnl).toLocaleString(undefined, {minimumFractionDigits: 2}) }}</div>
                        <div class="text-xs text-slate-400">All time</div>
                    </div>
                </template>
            </Card>
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="flex items-center justify-between text-xs text-slate-500 mb-2">
                        <span>Total Cost Basis <i class="pi pi-info-circle ml-1"></i></span>
                        <i class="pi pi-clock text-blue-500 bg-blue-50 p-1 rounded"></i>
                    </div>
                    <div class="text-right">
                        <div class="text-xl font-bold mb-1">$ {{ kpis.cost_basis.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</div>
                        <div class="text-xs text-slate-400 opacity-0">-</div>
                    </div>
                </template>
            </Card>
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="flex items-center justify-between text-xs text-slate-500 mb-2">
                        <span>Fees (All time) <i class="pi pi-info-circle ml-1"></i></span>
                        <i class="pi pi-receipt text-yellow-500 bg-yellow-50 p-1 rounded"></i>
                    </div>
                    <div class="text-right">
                        <div class="text-xl font-bold text-red-500 mb-1">- $ {{ Math.abs(kpis.total_fees).toLocaleString(undefined, {minimumFractionDigits: 2}) }}</div>
                        <div class="text-xs text-slate-400 opacity-0">-</div>
                    </div>
                </template>
            </Card>
        </div>

        <!-- Middle Charts Row -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #title>
                    <div class="flex justify-between items-center text-sm font-semibold">
                        <span>Portfolio PnL Over Time <i class="pi pi-info-circle text-slate-400 ml-1 text-xs"></i></span>
                    </div>
                </template>
                <template #content>
                    <div class="h-[250px]"><apexchart type="area" height="100%" :options="portfolioChartOptions" :series="portfolioSeries"></apexchart></div>
                </template>
            </Card>
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #title>
                    <div class="flex justify-between items-center text-sm font-semibold">
                        <span>PnL by Account <i class="pi pi-info-circle text-slate-400 ml-1 text-xs"></i></span>
                        <Select modelValue="USDT" :options="['USDT', 'BTC']" class="w-24 text-xs h-8" />
                    </div>
                </template>
                <template #content>
                    <div class="h-[250px] flex items-center justify-center text-slate-400">Coming soon</div>
                </template>
            </Card>
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #title>
                    <div class="flex justify-between items-center text-sm font-semibold">
                        <span>Asset Allocation (By Market Value) <i class="pi pi-info-circle text-slate-400 ml-1 text-xs"></i></span>
                    </div>
                </template>
                <template #content>
                    <div class="flex items-center h-[250px]">
                        <div class="w-1/2 h-full"><apexchart type="donut" height="100%" :options="allocationOptions" :series="allocationSeries"></apexchart></div>
                        <div class="w-1/2 pl-4 flex flex-col justify-center space-y-2 text-xs">
                            <div v-for="(val, idx) in allocationSeries" :key="idx" class="flex justify-between items-center">
                                <div class="flex items-center"><span class="w-2 h-2 rounded-full mr-2" :style="{ backgroundColor: allocationOptions.colors[idx] }"></span>{{ allocationOptions.labels[idx] }}</div>
                                <div class="font-medium">$&nbsp;{{ val.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}) }}</div>
                            </div>
                        </div>
                    </div>
                </template>
            </Card>
        </div>

        <!-- Bottom Row 1 (Gainers, Losers, Heatmap, Overview) -->
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 mb-6">
            <!-- Top Assets -->
            <Card class="col-span-2 bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #title>
                    <div class="text-sm font-semibold text-blue-500"><i class="pi pi-star mr-1"></i> Top Assets in Portfolio</div>
                </template>
                <template #content>
                    <table class="w-full text-xs text-left text-slate-600 dark:text-slate-300">
                        <thead><tr class="border-b border-slate-100 dark:border-slate-700"><th class="pb-2 font-medium">Asset</th><th class="pb-2 font-medium text-right">Price</th><th class="pb-2 font-medium text-right">Qty</th><th class="pb-2 font-medium text-right">Market Value</th></tr></thead>
                        <tbody>
                            <tr v-for="item in topAssets" :key="item.asset" class="border-b border-slate-50 dark:border-slate-750 last:border-0">
                                <td class="py-2 flex items-center font-medium"><div class="w-5 h-5 rounded-full flex items-center justify-center mr-2 text-[10px] bg-blue-500 text-white">{{ item.asset.charAt(0) }}</div>{{ item.asset }}</td>
                                <td class="py-2 text-right">${{ item.current_price.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</td>
                                <td class="py-2 text-right">{{ item.total_quantity.toLocaleString(undefined, {minimumFractionDigits: 4}) }}</td>
                                <td class="py-2 text-right">${{ item.market_value.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </template>
            </Card>
            
            <!-- Heatmap Placeholder -->
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #title>
                    <div class="text-sm font-semibold">PnL Heatmap (By Asset) <i class="pi pi-info-circle text-slate-400 ml-1 text-xs"></i></div>
                </template>
                <template #content>
                    <div class="grid grid-cols-3 gap-1 h-[170px] text-[10px] text-white font-medium text-center overflow-hidden">
                        <div v-for="item in props.portfolio" :key="item.asset" 
                             :class="[
                                'flex flex-col justify-center items-center rounded-sm transition-all hover:opacity-80 cursor-default',
                                item.pnl_percent >= 10 ? 'bg-emerald-400 text-white' : 
                                item.pnl_percent >= 5 ? 'bg-emerald-300 text-emerald-900' : 
                                item.pnl_percent > 0 ? 'bg-emerald-100 text-emerald-800' : 
                                item.pnl_percent <= -10 ? 'bg-red-400 text-white' : 
                                item.pnl_percent <= -5 ? 'bg-red-300 text-red-900' : 
                                item.pnl_percent < 0 ? 'bg-red-100 text-red-800' : 'bg-slate-200 text-slate-600'
                             ]">
                            <div class="font-bold text-xs">{{ item.asset }}</div>
                            <div>{{ item.pnl_percent > 0 ? '+' : '' }}{{ item.pnl_percent.toFixed(2) }}%</div>
                        </div>
                        <div v-if="!props.portfolio || props.portfolio.length === 0" class="col-span-3 h-full flex items-center justify-center text-slate-400 bg-slate-50 dark:bg-slate-900/50">
                            No assets in portfolio
                        </div>
                    </div>
                </template>
            </Card>

            <!-- Total PnL Overview -->
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #title>
                    <div class="flex justify-between items-center text-sm font-semibold">
                        <span>Total PnL Overview <i class="pi pi-info-circle text-slate-400 ml-1 text-xs"></i></span>
                    </div>
                </template>
                <template #content>
                    <div class="flex h-[170px] items-center text-xs">
                        <div class="w-1/2 relative flex items-center justify-center">
                            <!-- CSS Semi-circle (Placeholder Visual) -->
                            <div class="w-32 h-16 overflow-hidden relative opacity-30">
                                <div class="w-32 h-32 rounded-full border-[12px] border-emerald-500 absolute top-0 left-0 border-b-transparent border-r-transparent rotate-45"></div>
                                <div class="w-32 h-32 rounded-full border-[12px] border-blue-500 absolute top-0 left-0 border-t-transparent border-l-transparent rotate-45" style="clip-path: polygon(50% 50%, 100% 100%, 100% 50%)"></div>
                            </div>
                            <div class="absolute bottom-0 text-center">
                                <div class="text-slate-500 text-[10px]">Total PnL</div>
                                <div :class="props.kpis.total_pnl >= 0 ? 'text-emerald-500' : 'text-red-500'" class="font-bold text-lg">
                                    {{ props.kpis.total_pnl >= 0 ? '+' : '-' }} ${{ Math.abs(props.kpis.total_pnl).toLocaleString(undefined, {minimumFractionDigits: 2}) }}
                                </div>
                                <div :class="props.kpis.total_pnl >= 0 ? 'text-emerald-500' : 'text-red-500'" class="text-[10px]">
                                    {{ props.kpis.total_pnl >= 0 ? '+' : '' }}{{ props.kpis.cost_basis > 0 ? ((props.kpis.total_pnl / props.kpis.cost_basis) * 100).toFixed(2) : 0 }}%
                                </div>
                            </div>
                        </div>
                        <div class="w-1/2 space-y-3">
                            <div class="flex justify-between items-center">
                                <div class="text-slate-500">Realized PnL</div>
                                <div class="font-medium text-right" :class="props.kpis.realized_pnl >= 0 ? 'text-emerald-500' : 'text-red-500'">
                                    {{ props.kpis.realized_pnl >= 0 ? '+' : '-' }} ${{ Math.abs(props.kpis.realized_pnl).toLocaleString(undefined, {minimumFractionDigits: 2}) }}
                                </div>
                            </div>
                            <div class="flex justify-between items-center">
                                <div class="text-slate-500">Unrealized PnL</div>
                                <div class="font-medium text-right" :class="props.kpis.unrealized_pnl >= 0 ? 'text-emerald-500' : 'text-red-500'">
                                    {{ props.kpis.unrealized_pnl >= 0 ? '+' : '-' }} ${{ Math.abs(props.kpis.unrealized_pnl).toLocaleString(undefined, {minimumFractionDigits: 2}) }}
                                </div>
                            </div>
                            <div class="flex justify-between items-center">
                                <div class="text-slate-500">Total Fees</div>
                                <div class="font-medium text-slate-500 dark:text-slate-400 text-right">
                                    - ${{ Math.abs(props.kpis.total_fees).toLocaleString(undefined, {minimumFractionDigits: 2}) }}
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </Card>
        </div>

        <!-- Portfolio Summary -->
        <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
            <template #title>
                <div class="text-base font-semibold mb-2">Portfolio Summary</div>
            </template>
            <template #content>
                <DataTable :value="portfolio" stripedRows tableStyle="min-width: 50rem" class="text-sm">
                    <Column field="asset" header="Asset" class="font-medium">
                        <template #body="slotProps">
                            <div class="flex items-center">
                                <div class="w-6 h-6 rounded-full flex items-center justify-center mr-2 text-[10px] bg-slate-200 text-slate-700">{{ slotProps.data.asset.charAt(0) }}</div> {{ slotProps.data.asset }}
                            </div>
                        </template>
                    </Column>
                    <Column field="total_quantity" header="Quantity" bodyClass="text-right" headerClass="text-right">
                        <template #body="slotProps">{{ slotProps.data.total_quantity.toLocaleString(undefined, {minimumFractionDigits: 4}) }}</template>
                    </Column>
                    <Column field="current_price" header="Price" bodyClass="text-right" headerClass="text-right">
                        <template #body="slotProps">$ {{ slotProps.data.current_price.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</template>
                    </Column>
                    <Column field="average_cost" header="Avg Cost" bodyClass="text-right" headerClass="text-right">
                        <template #body="slotProps">$ {{ slotProps.data.average_cost.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</template>
                    </Column>
                    <Column field="market_value" header="Market Value" bodyClass="text-right" headerClass="text-right">
                        <template #body="slotProps">$ {{ slotProps.data.market_value.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</template>
                    </Column>
                    <Column field="total_pnl" header="Total PnL" bodyClass="text-right" headerClass="text-right">
                        <template #body="slotProps">
                            <span :class="slotProps.data.total_pnl >= 0 ? 'text-emerald-500' : 'text-red-500'">
                                {{ slotProps.data.total_pnl >= 0 ? '+' : '' }} $ {{ Math.abs(slotProps.data.total_pnl).toFixed(2) }}
                            </span>
                        </template>
                    </Column>
                    <Column field="pnl_percent" header="PnL %" bodyClass="text-right" headerClass="text-right">
                        <template #body="slotProps">
                            <span :class="slotProps.data.pnl_percent >= 0 ? 'text-emerald-500' : 'text-red-500'">
                                {{ slotProps.data.pnl_percent >= 0 ? '+' : '' }}{{ slotProps.data.pnl_percent.toFixed(2) }}%
                            </span>
                        </template>
                    </Column>
                </DataTable>
            </template>
        </Card>
    </AuthenticatedLayout>
</template>
