<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import Card from 'primevue/card';
import Select from 'primevue/select';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import TokenIcon from '@/Components/TokenIcon.vue';
import { ref, computed } from 'vue';
import { formatCurrency, formatNumber, getNumberColorClass, getPnLColorClass } from '@/utils/formatters';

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

const applyFilters = () => {
    router.get(route('portfolio'), {
        account_id: selectedAccount.value,
        asset: selectedAsset.value,
    }, { preserveState: true, preserveScroll: true });
};

const openAssetDetail = (asset) => {
    router.visit(route('portfolio.asset', asset));
};

// Chart Configurations
const allocationOptions = computed(() => ({
    chart: { type: 'donut', background: 'transparent' },
    labels: props.charts.allocation_labels,
    colors: ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6'],
    plotOptions: { pie: { donut: { size: '75%', labels: { show: false } } } },
    dataLabels: { enabled: false },
    legend: { show: false },
    stroke: { width: 0 },
    theme: { mode: 'light' }
}));
const allocationSeries = computed(() => props.charts.allocation_series);

const pnlAssetOptions = computed(() => ({
    chart: { type: 'bar', background: 'transparent', toolbar: { show: false } },
    colors: ['#10B981'],
    plotOptions: { bar: { borderRadius: 4, horizontal: false, columnWidth: '50%' } },
    dataLabels: { enabled: false },
    xaxis: { categories: props.charts.pnl_labels, labels: { style: { cssClass: 'text-xs text-slate-500' } } },
    yaxis: { labels: { formatter: (val) => val > 1000 ? (val/1000).toFixed(1)+'k' : val.toFixed(0), style: { cssClass: 'text-xs text-slate-500' } } },
    grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
    theme: { mode: 'light' }
}));
const pnlAssetSeries = computed(() => [{ name: 'PnL', data: props.charts.pnl_series }]);

const compositionOptions = computed(() => ({
    chart: { type: 'donut', background: 'transparent' },
    labels: props.charts.composition_labels,
    colors: ['#3B82F6', '#8B5CF6', '#F59E0B'], // Spot, Flexible, Locked
    plotOptions: { pie: { donut: { size: '75%', labels: { show: false } } } },
    dataLabels: { enabled: false },
    legend: { show: false },
    stroke: { width: 0 },
    theme: { mode: 'light' }
}));
const compositionSeries = computed(() => props.charts.composition_series);
</script>

<template>
    <Head title="Portfolio" />

    <AuthenticatedLayout>
        <!-- Header -->
        <template #header>
            Portfolio
        </template>
        <template #headerActions>
            <Select v-model="selectedAccount" :options="accountsDropdown" optionLabel="name" optionValue="id" class="w-48 bg-white" placeholder="All Accounts" @change="applyFilters" />
            <Select v-model="selectedAsset" :options="props.assets" class="w-32 bg-white" placeholder="All Assets" @change="applyFilters" />
        </template>

        <!-- KPI Cards -->
        <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="text-xs text-slate-500 mb-2">Total Balance</div>
                    <div class="text-xl font-bold text-right" :class="getNumberColorClass(props.kpis.total_portfolio_value)">{{ formatCurrency(props.kpis.total_portfolio_value) }}</div>
                </template>
            </Card>

            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="text-xs text-slate-500 mb-2">Total Cost Basis</div>
                    <div class="text-xl font-bold text-right" :class="getNumberColorClass(props.kpis.cost_basis)">{{ formatCurrency(props.kpis.cost_basis) }}</div>
                </template>
            </Card>

            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="text-xs text-slate-500 mb-2">Total PnL</div>
                    <div class="text-xl font-bold text-right" :class="getPnLColorClass(props.kpis.total_pnl)">
                        {{ formatCurrency(props.kpis.total_pnl) }}
                    </div>
                </template>
            </Card>
            
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="text-xs text-slate-500 mb-2">Realized PnL</div>
                    <div class="text-xl font-bold text-right" :class="getPnLColorClass(props.kpis.realized_pnl)">
                        {{ formatCurrency(props.kpis.realized_pnl) }}
                    </div>
                </template>
            </Card>
            
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="text-xs text-slate-500 mb-2">Unrealized PnL</div>
                    <div class="text-xl font-bold text-right" :class="getPnLColorClass(props.kpis.unrealized_pnl)">
                        {{ formatCurrency(props.kpis.unrealized_pnl) }}
                    </div>
                </template>
            </Card>
        </div>

        <!-- Charts Row -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #title>
                    <div class="flex justify-between items-center text-sm font-semibold">
                        <span>Asset Allocation</span>
                    </div>
                </template>
                <template #content>
                    <div class="flex flex-col sm:flex-row items-center sm:h-[200px]">
                        <div class="w-full sm:w-1/2 h-[200px] sm:h-full"><apexchart type="donut" height="100%" :options="allocationOptions" :series="allocationSeries"></apexchart></div>
                        <div class="w-full sm:w-1/2 sm:pl-2 flex flex-col justify-center space-y-1 text-xs sm:text-[10px] mt-4 sm:mt-0">
                            <div v-for="(val, idx) in allocationSeries" :key="idx" class="flex justify-between items-center">
                                <div class="flex items-center"><span class="w-2 h-2 rounded-full mr-2" :style="{ backgroundColor: allocationOptions.colors[idx] }"></span>{{ allocationOptions.labels[idx] }}</div>
                                <div class="font-medium w-16 text-right">{{ formatCurrency(val) }}</div>
                            </div>
                        </div>
                    </div>
                </template>
            </Card>
            
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #title>
                    <div class="flex justify-between items-center text-sm font-semibold">
                        <span>PnL by Asset (Top 5)</span>
                    </div>
                </template>
                <template #content>
                    <div class="h-[200px]"><apexchart type="bar" height="100%" :options="pnlAssetOptions" :series="pnlAssetSeries"></apexchart></div>
                </template>
            </Card>

            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #title>
                    <div class="flex justify-between items-center text-sm font-semibold">
                        <span>Portfolio Composition</span>
                    </div>
                </template>
                <template #content>
                    <div class="flex flex-col sm:flex-row items-center sm:h-[200px]">
                        <div class="w-full sm:w-1/2 h-[200px] sm:h-full"><apexchart type="donut" height="100%" :options="compositionOptions" :series="compositionSeries"></apexchart></div>
                        <div class="w-full sm:w-1/2 sm:pl-2 flex flex-col justify-center space-y-1 text-xs sm:text-[10px] mt-4 sm:mt-0">
                            <div v-for="(val, idx) in compositionSeries" :key="idx" class="flex justify-between items-center">
                                <div class="flex items-center"><span class="w-2 h-2 rounded-full mr-2" :style="{ backgroundColor: compositionOptions.colors[idx] }"></span>{{ compositionOptions.labels[idx] }}</div>
                                <div class="font-medium w-16 text-right">{{ formatCurrency(val) }}</div>
                            </div>
                        </div>
                    </div>
                </template>
            </Card>
        </div>

        <!-- Data Table Row -->
        <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
            <template #content>
                <div class="overflow-x-auto">
                <DataTable :value="portfolio" :paginator="true" :rows="10" sortField="market_value" :sortOrder="-1" stripedRows tableStyle="min-width: 60rem" class="text-sm">
                    <Column field="asset" header="Asset" class="font-medium cursor-pointer" sortable>
                        <template #body="slotProps">
                            <div class="flex items-center hover:text-blue-500" @click="openAssetDetail(slotProps.data.asset)">
                                <TokenIcon :asset="slotProps.data.asset" size="md" class="mr-2" /> {{ slotProps.data.asset }}
                            </div>
                        </template>
                    </Column>
                    <Column field="total_quantity" bodyClass="text-right" headerClass="text-right" sortable>
                        <template #header><div class="w-full text-right">Total Qty</div></template>
                        <template #body="slotProps"><div class="w-full text-right">{{ formatNumber(slotProps.data.total_quantity, {minDecimals: 4}) }}</div></template>
                    </Column>
                    <Column field="average_cost" bodyClass="text-right" headerClass="text-right" sortable>
                        <template #header><div class="w-full text-right">Avg Cost</div></template>
                        <template #body="slotProps"><div class="w-full text-right">{{ formatCurrency(slotProps.data.average_cost) }}</div></template>
                    </Column>
                    <Column field="costBasis" bodyClass="text-right font-medium" headerClass="text-right" sortable>
                        <template #header><div class="w-full text-right">Cost Basis</div></template>
                        <template #body="slotProps"><div class="w-full text-right">{{ formatCurrency(slotProps.data.average_cost * slotProps.data.total_quantity) }}</div></template>
                    </Column>
                    <Column field="current_price" bodyClass="text-right" headerClass="text-right" sortable>
                        <template #header><div class="w-full text-right">Current Price</div></template>
                        <template #body="slotProps"><div class="w-full text-right">{{ formatCurrency(slotProps.data.current_price) }}</div></template>
                    </Column>
                    <Column field="market_value" bodyClass="text-right font-medium" headerClass="text-right" sortable>
                        <template #header><div class="w-full text-right">Market Value</div></template>
                        <template #body="slotProps"><div class="w-full text-right">{{ formatCurrency(slotProps.data.market_value) }}</div></template>
                    </Column>
                    <Column field="realized_pnl" bodyClass="text-right font-medium" headerClass="text-right" sortable>
                        <template #header><div class="w-full text-right">Realized PnL</div></template>
                        <template #body="slotProps">
                            <div class="w-full text-right" :class="getPnLColorClass(slotProps.data.realized_pnl)">
                                {{ formatCurrency(slotProps.data.realized_pnl) }}
                            </div>
                        </template>
                    </Column>
                    <Column field="unrealized_pnl" bodyClass="text-right font-medium" headerClass="text-right" sortable>
                        <template #header><div class="w-full text-right">Unrealized PnL</div></template>
                        <template #body="slotProps">
                            <div class="w-full text-right" :class="getPnLColorClass(slotProps.data.unrealized_pnl)">
                                {{ formatCurrency(slotProps.data.unrealized_pnl) }}
                            </div>
                        </template>
                    </Column>
                    <Column field="earn_usdt" bodyClass="text-right" headerClass="text-right" sortable>
                        <template #header><div class="w-full text-right text-purple-600 dark:text-purple-400">Earn Rewards</div></template>
                        <template #body="slotProps">
                            <div class="w-full text-right">
                                <div class="font-medium text-purple-600 dark:text-purple-400">{{ formatCurrency(slotProps.data.earn_usdt) }}</div>
                                <div class="text-[10px] text-slate-400" v-if="slotProps.data.earn_amount > 0">+{{ formatNumber(slotProps.data.earn_amount, {minDecimals: 4}) }} {{ slotProps.data.asset }}</div>
                            </div>
                        </template>
                    </Column>
                    <Column field="total_pnl" bodyClass="text-right font-bold" headerClass="text-right" sortable>
                        <template #header><div class="w-full text-right">Total PnL</div></template>
                        <template #body="slotProps">
                            <div class="w-full text-right" :class="getPnLColorClass(slotProps.data.total_pnl)">
                                {{ formatCurrency(slotProps.data.total_pnl) }}
                            </div>
                        </template>
                    </Column>
                    <Column field="pnl_percent" bodyClass="text-right font-medium" headerClass="text-right" sortable>
                        <template #header><div class="w-full text-right">PnL %</div></template>
                        <template #body="slotProps">
                            <div class="w-full text-right" :class="getPnLColorClass(slotProps.data.pnl_percent)">
                                {{ slotProps.data.pnl_percent > 0 ? '+' : '' }}{{ slotProps.data.pnl_percent.toFixed(2) }}%
                            </div>
                        </template>
                    </Column>
                </DataTable>
                </div>
            </template>
        </Card>

    </AuthenticatedLayout>
</template>
