<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import Card from 'primevue/card';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Tabs from 'primevue/tabs';
import TabList from 'primevue/tablist';
import Tab from 'primevue/tab';
import TabPanels from 'primevue/tabpanels';
import TabPanel from 'primevue/tabpanel';
import TokenIcon from '@/Components/TokenIcon.vue';
import { computed } from 'vue';
import { formatCurrency, formatNumber, getNumberColorClass, getPnLColorClass } from '@/utils/formatters';

const props = defineProps({
    asset: String,
    kpis: Object,
    holding_details: Array,
    charts: Object,
    transactions: Array,
});

const priceOptions = computed(() => ({
    chart: { type: 'area', background: 'transparent', toolbar: { show: false } },
    colors: ['#3B82F6'],
    dataLabels: { enabled: false },
    stroke: { curve: 'smooth', width: 2 },
    xaxis: { categories: props.charts.price_categories, labels: { style: { cssClass: 'text-[10px] text-slate-500 font-sans' } } },
    yaxis: { labels: { style: { cssClass: 'text-[10px] text-slate-500 font-sans' } } },
    fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.4, opacityTo: 0.05 } },
    grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
    theme: { mode: 'light' }
}));
const priceSeries = computed(() => [{ name: 'Price', data: props.charts.price_series }]);
</script>

<template>
    <Head :title="`${asset} Detail`" />

    <AuthenticatedLayout>
        <!-- Header -->
        <template #header>
            <div class="flex items-center gap-3">
                <Link :href="route('portfolio')" class="text-slate-400 hover:text-slate-600 transition-colors">
                    <i class="pi pi-arrow-left"></i>
                </Link>
                Asset Detail
            </div>
        </template>

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 mb-6">
            <!-- Left Column: KPI & Summary -->
            <div class="lg:col-span-1 space-y-6">
                <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                    <template #content>
                        <div class="flex items-center gap-4 mb-6 pb-6 border-b border-slate-100 dark:border-slate-700">
                            <TokenIcon :asset="asset" size="lg" />
                            <div>
                                <div class="text-xl font-bold">{{ asset }}</div>
                            </div>
                        </div>
                        <div class="space-y-4 text-sm">
                            <div class="flex justify-between items-center">
                                <div class="text-slate-500 text-xs">Total Balance</div>
                                <div class="font-bold text-lg text-right">{{ formatNumber(kpis.total_quantity, {minDecimals: 4}) }} {{ asset }}</div>
                            </div>
                            <div class="flex justify-between items-center">
                                <div class="text-slate-500 text-xs">Market Value</div>
                                <div class="font-bold text-right">{{ formatCurrency(kpis.market_value) }}</div>
                            </div>
                            <div class="flex justify-between items-center pt-3 border-t border-slate-100 dark:border-slate-700">
                                <div class="text-slate-500 text-xs">Current Price</div>
                                <div class="font-medium text-right">{{ formatCurrency(kpis.current_price) }}</div>
                            </div>
                            <div class="flex justify-between items-center">
                                <div class="text-slate-500 text-xs">Avg Cost</div>
                                <div class="font-medium text-right">{{ formatCurrency(kpis.average_cost) }}</div>
                            </div>
                            <div class="flex justify-between items-center">
                                <div class="text-slate-500 text-xs">Total Trades</div>
                                <div class="font-medium text-right">{{ kpis.total_trades }} trades</div>
                            </div>
                        </div>
                    </template>
                </Card>

                <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                    <template #title><div class="text-sm font-semibold">PnL Summary</div></template>
                    <template #content>
                        <div class="space-y-3 text-sm">
                            <div class="flex justify-between items-center">
                                <span class="text-slate-500">Total PnL</span>
                                <span class="font-bold" :class="getPnLColorClass(kpis.total_pnl)">{{ formatCurrency(kpis.total_pnl) }}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-slate-500">PnL %</span>
                                <span class="font-bold" :class="getPnLColorClass(kpis.pnl_percent)">{{ kpis.pnl_percent > 0 ? '+' : '' }}{{ kpis.pnl_percent.toFixed(2) }}%</span>
                            </div>
                            <div class="flex justify-between items-center pt-2 border-t border-slate-100 dark:border-slate-700">
                                <span class="text-slate-500">Realized</span>
                                <span class="font-medium" :class="getPnLColorClass(kpis.realized_pnl)">{{ formatCurrency(kpis.realized_pnl) }}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-slate-500">Unrealized</span>
                                <span class="font-medium" :class="getPnLColorClass(kpis.unrealized_pnl)">{{ formatCurrency(kpis.unrealized_pnl) }}</span>
                            </div>
                        </div>
                    </template>
                </Card>
            </div>

            <!-- Right Column: Charts & Table -->
            <div class="lg:col-span-3 space-y-6">
                <!-- Price Chart -->
                <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                    <template #title>
                        <div class="flex justify-between items-center text-sm font-semibold">
                            <span>Price History (7 Days)</span>
                        </div>
                    </template>
                    <template #content>
                        <div class="h-[250px]">
                            <apexchart type="area" height="100%" :options="priceOptions" :series="priceSeries"></apexchart>
                        </div>
                    </template>
                </Card>

                <!-- Data Tabs -->
                <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                    <template #content>
                        <Tabs value="0">
                            <TabList>
                                <Tab value="0">Holding Details</Tab>
                                <Tab value="1">Recent Transactions</Tab>
                            </TabList>
                            <TabPanels>
                                <TabPanel value="0">
                                    <div class="overflow-x-auto">
                                        <DataTable :value="holding_details" stripedRows class="text-xs" tableStyle="min-width: 40rem">
                                            <Column field="account" header="Account" class="font-medium"></Column>
                                            <Column field="spot_quantity" bodyClass="text-right" headerClass="text-right text-right-forced">
                                                <template #header><div class="w-full text-right">Spot Wallet</div></template>
                                                <template #body="slotProps"><div class="w-full text-right">{{ formatNumber(slotProps.data.spot_quantity, {minDecimals: 4}) }}</div></template>
                                            </Column>
                                            <Column field="flexible_quantity" bodyClass="text-right" headerClass="text-right text-right-forced">
                                                <template #header><div class="w-full text-right">Flexible Earn</div></template>
                                                <template #body="slotProps"><div class="w-full text-right">{{ formatNumber(slotProps.data.flexible_quantity, {minDecimals: 4}) }}</div></template>
                                            </Column>
                                            <Column field="locked_quantity" bodyClass="text-right" headerClass="text-right text-right-forced">
                                                <template #header><div class="w-full text-right">Locked Earn</div></template>
                                                <template #body="slotProps"><div class="w-full text-right">{{ formatNumber(slotProps.data.locked_quantity, {minDecimals: 4}) }}</div></template>
                                            </Column>
                                            <Column field="total_quantity" bodyClass="text-right font-medium" headerClass="text-right text-right-forced">
                                                <template #header><div class="w-full text-right">Total Qty</div></template>
                                                <template #body="slotProps"><div class="w-full text-right">{{ formatNumber(slotProps.data.total_quantity, {minDecimals: 4}) }}</div></template>
                                            </Column>
                                        </DataTable>
                                    </div>
                                </TabPanel>
                                <TabPanel value="1">
                                    <div class="overflow-x-auto">
                                        <DataTable :value="transactions" stripedRows class="text-xs" tableStyle="min-width: 60rem">
                                            <Column field="date" header="Date"></Column>
                                            <Column field="type" header="Type">
                                                <template #body="slotProps">
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-medium tracking-wide bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300">
                                                        {{ slotProps.data.type }}
                                                    </span>
                                                </template>
                                            </Column>
                                            <Column field="side" header="Side">
                                                <template #body="slotProps">
                                                    <span :class="{'text-emerald-500': ['BUY', 'IN'].includes(slotProps.data.side), 'text-red-500': ['SELL', 'OUT'].includes(slotProps.data.side)}" class="font-medium">{{ slotProps.data.side }}</span>
                                                </template>
                                            </Column>
                                            <Column field="qty" bodyClass="text-right" headerClass="text-right text-right-forced">
                                                <template #header><div class="w-full text-right">Qty</div></template>
                                                <template #body="slotProps"><div class="w-full text-right">{{ formatNumber(slotProps.data.qty, {minDecimals: 6}) }}</div></template>
                                            </Column>
                                            <Column field="price" bodyClass="text-right" headerClass="text-right text-right-forced">
                                                <template #header><div class="w-full text-right">Price</div></template>
                                                <template #body="slotProps"><div class="w-full text-right">{{ slotProps.data.price ? formatCurrency(slotProps.data.price) : '-' }}</div></template>
                                            </Column>
                                            <Column field="info" header="Info / Source">
                                                <template #body="slotProps">
                                                    <span class="text-slate-500 text-[10px]">{{ slotProps.data.info }}</span>
                                                </template>
                                            </Column>
                                            <Column field="fee" bodyClass="text-right text-slate-500" headerClass="text-right text-right-forced">
                                                <template #header><div class="w-full text-right">Fee</div></template>
                                                <template #body="slotProps"><div class="w-full text-right">{{ slotProps.data.fee ? formatCurrency(slotProps.data.fee) : '-' }}</div></template>
                                            </Column>
                                            <Column field="realized" bodyClass="text-right font-medium" headerClass="text-right text-right-forced">
                                                <template #header><div class="w-full text-right">Realized PnL</div></template>
                                                <template #body="slotProps">
                                                    <div class="w-full text-right" v-if="slotProps.data.type === 'TRADE'" :class="getPnLColorClass(slotProps.data.realized)">
                                                        {{ formatCurrency(slotProps.data.realized) }}
                                                    </div>
                                                    <div class="w-full text-right text-slate-400" v-else>-</div>
                                                </template>
                                            </Column>
                                        </DataTable>
                                    </div>
                                </TabPanel>
                            </TabPanels>
                        </Tabs>
                    </template>
                </Card>
            </div>
        </div>

    </AuthenticatedLayout>
</template>
