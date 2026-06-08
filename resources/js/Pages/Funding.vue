<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import Card from 'primevue/card';
import Select from 'primevue/select';
import Button from 'primevue/button';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Tabs from 'primevue/tabs';
import TabList from 'primevue/tablist';
import Tab from 'primevue/tab';
import TabPanels from 'primevue/tabpanels';
import TabPanel from 'primevue/tabpanel';
import { ref, computed } from 'vue';

const props = defineProps({
    accounts: Array,
    flows: Object,
    transfers: Object,
    kpis: Object,
    filters: Object,
});

const accountsDropdown = computed(() => {
    return [{ id: 'All', name: 'All Accounts' }, ...props.accounts];
});

const selectedAccount = ref(props.filters?.account_id || 'All');
const selectedType = ref(props.filters?.type || 'All Types');
const types = ['All Types', 'BUY', 'SELL'];

const rowsPerPageP2p = ref(Number(props.filters?.per_page_p2p) || 10);
const rowsPerPageTransfer = ref(Number(props.filters?.per_page_transfer) || 10);

const applyFilters = () => {
    router.get(route('funding'), {
        account_id: selectedAccount.value,
        type: selectedType.value,
        per_page_p2p: rowsPerPageP2p.value,
        per_page_transfer: rowsPerPageTransfer.value,
    }, { preserveState: true, preserveScroll: true });
};

const onP2PPage = (event) => {
    rowsPerPageP2p.value = event.rows;
    router.get(route('funding'), {
        account_id: selectedAccount.value,
        type: selectedType.value,
        p2p_page: event.page + 1,
        transfer_page: props.transfers.current_page,
        per_page_p2p: event.rows,
        per_page_transfer: rowsPerPageTransfer.value,
    }, { preserveState: true, preserveScroll: true });
};

const onTransferPage = (event) => {
    rowsPerPageTransfer.value = event.rows;
    router.get(route('funding'), {
        account_id: selectedAccount.value,
        type: selectedType.value,
        transfer_page: event.page + 1,
        p2p_page: props.flows.current_page,
        per_page_p2p: rowsPerPageP2p.value,
        per_page_transfer: event.rows,
    }, { preserveState: true, preserveScroll: true });
};
</script>

<template>
    <Head title="Funding & Transfers" />

    <AuthenticatedLayout>
        <template #header>
            Funding & Crypto Transfers
        </template>
        <template #headerActions>
            <Button icon="pi pi-download" label="Export" outlined class="bg-white text-xs h-9" />
        </template>

        <!-- Filters -->
        <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700 mb-6">
            <template #content>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 text-sm text-slate-600">
                    <div>
                        <div class="mb-1">Account</div>
                        <Select v-model="selectedAccount" :options="accountsDropdown" optionLabel="name" optionValue="id" class="w-full text-xs h-9" @change="applyFilters" />
                    </div>
                    <div>
                        <div class="mb-1">P2P Type</div>
                        <Select v-model="selectedType" :options="types" class="w-full text-xs h-9" @change="applyFilters" />
                    </div>
                </div>
            </template>
        </Card>

        <!-- Summary Bar (For P2P Only) -->
        <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700 mb-6">
            <template #content>
                <div class="grid grid-cols-2 md:grid-cols-6 gap-4 text-center">
                    <div>
                        <div class="text-sm text-slate-500 mb-1">Total Deposit (VND)</div>
                        <div class="text-xl font-bold text-emerald-500">{{ Number(kpis.total_deposit_fiat || 0).toLocaleString() }} ₫</div>
                    </div>
                    <div>
                        <div class="text-sm text-slate-500 mb-1">Total Withdraw (VND)</div>
                        <div class="text-xl font-bold text-red-500">{{ Number(kpis.total_withdraw_fiat || 0).toLocaleString() }} ₫</div>
                    </div>
                    <div>
                        <div class="text-sm text-slate-500 mb-1">Net Fiat (VND)</div>
                        <div class="text-xl font-bold" :class="kpis.net_fiat >= 0 ? 'text-emerald-500' : 'text-red-500'">{{ Number(kpis.net_fiat || 0).toLocaleString() }} ₫</div>
                    </div>
                    
                    <div>
                        <div class="text-sm text-slate-500 mb-1">Net Asset (USDT)</div>
                        <div class="text-xl font-bold" :class="kpis.net_asset >= 0 ? 'text-emerald-500' : 'text-red-500'">{{ kpis.net_asset >= 0 ? '+' : '' }}{{ Number(kpis.net_asset || 0).toLocaleString(undefined, {minimumFractionDigits: 2}) }}</div>
                    </div>
                    <div>
                        <div class="text-sm text-slate-500 mb-1">Avg Buy Rate</div>
                        <div class="text-xl font-bold text-slate-700 dark:text-slate-300">{{ Number(kpis.avg_buy_rate || 0).toLocaleString() }} ₫</div>
                    </div>
                    <div>
                        <div class="text-sm text-slate-500 mb-1">Avg Sell Rate</div>
                        <div class="text-xl font-bold text-slate-700 dark:text-slate-300">{{ Number(kpis.avg_sell_rate || 0).toLocaleString() }} ₫</div>
                    </div>
                </div>
            </template>
        </Card>

        <!-- Tables with Tabs -->
        <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700 p-0">
            <template #content>
                <Tabs value="0">
                    <TabList>
                        <Tab value="0">
                            <i class="pi pi-users mr-2"></i> P2P Flows (Fiat)
                        </Tab>
                        <Tab value="1">
                            <i class="pi pi-bolt mr-2"></i> Crypto Transfers (On-Chain)
                        </Tab>
                    </TabList>
                    <TabPanels>
                        <!-- P2P TAB -->
                        <TabPanel value="0">
                            <DataTable :value="flows.data" stripedRows tableStyle="min-width: 50rem" class="text-xs" lazy paginator :rows="rowsPerPageP2p" :rowsPerPageOptions="[10, 25, 50, 100]" :totalRecords="flows.total" :first="(flows.current_page - 1) * Number(flows.per_page)" @page="onP2PPage">
                                <Column field="time" header="Completed At" class="text-slate-500 font-medium"></Column>
                                <Column field="account" header="Account">
                                    <template #body="slotProps">{{ slotProps.data.account ? slotProps.data.account.name : '-' }}</template>
                                </Column>
                                <Column field="type" header="Type">
                                    <template #body="slotProps">
                                        <span :class="slotProps.data.type === 'BUY' ? 'text-emerald-500' : 'text-red-500'" class="font-medium">
                                            {{ slotProps.data.type === 'BUY' ? 'DEPOSIT' : 'WITHDRAW' }}
                                        </span>
                                    </template>
                                </Column>
                                <Column field="fiat_amount" header="Fiat Amount" bodyClass="text-right" headerClass="text-right">
                                    <template #body="slotProps">
                                        <span class="font-medium">{{ Number(slotProps.data.fiat_amount).toLocaleString() }} {{ slotProps.data.fiat_currency }}</span>
                                    </template>
                                </Column>
                                <Column field="rate" header="Rate" bodyClass="text-right" headerClass="text-right">
                                    <template #body="slotProps">{{ Number(slotProps.data.rate).toLocaleString() }}</template>
                                </Column>
                                <Column field="asset_amount" header="Asset Amount" bodyClass="text-right font-medium" headerClass="text-right">
                                    <template #body="slotProps">
                                        <span :class="slotProps.data.type === 'BUY' ? 'text-emerald-500' : 'text-red-500'">
                                            {{ slotProps.data.type === 'BUY' ? '+' : '-' }}{{ Number(slotProps.data.asset_amount).toLocaleString(undefined, {minimumFractionDigits: 2}) }} {{ slotProps.data.asset }}
                                        </span>
                                    </template>
                                </Column>
                                <Column field="order_no" header="Order No"></Column>
                            </DataTable>
                        </TabPanel>
                        <!-- CRYPTO TAB -->
                        <TabPanel value="1">
                            <DataTable :value="transfers.data" stripedRows tableStyle="min-width: 50rem" class="text-xs" lazy paginator :rows="rowsPerPageTransfer" :rowsPerPageOptions="[10, 25, 50, 100]" :totalRecords="transfers.total" :first="(transfers.current_page - 1) * Number(transfers.per_page)" @page="onTransferPage">
                                <Column field="time" header="Completed At" class="text-slate-500 font-medium"></Column>
                                <Column field="account" header="Account">
                                    <template #body="slotProps">{{ slotProps.data.account ? slotProps.data.account.name : '-' }}</template>
                                </Column>
                                <Column field="type" header="Type">
                                    <template #body="slotProps">
                                        <span :class="slotProps.data.type === 'DEPOSIT' ? 'text-emerald-500' : 'text-amber-500'" class="font-medium">
                                            {{ slotProps.data.type }}
                                        </span>
                                    </template>
                                </Column>
                                <Column field="asset" header="Asset"></Column>
                                <Column field="amount" header="Amount" bodyClass="text-right font-medium" headerClass="text-right">
                                    <template #body="slotProps">
                                        <span :class="slotProps.data.type === 'DEPOSIT' ? 'text-emerald-500' : 'text-amber-500'">
                                            {{ slotProps.data.type === 'DEPOSIT' ? '+' : '-' }}{{ Number(slotProps.data.amount).toLocaleString(undefined, {minimumFractionDigits: 2}) }}
                                        </span>
                                    </template>
                                </Column>
                                <Column field="fee" header="Fee" bodyClass="text-right" headerClass="text-right">
                                    <template #body="slotProps">{{ Number(slotProps.data.fee).toLocaleString(undefined, {minimumFractionDigits: 2}) }}</template>
                                </Column>
                                <Column field="network" header="Network">
                                    <template #body="slotProps"><span class="bg-slate-100 dark:bg-slate-700 px-2 py-1 rounded">{{ slotProps.data.network }}</span></template>
                                </Column>
                                <Column field="tx_id" header="TxID">
                                    <template #body="slotProps">
                                        <div class="truncate w-32" :title="slotProps.data.tx_id">{{ slotProps.data.tx_id }}</div>
                                    </template>
                                </Column>
                            </DataTable>
                        </TabPanel>
                    </TabPanels>
                </Tabs>
            </template>
        </Card>
    </AuthenticatedLayout>
</template>
