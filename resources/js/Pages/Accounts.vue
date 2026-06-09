<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import Card from 'primevue/card';
import Button from 'primevue/button';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import ToggleSwitch from 'primevue/toggleswitch';
import InputText from 'primevue/inputtext';
import DatePicker from 'primevue/datepicker';
import Checkbox from 'primevue/checkbox';
import Dialog from 'primevue/dialog';
import { ref, onMounted } from 'vue';
import axios from 'axios';
import { formatCurrency, getPnLColorClass } from '@/utils/formatters';

const props = defineProps({
    accounts: Array,
    kpis: Object,
});

// Account Dialog State
const accountDialog = ref(false);
const isEdit = ref(false);

const form = useForm({
    id: null,
    name: '',
    api_key: '',
    secret_key: '',
    sync_start_date: null,
    status: 'Active',
});

const openNewAccount = () => {
    isEdit.value = false;
    form.reset();
    accountDialog.value = true;
};

const editAccount = (account) => {
    isEdit.value = true;
    form.id = account.id;
    form.name = account.name;
    form.api_key = ''; // leave empty unless changing
    form.secret_key = ''; // leave empty unless changing
    form.sync_start_date = account.sync_start_date ? new Date(account.sync_start_date) : null;
    form.status = account.status;
    accountDialog.value = true;
};

const toggleStatus = (account) => {
    const newStatus = account.status === 'Active' ? 'Inactive' : 'Active';
    router.put(route('accounts.update', account.id), {
        name: account.name,
        status: newStatus,
        // send sync_start_date if needed or let the backend ignore it
    }, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            account.status = newStatus;
        }
    });
};

const saveAccount = () => {
    if (isEdit.value) {
        form.put(route('accounts.update', form.id), {
            onSuccess: () => { accountDialog.value = false; }
        });
    } else {
        form.post(route('accounts.store'), {
            onSuccess: () => { accountDialog.value = false; }
        });
    }
};

// Symbols Dialog State
const symbolsDialog = ref(false);
const selectedAccountForSymbols = ref(null);
const availableSymbols = ref([]);
const accountSymbolsMap = ref({});
const loadingSymbols = ref(false);
const searchQuery = ref('');

const openSymbols = async (account) => {
    selectedAccountForSymbols.value = account;
    symbolsDialog.value = true;
    loadingSymbols.value = true;

    try {
        // Fetch all active symbols from Binance (via our backend)
        const exchangeInfoRes = await axios.get(route('binance.exchange-info'));
        availableSymbols.value = exchangeInfoRes.data;

        // Fetch currently selected symbols for this account
        const accSymbolsRes = await axios.get(route('accounts.symbols', account.id));
        const activeMap = {};
        accSymbolsRes.data.forEach(sym => {
            if (sym.is_active) {
                activeMap[sym.symbol] = true;
            }
        });
        accountSymbolsMap.value = activeMap;
    } catch (e) {
        console.error(e);
    } finally {
        loadingSymbols.value = false;
    }
};

const saveSymbols = async () => {
    // Convert accountSymbolsMap to array of objects
    const symbolsPayload = Object.keys(accountSymbolsMap.value).map(symbol => {
        return {
            symbol: symbol,
            is_active: accountSymbolsMap.value[symbol]
        };
    });

    try {
        await axios.post(route('accounts.symbols.update', selectedAccountForSymbols.value.id), {
            symbols: symbolsPayload
        });
        symbolsDialog.value = false;
    } catch (e) {
        console.error(e);
    }
};

</script>

<template>
    <Head title="Accounts" />

    <AuthenticatedLayout>
        <template #header>
            Accounts
        </template>
        <template #headerActions>
            <Button icon="pi pi-plus" label="Add Binance Account" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2" @click="openNewAccount" />
        </template>

        <!-- KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="flex items-center space-x-4">
                        <div class="w-12 h-12 rounded-full bg-blue-50 text-blue-500 flex items-center justify-center text-xl"><i class="pi pi-users"></i></div>
                        <div><div class="text-sm text-slate-500 mb-1">Total Accounts</div><div class="text-xl font-bold">{{ kpis.total_accounts }}</div></div>
                    </div>
                </template>
            </Card>
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="flex items-center space-x-4">
                        <div class="w-12 h-12 rounded-full bg-emerald-50 text-emerald-500 flex items-center justify-center text-xl"><i class="pi pi-check-circle"></i></div>
                        <div><div class="text-sm text-slate-500 mb-1">Active Accounts</div><div class="text-xl font-bold">{{ kpis.active_accounts }}</div></div>
                    </div>
                </template>
            </Card>
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="flex items-center space-x-4">
                        <div class="w-12 h-12 rounded-full bg-emerald-50 text-emerald-500 flex items-center justify-center text-xl"><i class="pi pi-wallet"></i></div>
                        <div><div class="text-sm text-slate-500 mb-1">Total Value</div><div class="text-xl font-bold">{{ formatCurrency(kpis.total_portfolio_value) }}</div></div>
                    </div>
                </template>
            </Card>
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #content>
                    <div class="flex items-center space-x-4">
                        <div class="w-12 h-12 rounded-full bg-emerald-50 text-emerald-500 flex items-center justify-center text-xl"><i class="pi pi-chart-line"></i></div>
                        <div><div class="text-sm text-slate-500 mb-1">Daily PnL</div><div class="text-xl font-bold" :class="getPnLColorClass(kpis.total_daily_pnl)">{{ formatCurrency(kpis.total_daily_pnl) }}</div></div>
                    </div>
                </template>
            </Card>
        </div>

        <!-- Data Table -->
        <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700 mb-6">
            <template #content>
                <div class="overflow-x-auto">
                <DataTable :value="accounts" stripedRows tableStyle="min-width: 50rem" class="text-sm">
                    <Column field="name" header="Account">
                        <template #body="slotProps">
                            <div class="flex items-center">
                                <div class="w-10 h-10 bg-slate-100 dark:bg-slate-700 rounded-full flex items-center justify-center mr-3"><i class="pi pi-star-fill text-xl text-yellow-500"></i></div>
                                <div>
                                    <div class="font-bold text-slate-800 dark:text-slate-200">{{ slotProps.data.name }}</div>
                                </div>
                            </div>
                        </template>
                    </Column>
                    <Column field="status" header="Status">
                        <template #body="slotProps">
                            <div class="flex items-center text-xs font-medium space-x-2">
                                <ToggleSwitch 
                                    :modelValue="slotProps.data.status === 'Active'" 
                                    @change="toggleStatus(slotProps.data)" 
                                />
                                <span :class="slotProps.data.status === 'Active' ? 'text-emerald-500' : 'text-slate-400'">
                                    {{ slotProps.data.status }}
                                </span>
                            </div>
                        </template>
                    </Column>
                    <Column field="total_value" bodyClass="font-medium text-right" headerClass="text-right text-right-forced">
                        <template #header><div class="w-full text-right">Total Value (USDT)</div></template>
                        <template #body="slotProps"><div class="w-full text-right">$ {{ slotProps.data.total_value.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</div></template>
                    </Column>
                    <Column field="sync_start_date" header="Sync Start Date">
                        <template #body="slotProps">{{ slotProps.data.sync_start_date || 'N/A' }}</template>
                    </Column>
                    <Column field="last_sync_at" header="Last Sync" class="text-slate-500 text-xs"></Column>
                    <Column header="Actions" class="text-right">
                        <template #body="slotProps">
                            <div class="flex space-x-1 justify-end">
                                <Button icon="pi pi-list" outlined severity="secondary" size="small" class="w-8 h-8 p-0" title="Manage Sync Symbols" @click="openSymbols(slotProps.data)" />
                                <Button icon="pi pi-pencil" outlined severity="secondary" size="small" class="w-8 h-8 p-0" title="Edit Account" @click="editAccount(slotProps.data)" />
                            </div>
                        </template>
                    </Column>
                </DataTable>
                </div>
            </template>
        </Card>

    </AuthenticatedLayout>

    <!-- Account Dialog -->
    <Dialog v-model:visible="accountDialog" :style="{width: '450px'}" :header="isEdit ? 'Edit Account' : 'Add Binance Account'" :modal="true" class="p-fluid">
        <div class="space-y-4">
            <div class="field">
                <label for="name" class="block font-medium mb-1">Account Name</label>
                <InputText id="name" v-model="form.name" required autofocus />
                <small class="p-error" v-if="form.errors.name">{{ form.errors.name }}</small>
            </div>
            <div class="field">
                <label for="apiKey" class="block font-medium mb-1">API Key</label>
                <InputText id="apiKey" v-model="form.api_key" :required="!isEdit" :placeholder="isEdit ? 'Leave blank to keep existing' : ''" />
                <small class="p-error" v-if="form.errors.api_key">{{ form.errors.api_key }}</small>
            </div>
            <div class="field">
                <label for="secretKey" class="block font-medium mb-1">Secret Key</label>
                <InputText id="secretKey" v-model="form.secret_key" :required="!isEdit" :placeholder="isEdit ? 'Leave blank to keep existing' : ''" />
                <small class="p-error" v-if="form.errors.secret_key">{{ form.errors.secret_key }}</small>
            </div>
            <div class="field">
                <label for="syncStartDate" class="block font-medium mb-1">Sync Start Date</label>
                <DatePicker id="syncStartDate" v-model="form.sync_start_date" dateFormat="yy-mm-dd" showIcon />
                <small class="text-slate-500 block mt-1">Trades will only be synced from this date onwards.</small>
            </div>
        </div>
        <template #footer>
            <Button label="Cancel" icon="pi pi-times" text @click="accountDialog = false"/>
            <Button label="Save" icon="pi pi-check" @click="saveAccount" :loading="form.processing" />
        </template>
    </Dialog>

    <!-- Symbols Dialog -->
    <Dialog v-model:visible="symbolsDialog" :style="{width: '600px'}" :header="`Manage Sync Symbols: ${selectedAccountForSymbols?.name}`" :modal="true" class="p-fluid">
        <div v-if="loadingSymbols" class="flex justify-center p-8">
            <i class="pi pi-spin pi-spinner text-3xl text-blue-500"></i>
        </div>
        <div v-else>
            <div class="mb-4">
                <span class="p-input-icon-left w-full">
                    <i class="pi pi-search" />
                    <InputText v-model="searchQuery" placeholder="Search symbols (e.g. BTCUSDT)" class="w-full" />
                </span>
            </div>
            <div class="max-h-[400px] overflow-y-auto border border-slate-200 rounded">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 sticky top-0">
                        <tr>
                            <th class="p-3 border-b font-medium">Sync?</th>
                            <th class="p-3 border-b font-medium">Symbol</th>
                            <th class="p-3 border-b font-medium">Base / Quote</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="sym in availableSymbols.filter(s => s.symbol.toLowerCase().includes(searchQuery.toLowerCase()))" :key="sym.symbol" class="border-b last:border-0 hover:bg-slate-50">
                            <td class="p-3">
                                <Checkbox v-model="accountSymbolsMap[sym.symbol]" :binary="true" />
                            </td>
                            <td class="p-3 font-medium">{{ sym.symbol }}</td>
                            <td class="p-3 text-slate-500">{{ sym.baseAsset }} / {{ sym.quoteAsset }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <template #footer>
            <Button label="Cancel" icon="pi pi-times" text @click="symbolsDialog = false"/>
            <Button label="Save Symbols" icon="pi pi-check" @click="saveSymbols" :disabled="loadingSymbols" />
        </template>
    </Dialog>

</template>
