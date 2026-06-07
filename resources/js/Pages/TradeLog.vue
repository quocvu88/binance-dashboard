<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import Card from 'primevue/card';
import Select from 'primevue/select';
import InputText from 'primevue/inputtext';
import DatePicker from 'primevue/datepicker';
import Button from 'primevue/button';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Paginator from 'primevue/paginator';
import { ref, computed } from 'vue';

const props = defineProps({
    accounts: Array,
    assets: Array,
    filters: Object,
    kpis: Object,
    trades: Object,
    pagination: Object,
});

const accountsDropdown = computed(() => {
    return [{ id: 'All', name: 'All Accounts' }, ...props.accounts];
});
const assetsDropdown = computed(() => {
    return ['All Assets', ...props.assets];
});

const selectedAccount = ref(props.filters.account_id || 'All');
const selectedMarket = ref(props.filters.market || 'All Markets');
const selectedAsset = ref(props.filters.asset || 'All Assets');
const selectedSide = ref(props.filters.side || 'All Sides');
const selectedPnl = ref('All');
const selectedFeeAsset = ref('All');
const symbolSearch = ref('');
const orderIdSearch = ref('');
const minPnl = ref('');
const maxPnl = ref('');
const dateRange = ref(null); // would need parsing to/from props.filters.date_range

const markets = ['All Markets', 'Spot', 'Futures'];
const sides = ['All Sides', 'BUY', 'SELL'];
const pnlOptions = ['All', 'Profit', 'Loss'];
const feeAssets = ['All', 'USDT', 'BNB'];

const applyFilters = () => {
    router.get(route('trade-log'), {
        account_id: selectedAccount.value,
        market: selectedMarket.value,
        asset: selectedAsset.value,
        side: selectedSide.value,
    }, { preserveState: true, preserveScroll: true });
};

const onPage = (event) => {
    router.get(route('trade-log'), {
        account_id: selectedAccount.value,
        market: selectedMarket.value,
        asset: selectedAsset.value,
        side: selectedSide.value,
        page: event.page + 1
    }, { preserveState: true, preserveScroll: true });
};
</script>

<template>
    <Head title="Trade Log" />

    <AuthenticatedLayout>
        <template #header>
            Trade Log
        </template>
        <template #headerActions>
            <Button icon="pi pi-download" label="Export" outlined class="bg-white text-xs h-9" />
            <Button icon="pi pi-file-excel" label="Download CSV" outlined class="bg-white text-xs h-9 ml-2" />
        </template>

        <!-- Filters -->
        <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700 mb-6">
            <template #content>
                <div class="grid grid-cols-1 md:grid-cols-6 gap-4 mb-4 text-sm text-slate-600">
                    <div>
                        <div class="mb-1">Account</div>
                        <Select v-model="selectedAccount" :options="accountsDropdown" optionLabel="name" optionValue="id" class="w-full text-xs h-9" @change="applyFilters" />
                    </div>
                    <div>
                        <div class="mb-1">Market</div>
                        <Select v-model="selectedMarket" :options="markets" class="w-full text-xs h-9" @change="applyFilters" />
                    </div>
                    <div>
                        <div class="mb-1">Symbol</div>
                        <InputText v-model="symbolSearch" placeholder="Search symbol" class="w-full text-xs h-9" />
                    </div>
                    <div>
                        <div class="mb-1">Asset</div>
                        <Select v-model="selectedAsset" :options="assetsDropdown" class="w-full text-xs h-9" @change="applyFilters" />
                    </div>
                    <div>
                        <div class="mb-1">Side</div>
                        <Select v-model="selectedSide" :options="sides" class="w-full text-xs h-9" @change="applyFilters" />
                    </div>
                    <div>
                        <div class="mb-1">Date Range</div>
                        <DatePicker v-model="dateRange" selectionMode="range" placeholder="Select dates" class="w-full text-xs h-9" showIcon iconDisplay="input" />
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-6 gap-4 text-sm text-slate-600 items-end">
                    <div>
                        <div class="mb-1">PnL</div>
                        <Select v-model="selectedPnl" :options="pnlOptions" class="w-full text-xs h-9" />
                    </div>
                    <div>
                        <div class="mb-1">Fee Asset</div>
                        <Select v-model="selectedFeeAsset" :options="feeAssets" class="w-full text-xs h-9" />
                    </div>
                    <div>
                        <div class="mb-1">Min PnL (USDT)</div>
                        <InputText v-model="minPnl" placeholder="Min PnL" class="w-full text-xs h-9" />
                    </div>
                    <div>
                        <div class="mb-1">Max PnL (USDT)</div>
                        <InputText v-model="maxPnl" placeholder="Max PnL" class="w-full text-xs h-9" />
                    </div>
                    <div>
                        <div class="mb-1">Order ID</div>
                        <InputText v-model="orderIdSearch" placeholder="Search Order ID" class="w-full text-xs h-9" />
                    </div>
                    <div class="flex items-center space-x-4">
                        <Button label="Filter" icon="pi pi-filter" class="w-full bg-blue-600 hover:bg-blue-700 text-white text-xs h-9" />
                        <span class="cursor-pointer font-medium hover:text-slate-800">Reset</span>
                    </div>
                </div>
            </template>
        </Card>

        <!-- Summary Bar -->
        <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700 mb-6">
            <template #content>
                <div class="flex justify-around items-center">
                    <div class="text-right">
                        <div class="text-sm text-slate-500 mb-1">Total Trades</div>
                        <div class="text-xl font-bold">{{ kpis.total_trades }}</div>
                    </div>
                    <div class="w-px h-10 bg-slate-200"></div>
                    <div class="text-right">
                        <div class="text-sm text-slate-500 mb-1">Buy Volume (USDT)</div>
                        <div class="text-xl font-bold">${{ kpis.buy_volume.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</div>
                    </div>
                    <div class="w-px h-10 bg-slate-200"></div>
                    <div class="text-right">
                        <div class="text-sm text-slate-500 mb-1">Sell Volume (USDT)</div>
                        <div class="text-xl font-bold">${{ kpis.sell_volume.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</div>
                    </div>
                    <div class="w-px h-10 bg-slate-200"></div>
                    <div class="text-right">
                        <div class="text-sm text-slate-500 mb-1">Fees (USDT)</div>
                        <div class="text-xl font-bold">${{ Number(kpis.total_fees || 0).toLocaleString(undefined, {minimumFractionDigits: 2}) }}</div>
                    </div>
                    <div class="w-px h-10 bg-slate-200"></div>
                    <div class="text-right">
                        <div class="text-sm text-slate-500 mb-1">Realized PnL (USDT)</div>
                        <div class="text-xl font-bold" :class="kpis.realized_pnl >= 0 ? 'text-emerald-500' : 'text-red-500'">{{ kpis.realized_pnl >= 0 ? '+' : '' }}{{ kpis.realized_pnl.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</div>
                    </div>
                </div>
            </template>
        </Card>

        <!-- Table -->
        <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
            <template #content>
                <DataTable :value="trades.data" stripedRows tableStyle="min-width: 50rem" class="text-xs" lazy paginator :rows="10" :totalRecords="trades.total" :first="(trades.current_page - 1) * 10" @page="onPage">
                    <Column field="time" header="Time" class="text-slate-500 font-medium"></Column>
                    <Column field="account" header="Account">
                        <template #body="slotProps">{{ slotProps.data.account ? slotProps.data.account.name : '-' }}</template>
                    </Column>
                    <Column field="market" header="Market"></Column>
                    <Column field="symbol" header="Symbol" class="font-medium"></Column>
                    <Column field="side" header="Side">
                        <template #body="slotProps">
                            <span :class="slotProps.data.side === 'BUY' ? 'text-emerald-500' : 'text-red-500'" class="font-medium">{{ slotProps.data.side }}</span>
                        </template>
                    </Column>
                    <Column field="qty" header="Qty" bodyClass="text-right" headerClass="text-right">
                        <template #body="slotProps">{{ Number(slotProps.data.qty).toLocaleString(undefined, {minimumFractionDigits: 6}) }}</template>
                    </Column>
                    <Column field="price" header="Price (USDT)" bodyClass="text-right" headerClass="text-right">
                        <template #body="slotProps">{{ Number(slotProps.data.price).toLocaleString(undefined, {minimumFractionDigits: 2}) }}</template>
                    </Column>
                    <Column field="quote" header="Quote (USDT)" bodyClass="text-right" headerClass="text-right">
                        <template #body="slotProps">{{ Number(slotProps.data.quote).toLocaleString(undefined, {minimumFractionDigits: 2}) }}</template>
                    </Column>
                    <Column field="fee" header="Fee" bodyClass="text-right" headerClass="text-right">
                        <template #body="slotProps">{{ Number(slotProps.data.fee).toLocaleString(undefined, {minimumFractionDigits: 4}) }}</template>
                    </Column>
                    <Column field="feeAsset" header="Fee Asset"></Column>
                    <Column field="orderId" header="Order ID"></Column>
                    <Column field="pnl" header="PnL (USDT)" bodyClass="text-right font-medium" headerClass="text-right">
                        <template #body="slotProps">
                            <span v-if="slotProps.data.pnl !== null" :class="slotProps.data.pnl > 0 ? 'text-emerald-500' : (slotProps.data.pnl < 0 ? 'text-red-500' : 'text-slate-500')">
                                {{ slotProps.data.pnl > 0 ? '+' : '' }}{{ Number(slotProps.data.pnl).toFixed(2) }}
                            </span>
                            <span v-else class="text-slate-400">-</span>
                        </template>
                    </Column>
                </DataTable>
            </template>
        </Card>
    </AuthenticatedLayout>
</template>
