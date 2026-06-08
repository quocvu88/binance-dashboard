<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from 'primevue/card';
import Button from 'primevue/button';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Tag from 'primevue/tag';
import Message from 'primevue/message';

const props = defineProps({
    accounts: Array,
    logs: Array,
    flash: Object
});

const form = useForm({});

const syncAll = () => {
    form.post(route('system.sync.all'));
};

const syncAccount = (id) => {
    form.post(route('system.sync.account', id));
};
</script>

<template>
    <Head title="System Sync" />

    <AuthenticatedLayout>
        <template #header>
            System Sync
        </template>
        <template #headerActions>
            <Button label="Sync All Active Accounts" icon="pi pi-sync" class="bg-blue-600 hover:bg-blue-700 text-white" :loading="form.processing" @click="syncAll" />
        </template>

        <div class="mb-6">
            <Message v-if="flash && flash.success" severity="success">{{ flash.success }}</Message>
            <Message v-if="flash && flash.error" severity="error">{{ flash.error }}</Message>
        </div>

        <div class="grid grid-cols-1 gap-6 mb-6">
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #title>Account Sync Status</template>
                <template #content>
                    <DataTable :value="accounts" stripedRows class="text-sm">
                        <Column field="name" header="Account Name"></Column>
                        <Column field="status" header="Status">
                            <template #body="slotProps">
                                <Tag :value="slotProps.data.status" :severity="slotProps.data.status === 'Active' ? 'success' : 'danger'" />
                            </template>
                        </Column>
                        <Column field="last_sync_at" header="Last Sync">
                            <template #body="slotProps">
                                {{ slotProps.data.last_sync_at ? new Date(slotProps.data.last_sync_at).toLocaleString() : 'Never' }}
                            </template>
                        </Column>
                        <Column header="Action" bodyClass="text-right">
                            <template #body="slotProps">
                                <Button label="Sync Now" icon="pi pi-sync" size="small" outlined @click="syncAccount(slotProps.data.id)" :disabled="slotProps.data.status !== 'Active' || form.processing" />
                            </template>
                        </Column>
                    </DataTable>
                </template>
            </Card>
        </div>

        <div class="grid grid-cols-1 gap-6">
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #title>Recent Sync Logs</template>
                <template #content>
                    <DataTable :value="logs" stripedRows class="text-sm">
                        <Column field="started_at" header="Time">
                            <template #body="slotProps">
                                {{ new Date(slotProps.data.started_at).toLocaleString() }}
                            </template>
                        </Column>
                        <Column field="account.name" header="Account">
                            <template #body="slotProps">
                                {{ slotProps.data.account ? slotProps.data.account.name : 'System/All' }}
                            </template>
                        </Column>
                        <Column field="status" header="Status">
                            <template #body="slotProps">
                                <Tag :value="slotProps.data.status" :severity="slotProps.data.status === 'Success' ? 'success' : (slotProps.data.status === 'Failed' ? 'danger' : 'info')" />
                            </template>
                        </Column>
                        <Column field="details" header="Details">
                            <template #body="slotProps">
                                <div class="text-xs text-slate-500 truncate max-w-md" :title="slotProps.data.details">
                                    {{ slotProps.data.details }}
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>
            </Card>
        </div>
    </AuthenticatedLayout>
</template>
