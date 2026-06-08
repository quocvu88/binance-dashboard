<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from 'primevue/card';
import Button from 'primevue/button';
import Select from 'primevue/select';
import Message from 'primevue/message';
import FileUpload from 'primevue/fileupload';

const props = defineProps({
    accounts: Array,
    flash: Object
});

const form = useForm({
    account_id: props.accounts.length > 0 ? props.accounts[0].id : null,
    data_type: 'spot_trades',
    file: null,
});

const dataTypes = [
    { label: 'Spot Trades', value: 'spot_trades' },
    { label: 'P2P History', value: 'p2p_history' },
    { label: 'Crypto Transfers', value: 'crypto_transfers' }
];

const onFileSelect = (event) => {
    form.file = event.files[0];
};

const submit = () => {
    form.post(route('import.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('file');
        }
    });
};
</script>

<template>
    <AuthenticatedLayout title="Import Data">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Import Binance CSV Data
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <Message v-if="flash && flash.success" severity="success" class="mb-4">{{ flash.success }}</Message>
                <Message v-if="flash && flash.error" severity="error" class="mb-4">{{ flash.error }}</Message>
                
                <Card>
                    <template #title>Upload Exported CSV</template>
                    <template #content>
                        <p class="text-sm text-gray-600 mb-6">
                            You can upload historical data exported from Binance. The system will automatically skip duplicate records if they already exist from previous syncs.
                        </p>

                        <form @submit.prevent="submit" class="space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Account</label>
                                    <Select v-model="form.account_id" :options="accounts" optionLabel="name" optionValue="id" placeholder="Select Account" class="w-full" />
                                    <div v-if="form.errors.account_id" class="text-red-500 text-xs mt-1">{{ form.errors.account_id }}</div>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Data Type</label>
                                    <Select v-model="form.data_type" :options="dataTypes" optionLabel="label" optionValue="value" class="w-full" />
                                    <div v-if="form.errors.data_type" class="text-red-500 text-xs mt-1">{{ form.errors.data_type }}</div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">CSV File</label>
                                <FileUpload mode="basic" name="file" accept=".csv" :maxFileSize="10000000" @select="onFileSelect" :auto="false" chooseLabel="Choose CSV File" class="w-full md:w-auto" />
                                <div v-if="form.file" class="mt-2 text-sm text-gray-600">Selected file: {{ form.file.name }}</div>
                                <div v-if="form.errors.file" class="text-red-500 text-xs mt-1">{{ form.errors.file }}</div>
                            </div>

                            <div class="flex justify-end pt-4 border-t">
                                <Button type="submit" label="Import Data" icon="pi pi-upload" :loading="form.processing" />
                            </div>
                        </form>
                    </template>
                </Card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
