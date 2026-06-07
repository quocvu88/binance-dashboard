<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import Card from 'primevue/card';
import Select from 'primevue/select';
import DatePicker from 'primevue/datepicker';
import Button from 'primevue/button';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import ColumnGroup from 'primevue/columngroup';
import Row from 'primevue/row';
import { ref, computed } from 'vue';

const props = defineProps({
    accounts: Array,
    assets: Array,
    filters: Object,
    kpis: Object,
    charts: Object,
    pnlByAsset: Array,
    breakdown: Object,
});

const accountsDropdown = computed(() => {
    return [{ id: 'All', name: 'All Accounts' }, ...props.accounts];
});

const selectedAccount = ref(props.filters.account_id || 'All');
const dateRange = ref(props.filters.date_range || null);
const activeTab = ref('Overview');
const tabs = ['Overview', 'Daily PnL', 'Monthly PnL', 'By Asset', 'By Account', 'By Market', 'Trade Analysis'];

const applyFilters = () => {
    router.get(route('pnl-report'), {
        account_id: selectedAccount.value,
        date_range: dateRange.value, // will need proper date formatting
    }, { preserveState: true, preserveScroll: true });
};

// Chart Options for PnL Overview
const pnlChartOptions = computed(() => ({
    chart: { type: 'line', stacked: true, toolbar: { show: false } },
    colors: ['#10B981', '#8B5CF6', '#3B82F6'], // Green for Realized, Purple for Unrealized, Blue for Total
    stroke: { width: [0, 0, 2], curve: 'smooth' }, // No stroke for bars, stroke for line
    plotOptions: { bar: { columnWidth: '50%' } },
    xaxis: { categories: props.charts.categories },
    yaxis: { labels: { formatter: (value) => { return value.toLocaleString() } } },
    dataLabels: { enabled: false },
    legend: { position: 'top', horizontalAlign: 'left' }
}));

const pnlChartSeries = computed(() => [
    { name: 'Realized PnL (USDT)', type: 'bar', data: props.charts.realized },
    { name: 'Unrealized PnL (USDT)', type: 'bar', data: props.charts.unrealized },
    { name: 'Total PnL (USDT)', type: 'line', data: props.charts.total }
]);

const computedPnlByAsset = computed(() => {
    return props.pnlByAsset || [];
});

</script>

<template>
    <Head title="PnL Report" />

    <AuthenticatedLayout>
        <template #header>
            PnL Report
        </template>
        <template #headerActions>
            <Select v-model="selectedAccount" :options="accountsDropdown" optionLabel="name" optionValue="id" class="w-36 bg-white text-xs h-9" placeholder="All Accounts" @change="applyFilters" />
            <DatePicker v-model="dateRange" selectionMode="range" placeholder="Select dates" class="w-56 bg-white text-xs h-9" showIcon iconDisplay="input" />
            <Button icon="pi pi-download" label="Export" outlined class="bg-white text-xs h-9" />
        </template>

        <!-- KPI Cards -->
        <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="flex items-center justify-between">
                        <div class="w-12 h-12 rounded-full bg-emerald-50 text-emerald-500 flex items-center justify-center text-xl shrink-0">
                            <i class="pi pi-chart-line"></i>
                        </div>
                        <div class="text-right">
                            <div class="text-sm text-slate-500 mb-1">Total PnL (USDT)</div>
                            <div class="text-xl font-bold" :class="kpis.total_pnl >= 0 ? 'text-emerald-500' : 'text-red-500'">{{ kpis.total_pnl >= 0 ? '+' : '' }}{{ Math.abs(kpis.total_pnl).toLocaleString(undefined, {minimumFractionDigits: 2}) }}</div>
                        </div>
                    </div>
                </template>
            </Card>
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="flex items-center justify-between">
                        <div class="w-12 h-12 rounded-full bg-blue-50 text-blue-500 flex items-center justify-center text-xl shrink-0">
                            <i class="pi pi-chart-pie"></i>
                        </div>
                        <div class="text-right">
                            <div class="text-sm text-slate-500 mb-1">Realized PnL (USDT)</div>
                            <div class="text-xl font-bold" :class="kpis.realized_pnl >= 0 ? 'text-emerald-500' : 'text-red-500'">{{ kpis.realized_pnl >= 0 ? '+' : '' }}{{ Math.abs(kpis.realized_pnl).toLocaleString(undefined, {minimumFractionDigits: 2}) }}</div>
                        </div>
                    </div>
                </template>
            </Card>
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="flex items-center justify-between">
                        <div class="w-12 h-12 rounded-full bg-purple-50 text-purple-500 flex items-center justify-center text-xl shrink-0">
                            <i class="pi pi-layer-group"></i>
                        </div>
                        <div class="text-right">
                            <div class="text-sm text-slate-500 mb-1">Unrealized PnL (USDT)</div>
                            <div class="text-xl font-bold" :class="kpis.unrealized_pnl >= 0 ? 'text-emerald-500' : 'text-red-500'">{{ kpis.unrealized_pnl >= 0 ? '+' : '' }}{{ Math.abs(kpis.unrealized_pnl).toLocaleString(undefined, {minimumFractionDigits: 2}) }}</div>
                        </div>
                    </div>
                </template>
            </Card>
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="flex items-center justify-between">
                        <div class="w-12 h-12 rounded-full bg-yellow-50 text-yellow-500 flex items-center justify-center text-xl shrink-0">
                            <i class="pi pi-tag"></i>
                        </div>
                        <div class="text-right">
                            <div class="text-sm text-slate-500 mb-1">Total Fees (USDT)</div>
                            <div class="text-xl font-bold text-red-500">-{{ kpis.total_fees.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</div>
                        </div>
                    </div>
                </template>
            </Card>
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="flex items-center justify-between">
                        <div class="w-12 h-12 rounded-full bg-cyan-50 text-cyan-500 flex items-center justify-center text-xl shrink-0">
                            <i class="pi pi-bullseye"></i>
                        </div>
                        <div class="text-right">
                            <div class="text-sm text-slate-500 mb-1">Win Rate</div>
                            <div class="text-xl font-bold text-slate-800 dark:text-slate-200">{{ kpis.win_rate }}%</div>
                            <div class="text-xs text-slate-400">{{ kpis.total_trades }} trades</div>
                        </div>
                    </div>
                </template>
            </Card>
        </div>

        <!-- Tabs -->
        <div class="flex space-x-6 border-b border-slate-200 dark:border-slate-700 mb-6 px-2">
            <button v-for="tab in tabs" :key="tab" @click="activeTab = tab"
                :class="activeTab === tab ? 'text-blue-600 border-b-2 border-blue-600 font-medium' : 'text-slate-500 hover:text-slate-700 dark:hover:text-slate-300'"
                class="pb-3 text-sm transition-colors">
                {{ tab }}
            </button>
        </div>

        <div v-if="activeTab === 'Overview'">
            <!-- Overview Content -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
                <!-- Chart -->
                <div class="lg:col-span-2">
                    <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700 h-full">
                        <template #title>
                            <div class="flex justify-between items-center text-sm font-semibold">
                                <span>PnL Overview</span>
                                <div class="flex items-center space-x-4">
                                    <div class="flex space-x-1 bg-slate-100 dark:bg-slate-700 p-0.5 rounded text-[10px]">
                                        <span class="px-2 py-1 bg-white dark:bg-slate-600 rounded shadow-sm text-blue-600 cursor-pointer">PnL</span>
                                        <span class="px-2 py-1 text-slate-500 cursor-pointer hover:text-slate-800">PnL %</span>
                                    </div>
                                    <div class="flex space-x-2 text-xs font-normal">
                                        <span class="cursor-pointer text-slate-500 hover:text-slate-800">7D</span>
                                        <span class="cursor-pointer text-slate-500 hover:text-slate-800">30D</span>
                                        <span class="cursor-pointer text-slate-500 hover:text-slate-800">90D</span>
                                        <span class="cursor-pointer bg-blue-50 text-blue-600 px-2 rounded">1Y</span>
                                        <span class="cursor-pointer text-slate-500 hover:text-slate-800">All</span>
                                    </div>
                                </div>
                            </div>
                        </template>
                        <template #content>
                            <div class="h-[300px]"><apexchart type="line" height="100%" :options="pnlChartOptions" :series="pnlChartSeries"></apexchart></div>
                        </template>
                    </Card>
                </div>
                
                <!-- Breakdown -->
                <div>
                    <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700 h-full">
                        <template #title>
                            <div class="text-sm font-semibold mb-2">PnL Breakdown</div>
                        </template>
                        <template #content>
                            <div class="space-y-4 text-sm">
                                <div class="flex justify-between items-center"><span class="text-slate-500">Realized PnL</span><span class="font-medium" :class="kpis.realized_pnl >= 0 ? 'text-emerald-500' : 'text-red-500'">{{ kpis.realized_pnl >= 0 ? '+' : '' }}{{ Math.abs(kpis.realized_pnl).toLocaleString(undefined, {minimumFractionDigits: 2}) }} USDT</span></div>
                                <div class="flex justify-between items-center"><span class="text-slate-500">Unrealized PnL</span><span class="font-medium" :class="kpis.unrealized_pnl >= 0 ? 'text-emerald-500' : 'text-red-500'">{{ kpis.unrealized_pnl >= 0 ? '+' : '' }}{{ Math.abs(kpis.unrealized_pnl).toLocaleString(undefined, {minimumFractionDigits: 2}) }} USDT</span></div>
                                <div class="flex justify-between items-center pb-3 border-b border-slate-100 dark:border-slate-700"><span class="text-slate-500">Total Fees</span><span class="font-medium text-red-500">-{{ kpis.total_fees.toLocaleString(undefined, {minimumFractionDigits: 2}) }} USDT</span></div>
                                
                                <div class="flex justify-between items-center"><span class="text-slate-500">Total PnL</span><span class="font-medium" :class="kpis.total_pnl >= 0 ? 'text-emerald-500' : 'text-red-500'">{{ kpis.total_pnl >= 0 ? '+' : '' }}{{ Math.abs(kpis.total_pnl).toLocaleString(undefined, {minimumFractionDigits: 2}) }} USDT</span></div>
                            </div>
                        </template>
                    </Card>
                </div>
            </div>

            <!-- Table -->
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700 mb-6">
                <template #title>
                    <div class="text-sm font-semibold mb-2">PnL by Asset</div>
                </template>
                <template #content>
                    <DataTable :value="computedPnlByAsset" stripedRows class="text-xs">
                        <Column field="asset" header="Asset" class="font-medium">
                            <template #body="slotProps">
                                <div class="flex items-center">
                                    <div class="w-5 h-5 rounded-full flex items-center justify-center mr-2 text-[10px] bg-slate-200 text-slate-700">{{ slotProps.data.asset.charAt(0) }}</div> {{ slotProps.data.asset }}
                                </div>
                            </template>
                        </Column>
                        <Column field="realized" header="Realized PnL (USDT)" bodyClass="text-right font-medium" headerClass="text-right">
                            <template #body="slotProps">
                                <span :class="slotProps.data.realized >= 0 ? 'text-emerald-500' : 'text-red-500'">{{ slotProps.data.realized >= 0 ? '+' : '' }}{{ slotProps.data.realized.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</span>
                            </template>
                        </Column>
                        <Column field="unrealized" header="Unrealized PnL (USDT)" bodyClass="text-right font-medium" headerClass="text-right">
                            <template #body="slotProps">
                                <span :class="slotProps.data.unrealized >= 0 ? 'text-emerald-500' : 'text-red-500'">{{ slotProps.data.unrealized >= 0 ? '+' : '' }}{{ slotProps.data.unrealized.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</span>
                            </template>
                        </Column>
                        <Column field="total" header="Total PnL (USDT)" bodyClass="text-right font-medium" headerClass="text-right">
                            <template #body="slotProps">
                                <span :class="slotProps.data.total >= 0 ? 'text-emerald-500' : 'text-red-500'">{{ slotProps.data.total >= 0 ? '+' : '' }}{{ slotProps.data.total.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</span>
                            </template>
                        </Column>
                    </DataTable>
                </template>
            </Card>
        </div>
        
        <div class="flex justify-between items-center text-[10px] text-slate-400">
            <div><i class="pi pi-info-circle mr-1"></i> All PnL calculations are based on UTC+0 timezone. Fees are deducted from Realized PnL.</div>
            <div class="flex items-center">Data Currency: <Select modelValue="USDT" :options="['USDT', 'BTC']" class="ml-2 w-20 text-[10px] h-6" /></div>
        </div>

    </AuthenticatedLayout>
</template>
