<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import Card from 'primevue/card';
import Select from 'primevue/select';
import DatePicker from 'primevue/datepicker';
import Button from 'primevue/button';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Tag from 'primevue/tag';
import { ref, computed } from 'vue';

const props = defineProps({
    asset: String,
    kpis: Object,
    charts: Object,
    transactions: Array,
});

const selectedAccount = ref('All Accounts');
const dateRange = ref(null);
const accounts = ['All Accounts', 'Binance Main', 'Binance Bot'];
const activeTab = ref('Overview');
const tabs = ['Overview', 'Transactions', 'Holdings', 'PnL Analytics', 'Markets', 'Alerts'];

// Price Chart
const priceOptions = computed(() => ({
    chart: { type: 'area', toolbar: { show: false } },
    colors: ['#8B5CF6'],
    dataLabels: { enabled: false },
    stroke: { curve: 'smooth', width: 2 },
    xaxis: { categories: props.charts.price_categories, labels: { style: { cssClass: 'text-[10px] text-slate-500 font-sans' } } },
    yaxis: { labels: { style: { cssClass: 'text-[10px] text-slate-500 font-sans' }, formatter: (value) => { return value.toLocaleString() } } },
    fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.4, opacityTo: 0.05 } },
    grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
}));

const priceSeries = computed(() => [{ name: 'Price (USDT)', data: props.charts.price_series }]);

</script>

<template>
    <Head :title="`${asset} Details`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center space-x-2">
                <Link :href="route('portfolio')" class="text-slate-500 hover:text-slate-800 transition-colors">
                    <i class="pi pi-arrow-left"></i>
                </Link>
                <span>{{ asset }} Details</span>
            </div>
        </template>
        <template #headerActions>
            <Button icon="pi pi-download" label="Export" outlined class="bg-white text-xs h-9" />
        </template>

        <!-- Main Content -->
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 mb-6">
            
            <!-- Left Column: KPIs -->
            <div class="lg:col-span-1 space-y-4">
                <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                    <template #content>
                        <div class="flex items-center space-x-3 mb-4">
                            <div class="w-10 h-10 rounded-full flex items-center justify-center text-lg bg-slate-200 text-slate-700 font-bold">
                                {{ asset.charAt(0) }}
                            </div>
                            <div>
                                <div class="text-xl font-bold">{{ asset }}</div>
                                <div class="text-xs text-slate-500">Spot Wallet</div>
                            </div>
                        </div>
                        <div class="space-y-4 text-sm">
                            <div class="flex justify-between items-center">
                                <div class="text-slate-500 text-xs">Total Balance</div>
                                <div class="font-bold text-lg text-right">{{ kpis.total_quantity.toLocaleString(undefined, {minimumFractionDigits: 6}) }} {{ asset }}</div>
                            </div>
                            <div class="flex justify-between items-center">
                                <div class="text-slate-500 text-xs">Market Value</div>
                                <div class="font-bold text-right">${{ kpis.market_value.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</div>
                            </div>
                            <div class="flex justify-between items-center pt-3 border-t border-slate-100 dark:border-slate-700">
                                <div class="text-slate-500 text-xs">Current Price</div>
                                <div class="font-medium text-right">${{ kpis.current_price.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</div>
                            </div>
                            <div class="flex justify-between items-center">
                                <div class="text-slate-500 text-xs">Avg Cost</div>
                                <div class="font-medium text-right">${{ kpis.average_cost.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</div>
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
                                <span class="font-bold" :class="kpis.total_pnl >= 0 ? 'text-emerald-500' : 'text-red-500'">{{ kpis.total_pnl >= 0 ? '+' : '' }}{{ Math.abs(kpis.total_pnl).toLocaleString(undefined, {minimumFractionDigits: 2}) }}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-slate-500">PnL %</span>
                                <span class="font-bold" :class="kpis.pnl_percent >= 0 ? 'text-emerald-500' : 'text-red-500'">{{ kpis.pnl_percent >= 0 ? '+' : '' }}{{ kpis.pnl_percent.toFixed(2) }}%</span>
                            </div>
                            <div class="flex justify-between items-center pt-2 border-t border-slate-100 dark:border-slate-700">
                                <span class="text-slate-500">Realized</span>
                                <span class="font-medium" :class="kpis.realized_pnl >= 0 ? 'text-emerald-500' : 'text-red-500'">{{ kpis.realized_pnl >= 0 ? '+' : '' }}{{ Math.abs(kpis.realized_pnl).toLocaleString(undefined, {minimumFractionDigits: 2}) }}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-slate-500">Unrealized</span>
                                <span class="font-medium" :class="kpis.unrealized_pnl >= 0 ? 'text-emerald-500' : 'text-red-500'">{{ kpis.unrealized_pnl >= 0 ? '+' : '' }}{{ Math.abs(kpis.unrealized_pnl).toLocaleString(undefined, {minimumFractionDigits: 2}) }}</span>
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

                <!-- Transactions Table -->
                <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                    <template #title>
                        <div class="text-sm font-semibold">Recent Transactions</div>
                    </template>
                    <template #content>
                        <DataTable :value="transactions" stripedRows class="text-xs">
                            <Column field="date" header="Date"></Column>
                            <Column field="side" header="Side">
                                <template #body="slotProps">
                                    <span :class="slotProps.data.side === 'BUY' ? 'text-emerald-500' : 'text-red-500'" class="font-medium">{{ slotProps.data.side }}</span>
                                </template>
                            </Column>
                            <Column field="qty" header="Qty" bodyClass="text-right" headerClass="text-right">
                                <template #body="slotProps">{{ slotProps.data.qty.toLocaleString(undefined, {minimumFractionDigits: 6}) }}</template>
                            </Column>
                            <Column field="price" header="Price (USDT)" bodyClass="text-right" headerClass="text-right">
                                <template #body="slotProps">${{ slotProps.data.price.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</template>
                            </Column>
                            <Column field="fee" header="Fee (USDT)" bodyClass="text-right text-slate-500" headerClass="text-right">
                                <template #body="slotProps">${{ slotProps.data.fee.toLocaleString(undefined, {minimumFractionDigits: 4}) }}</template>
                            </Column>
                            <Column field="realized" header="Realized PnL (USDT)" bodyClass="text-right font-medium" headerClass="text-right">
                                <template #body="slotProps">
                                    <span v-if="slotProps.data.realized !== null" :class="slotProps.data.realized >= 0 ? 'text-emerald-500' : 'text-red-500'">{{ slotProps.data.realized >= 0 ? '+' : '' }}{{ Math.abs(slotProps.data.realized).toLocaleString(undefined, {minimumFractionDigits: 2}) }}</span>
                                    <span v-else class="text-slate-400">-</span>
                                </template>
                            </Column>
                        </DataTable>
                    </template>
                </Card>
            </div>

        </div>

    </AuthenticatedLayout>
</template>
