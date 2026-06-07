<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import Card from 'primevue/card';
import Select from 'primevue/select';
import InputText from 'primevue/inputtext';
import Button from 'primevue/button';
import Message from 'primevue/message';
import { ref, computed } from 'vue';
import axios from 'axios';
import VueJsonPretty from 'vue-json-pretty';
import 'vue-json-pretty/lib/styles.css';

const props = defineProps({
    accounts: Array,
});

const functions = [
    { name: 'Get Account Info', value: 'getAccount', needsAccount: true },
    { name: 'Get Simple Earn Account', value: 'getSimpleEarnAccount', needsAccount: true },
    { name: 'Get Simple Earn Flexible Positions', value: 'getSimpleEarnFlexiblePositions', needsAccount: true },
    { name: 'Get My Trades', value: 'getMyTrades', needsAccount: true },
    { name: 'Get Exchange Info', value: 'getExchangeInfo', needsAccount: false },
    { name: 'Get Ticker Price', value: 'getTickerPrice', needsAccount: false },
    { name: 'Get Historical Kline', value: 'getHistoricalKline', needsAccount: false },
];

const selectedFunction = ref(functions[0].value);
const selectedAccount = ref(props.accounts.length > 0 ? props.accounts[0].id : null);
const symbol = ref('BTCUSDT');
const limit = ref(10);
const interval = ref('1d');

const loading = ref(false);
const error = ref(null);
const result = ref(null);

const currentFunctionDef = computed(() => {
    return functions.find(f => f.value === selectedFunction.value);
});

const executeApi = async () => {
    loading.value = true;
    error.value = null;
    result.value = null;

    try {
        const payload = {
            function_name: selectedFunction.value,
            account_id: selectedAccount.value,
            params: {
                symbol: symbol.value,
                limit: limit.value,
                interval: interval.value,
            }
        };

        const response = await axios.post(route('api-tester.call'), payload);
        result.value = response.data.data;
    } catch (err) {
        error.value = err.response?.data?.error || err.message || 'An error occurred';
    } finally {
        loading.value = false;
    }
};
</script>

<template>
    <Head title="API Tester" />

    <AuthenticatedLayout>
        <template #header>
            API Tester
        </template>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Controls -->
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700 h-fit">
                <template #title>
                    <span class="text-lg font-semibold text-slate-800 dark:text-slate-100">Parameters</span>
                </template>
                <template #content>
                    <div class="space-y-4 text-sm mt-4">
                        <div>
                            <div class="mb-1 font-medium text-slate-600">Function</div>
                            <Select v-model="selectedFunction" :options="functions" optionLabel="name" optionValue="value" class="w-full text-sm" />
                        </div>
                        
                        <div v-if="currentFunctionDef?.needsAccount">
                            <div class="mb-1 font-medium text-slate-600">Account</div>
                            <Select v-model="selectedAccount" :options="accounts" optionLabel="name" optionValue="id" placeholder="Select Account" class="w-full text-sm" />
                        </div>

                        <div v-if="['getMyTrades', 'getTickerPrice', 'getHistoricalKline', 'getSimpleEarnFlexiblePositions'].includes(selectedFunction)">
                            <div class="mb-1 font-medium text-slate-600">Symbol / Asset</div>
                            <InputText v-model="symbol" placeholder="e.g. BTCUSDT (or just BTC for Earn)" class="w-full text-sm" />
                        </div>

                        <div v-if="selectedFunction === 'getMyTrades'">
                            <div class="mb-1 font-medium text-slate-600">Limit</div>
                            <InputText v-model="limit" type="number" class="w-full text-sm" />
                        </div>

                        <div v-if="selectedFunction === 'getHistoricalKline'">
                            <div class="mb-1 font-medium text-slate-600">Interval</div>
                            <InputText v-model="interval" placeholder="e.g. 1d, 1h, 15m" class="w-full text-sm" />
                        </div>

                        <Button label="Execute API Call" icon="pi pi-play" @click="executeApi" :loading="loading" class="w-full mt-4 bg-blue-600 hover:bg-blue-700 text-white" />
                    </div>
                </template>
            </Card>

            <!-- Results -->
            <Card class="lg:col-span-2 bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700 min-h-[500px]">
                <template #title>
                    <span class="text-lg font-semibold text-slate-800 dark:text-slate-100">Response Data</span>
                </template>
                <template #content>
                    <div class="mt-4">
                        <Message v-if="error" severity="error" :closable="false" class="mb-4">{{ error }}</Message>
                        
                        <div v-if="result !== null" class="bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-700 p-4 overflow-auto max-h-[600px] text-xs">
                            <VueJsonPretty :data="result" :deep="3" :showLineNumber="true" :showIcon="true" :collapsedOnClickBrackets="true" :showLength="true" />
                        </div>
                        <div v-else-if="!loading && !error" class="text-slate-400 italic text-sm flex items-center justify-center h-[300px]">
                            Select parameters and click execute to see the response.
                        </div>
                        <div v-if="loading" class="flex items-center justify-center h-[300px]">
                            <i class="pi pi-spin pi-spinner text-4xl text-slate-300"></i>
                        </div>
                    </div>
                </template>
            </Card>
        </div>
    </AuthenticatedLayout>
</template>
