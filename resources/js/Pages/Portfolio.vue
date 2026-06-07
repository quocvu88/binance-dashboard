<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import Card from 'primevue/card';
import Select from 'primevue/select';
import InputText from 'primevue/inputtext';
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
    portfolio: Array,
});

const accountsDropdown = computed(() => {
    return [{ id: 'All', name: 'All Accounts' }, ...props.accounts];
});

const selectedAccount = ref(props.filters.account_id || 'All');
const selectedAsset = ref(props.filters.asset || 'All Assets');
const selectedType = ref('All Types');
const searchQuery = ref('');

const types = ['All Types', 'Spot', 'Futures'];

const applyFilters = () => {
    router.get(route('portfolio'), {
        account_id: selectedAccount.value,
        asset: selectedAsset.value,
    }, { preserveState: true, preserveScroll: true });
};

// Chart Configurations
const allocationOptions = computed(() => ({
    chart: { type: 'donut' },
    labels: props.charts.allocation_labels,
    colors: ['#3B82F6', '#6366F1', '#10B981', '#64748b', '#F59E0B', '#3b82f6', '#8B5CF6', '#000000'],
    plotOptions: { pie: { donut: { size: '75%', labels: { show: true, name: { show: true, fontSize: '12px', color: '#64748b' }, value: { show: true, fontSize: '18px', fontWeight: 'bold' }, total: { show: true, showAlways: true, label: 'Total', formatter: function (w) { return "$" + props.kpis.total_portfolio_value.toLocaleString(undefined, {minimumFractionDigits: 2}) } } } } } },
    dataLabels: { enabled: false },
    legend: { show: false }
}));
const allocationSeries = computed(() => props.charts.allocation_series);

const pnlAssetOptions = computed(() => ({
    chart: { type: 'bar', toolbar: { show: false } },
    colors: [function({ value }) { return value >= 0 ? '#10B981' : '#EF4444'; }],
    plotOptions: { bar: { borderRadius: 4, dataLabels: { position: 'top' }, columnWidth: '40%' } },
    dataLabels: { enabled: true, formatter: function (val) { return val >= 0 ? "+" + val : val; }, offsetY: -20, style: { fontSize: '10px', colors: ["#64748b"] } },
    xaxis: { categories: props.charts.pnl_labels, labels: { style: { fontSize: '11px', cssClass: 'font-sans' } } },
    yaxis: { labels: { formatter: (value) => { return (value > 1000 ? (value / 1000).toFixed(1) + "K" : value) } } },
    grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
}));
const pnlAssetSeries = computed(() => [{ name: 'PnL', data: props.charts.pnl_series }]);

const compositionOptions = {
    chart: { type: 'donut' },
    labels: ['Spot', 'Futures', 'Earn'],
    colors: ['#3B82F6', '#8B5CF6', '#3b82f6'],
    plotOptions: { pie: { donut: { size: '75%', labels: { show: true, name: { show: true, fontSize: '12px', color: '#64748b' }, value: { show: true, fontSize: '18px', fontWeight: 'bold' }, total: { show: true, showAlways: true, label: 'Total', formatter: function (w) { return "$" + props.kpis.total_portfolio_value.toLocaleString(undefined, {minimumFractionDigits: 2}) } } } } } },
    dataLabels: { enabled: false },
    legend: { show: false }
};
const compositionSeries = [100.00, 0, 0];

</script>

<template>
    <Head title="Portfolio / Assets" />

    <AuthenticatedLayout>
        <template #header>
            Portfolio / Assets
        </template>
        <template #headerActions>
            <Select v-model="selectedAccount" :options="accountsDropdown" optionLabel="name" optionValue="id" class="w-36 bg-white text-xs h-9" placeholder="All Accounts" @change="applyFilters" />
            <Select v-model="selectedAsset" :options="assets" class="w-36 bg-white text-xs h-9" placeholder="All Assets" @change="applyFilters" />
            <Select v-model="selectedType" :options="types" class="w-32 bg-white text-xs h-9" placeholder="All Types" />
            <span class="p-input-icon-left">
                <i class="pi pi-search text-slate-400"></i>
                <InputText v-model="searchQuery" placeholder="Search asset" class="w-48 bg-white text-xs h-9 pl-8" />
            </span>
            <Button icon="pi pi-download" label="Export" outlined class="bg-white text-xs h-9" />
        </template>

        <!-- KPI Cards -->
        <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="flex items-center justify-between">
                        <div class="w-12 h-12 rounded-full bg-blue-50 text-blue-500 flex items-center justify-center text-xl shrink-0">
                            <i class="pi pi-wallet"></i>
                        </div>
                        <div class="text-right">
                            <div class="text-sm text-slate-500 mb-1">Total Portfolio Value</div>
                            <div class="text-xl font-bold">$ {{ kpis.total_portfolio_value.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</div>
                            <div class="text-xs text-slate-400">≈ {{ kpis.total_portfolio_value.toLocaleString(undefined, {minimumFractionDigits: 2}) }} USDT</div>
                        </div>
                    </div>
                </template>
            </Card>
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="flex items-center justify-between">
                        <div class="w-12 h-12 rounded-full bg-purple-50 text-purple-500 flex items-center justify-center text-xl shrink-0">
                            <i class="pi pi-clock"></i>
                        </div>
                        <div class="text-right">
                            <div class="text-sm text-slate-500 mb-1">Total Cost Basis</div>
                            <div class="text-xl font-bold">$ {{ kpis.cost_basis.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</div>
                        </div>
                    </div>
                </template>
            </Card>
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="flex items-center justify-between">
                        <div class="w-12 h-12 rounded-full bg-emerald-50 text-emerald-500 flex items-center justify-center text-xl shrink-0">
                            <i class="pi pi-chart-line"></i>
                        </div>
                        <div class="text-right">
                            <div class="text-sm text-slate-500 mb-1">Total PnL</div>
                            <div class="text-xl font-bold" :class="kpis.total_pnl >= 0 ? 'text-emerald-500' : 'text-red-500'">{{ kpis.total_pnl >= 0 ? '+' : '' }} $ {{ Math.abs(kpis.total_pnl).toLocaleString(undefined, {minimumFractionDigits: 2}) }}</div>
                            <div class="text-xs text-emerald-500 flex justify-end w-full">
                                <span :class="kpis.pnl_percent >= 0 ? 'text-emerald-500' : 'text-red-500'">{{ kpis.pnl_percent >= 0 ? '+' : '' }}{{ kpis.pnl_percent }}%</span>
                            </div>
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
                            <div class="text-sm text-slate-500 mb-1">Realized PnL</div>
                            <div class="text-xl font-bold" :class="kpis.realized_pnl >= 0 ? 'text-emerald-500' : 'text-red-500'">{{ kpis.realized_pnl >= 0 ? '+' : '' }} $ {{ Math.abs(kpis.realized_pnl).toLocaleString(undefined, {minimumFractionDigits: 2}) }}</div>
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
                            <div class="text-sm text-slate-500 mb-1">Unrealized PnL</div>
                            <div class="text-xl font-bold" :class="kpis.unrealized_pnl >= 0 ? 'text-emerald-500' : 'text-red-500'">{{ kpis.unrealized_pnl >= 0 ? '+' : '' }} $ {{ Math.abs(kpis.unrealized_pnl).toLocaleString(undefined, {minimumFractionDigits: 2}) }}</div>
                        </div>
                    </div>
                </template>
            </Card>
        </div>

        <!-- Data Table -->
        <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700 mb-6">
            <template #content>
                <DataTable :value="portfolio" stripedRows tableStyle="min-width: 50rem" class="text-xs">
                    <Column field="asset" header="Asset" class="font-medium">
                        <template #body="slotProps">
                            <Link :href="route('portfolio.asset', { asset: slotProps.data.asset.toLowerCase() })" class="flex items-center hover:text-blue-600 transition-colors">
                                <div class="w-5 h-5 rounded-full flex items-center justify-center mr-2 text-[10px] bg-slate-200 text-slate-700">{{ slotProps.data.asset.charAt(0) }}</div> {{ slotProps.data.asset }}
                            </Link>
                        </template>
                    </Column>
                    <Column field="account" header="Account" class="text-slate-500">
                        <template #body="slotProps">
                            <span v-if="slotProps.data.accounts">{{ slotProps.data.accounts.join(', ') }}</span>
                            <span v-else>Multiple</span>
                        </template>
                    </Column>
                    <Column field="type" header="Type" class="text-slate-500">
                        <template #body="slotProps">Spot</template>
                    </Column>
                    <Column field="total_quantity" header="Total Qty" bodyClass="text-right" headerClass="text-right">
                        <template #body="slotProps">{{ slotProps.data.total_quantity.toLocaleString(undefined, {minimumFractionDigits: 4}) }}</template>
                    </Column>
                    <Column field="average_cost" header="Avg Cost (USDT)" bodyClass="text-right" headerClass="text-right">
                        <template #body="slotProps">{{ slotProps.data.average_cost.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</template>
                    </Column>
                    <Column field="costBasis" header="Cost Basis (USDT)" bodyClass="text-right font-medium" headerClass="text-right">
                        <template #body="slotProps">{{ (slotProps.data.average_cost * slotProps.data.total_quantity).toLocaleString(undefined, {minimumFractionDigits: 2}) }}</template>
                    </Column>
                    <Column field="current_price" header="Current Price (USDT)" bodyClass="text-right" headerClass="text-right">
                        <template #body="slotProps">{{ slotProps.data.current_price.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</template>
                    </Column>
                    <Column field="market_value" header="Market Value (USDT)" bodyClass="text-right font-medium" headerClass="text-right">
                        <template #body="slotProps">{{ slotProps.data.market_value.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</template>
                    </Column>
                    <Column field="realized_pnl" header="Realized PnL (USDT)" bodyClass="text-right font-medium" headerClass="text-right">
                        <template #body="slotProps">
                            <span class="text-slate-500">-</span>
                        </template>
                    </Column>
                    <Column field="unrealized_pnl" header="Unrealized PnL (USDT)" bodyClass="text-right font-medium" headerClass="text-right">
                        <template #body="slotProps">
                            <span class="text-slate-500">-</span>
                        </template>
                    </Column>
                    <Column field="total_pnl" header="Total PnL (USDT)" bodyClass="text-right font-medium" headerClass="text-right">
                        <template #body="slotProps">
                            <span :class="slotProps.data.total_pnl > 0 ? 'text-emerald-500' : (slotProps.data.total_pnl < 0 ? 'text-red-500' : 'text-slate-500')">
                                {{ slotProps.data.total_pnl > 0 ? '+' : '' }}{{ slotProps.data.total_pnl.toFixed(2) }}
                            </span>
                        </template>
                    </Column>
                    <Column field="pnl_percent" header="PnL %" bodyClass="text-right font-medium" headerClass="text-right">
                        <template #body="slotProps">
                            <span :class="slotProps.data.pnl_percent > 0 ? 'text-emerald-500' : (slotProps.data.pnl_percent < 0 ? 'text-red-500' : 'text-slate-500')">
                                {{ slotProps.data.pnl_percent > 0 ? '+' : '' }}{{ slotProps.data.pnl_percent.toFixed(2) }}%
                            </span>
                        </template>
                    </Column>
                    <Column field="allocation" header="Allocation" bodyClass="text-right text-slate-500" headerClass="text-right">
                        <template #body="slotProps">{{ slotProps.data.market_value > 0 ? ((slotProps.data.market_value / kpis.total_portfolio_value) * 100).toFixed(2) : '0.00' }}%</template>
                    </Column>
                </DataTable>
            </template>
        </Card>

        <!-- Charts Row -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-4">
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #title>
                    <div class="text-sm font-semibold">Asset Allocation (By Market Value)</div>
                </template>
                <template #content>
                    <div class="flex items-center h-[200px]">
                        <div class="w-1/2 h-full"><apexchart type="donut" height="100%" :options="allocationOptions" :series="allocationSeries"></apexchart></div>
                        <div class="w-1/2 pl-2 flex flex-col justify-center space-y-1 text-[10px]">
                            <div v-for="(val, idx) in allocationSeries" :key="idx" class="flex justify-between items-center">
                                <div class="flex items-center"><span class="w-2 h-2 rounded-full mr-2" :style="{ backgroundColor: allocationOptions.colors[idx] }"></span>{{ allocationOptions.labels[idx] }}</div>
                                <div class="font-medium w-16 text-right">$&nbsp;{{ (val/100 * kpis.total_portfolio_value).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}) }}</div>
                            </div>
                        </div>
                    </div>
                </template>
            </Card>
            
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #title>
                    <div class="flex justify-between items-center text-sm font-semibold">
                        <span>PnL by Asset (Top 6)</span>
                        <Select modelValue="USDT" :options="['USDT', 'BTC']" class="w-20 text-[10px] h-6" />
                    </div>
                </template>
                <template #content>
                    <div class="h-[200px]"><apexchart type="bar" height="100%" :options="pnlAssetOptions" :series="pnlAssetSeries"></apexchart></div>
                </template>
            </Card>

            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #title>
                    <div class="text-sm font-semibold">Portfolio Composition</div>
                </template>
                <template #content>
                    <div class="flex items-center h-[200px]">
                        <div class="w-1/2 h-full"><apexchart type="donut" height="100%" :options="compositionOptions" :series="compositionSeries"></apexchart></div>
                        <div class="w-1/2 pl-4 flex flex-col justify-center space-y-3 text-[11px]">
                            <div v-for="(val, idx) in compositionSeries" :key="idx" class="flex justify-between items-center">
                                <div class="flex items-center"><span class="w-2 h-2 rounded-full mr-2" :style="{ backgroundColor: compositionOptions.colors[idx] }"></span>{{ compositionOptions.labels[idx] }}</div>
                                <div class="text-slate-500">{{ val.toFixed(2) }}%</div>
                                <div class="font-medium text-right">$&nbsp;{{ (val/100 * kpis.total_portfolio_value).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}) }}</div>
                            </div>
                        </div>
                    </div>
                </template>
            </Card>
        </div>

        <div class="flex justify-between text-xs text-slate-400">
            <div>* Prices are updated every 1 minute. Last updated: 01/05/2024 10:30:45 (UTC) <i class="pi pi-sync ml-1 cursor-pointer"></i></div>
            <div class="flex items-center">Data Currency: <Select modelValue="USDT" :options="['USDT', 'BTC']" class="ml-2 w-20 text-[10px] h-6" /></div>
        </div>

    </AuthenticatedLayout>
</template>
