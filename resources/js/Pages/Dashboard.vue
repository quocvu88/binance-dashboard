<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import Card from 'primevue/card';
import Select from 'primevue/select';
import Button from 'primevue/button';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import TokenIcon from '@/Components/TokenIcon.vue';
import { ref, computed } from 'vue';
import { formatCurrency, formatNumber, getNumberColorClass, getPnLColorClass } from '@/utils/formatters';

const props = defineProps({
    accounts: Array,
    all_accounts_summary: Array,
    filters: Object,
    kpis: Object,
    charts: Object,
    portfolio: Array,
});

const accountsDropdown = computed(() => {
    return [{ id: 'All', name: 'All Accounts' }, ...props.accounts];
});
const selectedAccount = ref(props.filters.account_id || 'All');

const isSyncing = ref(false);

const applyFilters = () => {
    router.get(route('dashboard'), {
        account_id: selectedAccount.value,
    }, { preserveState: true, preserveScroll: true });
};

const triggerSync = () => {
    isSyncing.value = true;
    const url = selectedAccount.value === 'All' 
        ? route('system.sync.all') 
        : route('system.sync.account', selectedAccount.value);
        
    router.post(url, {}, {
        preserveScroll: true,
        onFinish: () => {
            isSyncing.value = false;
            applyFilters();
        }
    });
};

// Chart Configurations
const pnlChartOptions = computed(() => ({
    chart: { type: 'area', background: 'transparent', toolbar: { show: false } },
    colors: ['#10B981'],
    dataLabels: { enabled: false },
    stroke: { curve: 'smooth', width: 2 },
    xaxis: { categories: props.charts.categories, labels: { style: { cssClass: 'text-xs text-slate-500 font-sans' } } },
    yaxis: { labels: { formatter: (value) => { return (value > 1000 ? (value / 1000).toFixed(1) + "K" : value) }, style: { cssClass: 'text-xs text-slate-500 font-sans' } } },
    fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.4, opacityTo: 0.05 } },
    grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
    theme: { mode: 'light' }
}));
const pnlSeries = computed(() => props.charts.pnl_series);

const valueChartOptions = computed(() => ({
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
const valueSeries = computed(() => props.charts.value_series);

const topAssets = computed(() => {
    return props.portfolio.sort((a, b) => b.market_value - a.market_value).slice(0, 5);
});

const allocationChartOptions = computed(() => ({
    chart: { type: 'donut', background: 'transparent' },
    labels: props.charts.allocation_labels,
    colors: ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6'],
    plotOptions: { pie: { donut: { size: '75%', labels: { show: true, total: { show: true, label: 'Total', formatter: function (w) { return '$' + w.globals.seriesTotals.reduce((a, b) => a + b, 0).toLocaleString(undefined, {maximumFractionDigits: 0}) } } } } } },
    dataLabels: { enabled: false },
    legend: { show: false },
    stroke: { width: 0 },
    theme: { mode: 'light' }
}));
const allocationSeries = computed(() => props.charts.allocation_series);
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <!-- Header area matching design -->
        <template #header>
            Dashboard
        </template>
        <template #headerActions>
            <div class="flex flex-col sm:flex-row w-full sm:w-auto gap-2">
                <Select v-model="selectedAccount" :options="accountsDropdown" optionLabel="name" optionValue="id" class="w-full sm:w-48 bg-white" placeholder="All Accounts" @change="applyFilters" />
                <Button :icon="isSyncing ? 'pi pi-spin pi-spinner' : 'pi pi-sync'" @click="triggerSync" :disabled="isSyncing" outlined class="bg-white w-full sm:w-auto" label="Sync" />
            </div>
        </template>

        <!-- KPI Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="flex items-center justify-between text-xs text-slate-500 mb-2">
                        <div class="flex items-center gap-2">
                            <i class="pi pi-wallet"></i> Estimated Balance
                        </div>
                        <i class="pi pi-eye cursor-pointer hover:text-slate-700"></i>
                    </div>
                    <div class="text-2xl font-bold text-right" :class="getNumberColorClass(props.kpis.total_portfolio_value)">
                        {{ formatCurrency(props.kpis.total_portfolio_value) }}
                    </div>
                </template>
            </Card>

            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="flex items-center justify-between text-xs text-slate-500 mb-2">
                        <div class="flex items-center gap-2">
                            <i class="pi pi-chart-line"></i> Total PnL
                        </div>
                    </div>
                    <div class="flex items-baseline gap-2 justify-end">
                        <div class="text-xl font-bold" :class="getPnLColorClass(props.kpis.total_pnl)">
                            {{ formatCurrency(props.kpis.total_pnl) }}
                        </div>
                    </div>
                    <div class="text-xs font-medium text-right mt-1" :class="getPnLColorClass(props.kpis.total_pnl)">
                        {{ props.kpis.cost_basis > 0 ? (props.kpis.total_pnl > 0 ? '+' : '') + ((props.kpis.total_pnl / props.kpis.cost_basis) * 100).toFixed(2) + '%' : '0.00%' }}
                    </div>
                </template>
            </Card>

            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="flex items-center justify-between text-xs text-slate-500 mb-2">
                        <div class="flex items-center gap-2">
                            <i class="pi pi-gift text-purple-500"></i> Earn Rewards
                        </div>
                    </div>
                    <div class="text-xl font-bold text-right text-purple-600 dark:text-purple-400">
                        {{ formatCurrency(props.kpis.total_earn_rewards) }}
                    </div>
                </template>
            </Card>

            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="flex items-center justify-between text-xs text-slate-500 mb-2">
                        <div class="flex items-center gap-2">
                            <i class="pi pi-check-circle"></i> Realized PnL
                        </div>
                    </div>
                    <div class="text-xl font-bold text-right" :class="getPnLColorClass(props.kpis.realized_pnl)">
                        {{ formatCurrency(props.kpis.realized_pnl) }}
                    </div>
                </template>
            </Card>
            
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="flex items-center justify-between text-xs text-slate-500 mb-2">
                        <div class="flex items-center gap-2">
                            <i class="pi pi-clock"></i> Unrealized PnL
                        </div>
                    </div>
                    <div class="text-xl font-bold text-right" :class="getPnLColorClass(props.kpis.unrealized_pnl)">
                        {{ formatCurrency(props.kpis.unrealized_pnl) }}
                    </div>
                </template>
            </Card>

            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="flex items-center justify-between text-xs text-slate-500 mb-2">
                        <div class="flex items-center gap-2">
                            <i class="pi pi-receipt"></i> Total Fees
                        </div>
                    </div>
                    <div class="text-xl font-bold text-slate-600 dark:text-slate-300 text-right">
                        {{ formatCurrency(-Math.abs(props.kpis.total_fees)) }}
                    </div>
                </template>
            </Card>
        </div>

        <!-- Row 1: Charts -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <!-- Value Chart -->
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #title>
                    <div class="text-base font-semibold mb-4">Historical Portfolio Value</div>
                </template>
                <template #content>
                    <div class="h-64">
                        <apexchart type="area" height="100%" :options="valueChartOptions" :series="valueSeries"></apexchart>
                    </div>
                </template>
            </Card>

            <!-- PnL Chart -->
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #title>
                    <div class="text-base font-semibold mb-4">Historical PnL Trend</div>
                </template>
                <template #content>
                    <div class="h-64">
                        <apexchart type="area" height="100%" :options="pnlChartOptions" :series="pnlSeries"></apexchart>
                    </div>
                </template>
            </Card>
        </div>

        <!-- Row 2: Tables -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <!-- All Accounts Summary (Unfiltered) -->
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #title>
                    <div class="text-sm font-semibold mb-2">Accounts Overview</div>
                </template>
                <template #content>
                    <div class="overflow-x-auto">
                        <DataTable :value="props.all_accounts_summary" stripedRows class="text-sm" tableStyle="min-width: 40rem">
                            <Column field="name" header="Account Name" class="font-medium">
                            <template #body="slotProps">
                                <div class="flex items-center">
                                    <div class="w-8 h-8 bg-slate-100 dark:bg-slate-700 rounded-full flex items-center justify-center mr-3">
                                        <i class="pi pi-star-fill text-yellow-500"></i>
                                    </div>
                                    <span class="font-bold text-slate-800 dark:text-slate-200">{{ slotProps.data.name }}</span>
                                </div>
                            </template>
                        </Column>
                        <Column field="spot_value" bodyClass="text-right" headerClass="text-right text-right-forced">
                            <template #header><div class="w-full text-right">Spot Value</div></template>
                            <template #body="slotProps"><div class="w-full text-right">{{ formatCurrency(slotProps.data.spot_value) }}</div></template>
                        </Column>
                        <Column field="earn_value" bodyClass="text-right" headerClass="text-right text-right-forced">
                            <template #header><div class="w-full text-right">Earn Value</div></template>
                            <template #body="slotProps"><div class="w-full text-right">{{ formatCurrency(slotProps.data.earn_value) }}</div></template>
                        </Column>
                        <Column field="total_value" bodyClass="text-right font-medium text-blue-600 dark:text-blue-400" headerClass="text-right text-right-forced">
                            <template #header><div class="w-full text-right">Total Value</div></template>
                            <template #body="slotProps"><div class="w-full text-right">{{ formatCurrency(slotProps.data.total_value) }}</div></template>
                        </Column>
                    </DataTable>
                    </div>
                </template>
            </Card>

            <!-- Top Assets Box -->
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #title>
                    <div class="flex justify-between items-center text-sm font-semibold mb-2">
                        <span>Top Assets</span>
                        <a href="/portfolio" class="text-blue-500 text-xs font-normal hover:underline">View All</a>
                    </div>
                </template>
                <template #content>
                    <div class="space-y-4 max-h-[250px] overflow-y-auto pr-2">
                        <!-- Column Headers -->
                        <div class="flex justify-between items-center text-xs text-slate-400 pb-2 border-b border-slate-100">
                            <div class="w-[30%]">Asset</div>
                            <div class="w-[25%] text-right">Market Value</div>
                            <div class="w-[25%] text-right">Earn Rewards</div>
                            <div class="w-[20%] text-right">PnL %</div>
                        </div>
                        <div v-for="item in topAssets" :key="item.asset" class="flex justify-between items-center text-sm border-b border-slate-50 pb-2 last:border-0">
                            <div class="flex items-center gap-3 w-[30%]">
                                <TokenIcon :asset="item.asset" size="md" />
                                <div class="font-medium">{{ item.asset }}</div>
                            </div>
                            <div class="w-[25%] text-right">
                                <div>{{ formatCurrency(item.market_value) }}</div>
                                <div class="text-[10px] text-slate-400">{{ formatNumber(item.total_quantity, {minDecimals: 4}) }}</div>
                            </div>
                            <div class="w-[25%] text-right text-purple-600 dark:text-purple-400 font-medium">
                                {{ formatCurrency(item.earn_usdt) }}
                            </div>
                            <div class="w-[20%] text-right font-medium" :class="getPnLColorClass(item.pnl_percent)">
                                {{ item.pnl_percent > 0 ? '+' : '' }}{{ item.pnl_percent.toFixed(2) }}%
                            </div>
                        </div>
                        <div v-if="!topAssets || topAssets.length === 0" class="h-full flex items-center justify-center text-slate-400 py-10">
                            No assets in portfolio
                        </div>
                    </div>
                </template>
            </Card>
        </div>

    </AuthenticatedLayout>
</template>
