<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import Card from 'primevue/card';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Button from 'primevue/button';
import Tag from 'primevue/tag';

const props = defineProps({
    schedules: Array,
    logs: Array,
});

const runJob = (jobId) => {
    router.post(route('system.schedule.run'), { job_id: jobId }, {
        preserveScroll: true,
        onSuccess: (page) => {
            if (page.props.flash.success) {
                alert(page.props.flash.success);
            }
        },
        onError: () => {
            alert('Failed to run the job.');
        }
    });
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    const date = new Date(dateString);
    return date.toLocaleString('en-US', { hour12: false, year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', second: '2-digit' }).replace(',', '');
};
</script>

<template>
    <Head title="System Schedule" />

    <AuthenticatedLayout>
        <template #header>
            Cron Schedule & Sync History
        </template>

        <div class="space-y-6">
            <!-- Scheduled Tasks Section -->
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #title>
                    <div class="text-base font-semibold text-slate-800 dark:text-slate-100">
                        <i class="pi pi-clock mr-2 text-blue-500"></i> Scheduled Tasks (Cron Jobs)
                    </div>
                </template>
                <template #content>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div v-for="job in schedules" :key="job.id" class="p-4 rounded-lg border border-slate-200 dark:border-slate-700 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <div class="font-bold text-slate-800 dark:text-slate-200 text-lg">{{ job.name }}</div>
                                    <Tag :value="job.frequency" severity="info" class="text-xs" />
                                </div>
                                <div class="text-sm text-slate-600 dark:text-slate-400 mb-4">{{ job.description }}</div>
                            </div>
                            <div class="flex justify-end">
                                <Button label="Run Now" icon="pi pi-play" size="small" @click="runJob(job.id)" class="bg-blue-600 hover:bg-blue-700 text-white" />
                            </div>
                        </div>
                    </div>
                </template>
            </Card>

            <!-- Sync History Section -->
            <Card class="bg-white dark:bg-slate-800 shadow-sm border border-slate-100 dark:border-slate-700">
                <template #title>
                    <div class="text-base font-semibold text-slate-800 dark:text-slate-100">
                        <i class="pi pi-history mr-2 text-blue-500"></i> Sync History (Recent Logs)
                    </div>
                </template>
                <template #content>
                    <DataTable :value="logs" stripedRows tableStyle="min-width: 50rem" class="text-sm">
                        <Column field="id" header="ID" class="w-16"></Column>
                        <Column field="type" header="Type" class="font-medium"></Column>
                        <Column header="Account">
                            <template #body="slotProps">
                                {{ slotProps.data.account ? slotProps.data.account.name : 'System/All' }}
                            </template>
                        </Column>
                        <Column field="status" header="Status">
                            <template #body="slotProps">
                                <Tag v-if="slotProps.data.status === 'Success'" value="Success" severity="success" />
                                <Tag v-else-if="slotProps.data.status === 'Running'" value="Running" severity="warning" />
                                <Tag v-else value="Failed" severity="danger" />
                            </template>
                        </Column>
                        <Column header="Started At">
                            <template #body="slotProps">
                                {{ formatDate(slotProps.data.started_at) }}
                            </template>
                        </Column>
                        <Column header="Duration">
                            <template #body="slotProps">
                                {{ slotProps.data.duration !== null ? slotProps.data.duration + 's' : '-' }}
                            </template>
                        </Column>
                        <Column field="message" header="Message" class="text-xs text-slate-500 max-w-xs truncate"></Column>
                    </DataTable>
                </template>
            </Card>
        </div>
    </AuthenticatedLayout>
</template>
