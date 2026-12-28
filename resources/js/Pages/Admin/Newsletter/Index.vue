<script setup>
import { reactive, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Search, Trash2 } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ConfirmationDialog from '@/Components/ConfirmationDialog.vue';

const props = defineProps({
    subscribers: {
        type: Object,
        required: true,
    },
    stats: {
        type: Object,
        default: () => ({ total: 0, subscribed: 0, unsubscribed: 0 }),
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
});

const filters = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
});

const applyFilters = () => {
    router.get('/admin/newsletter', { ...filters }, { preserveState: true, replace: true, preserveScroll: true });
};

const confirming = ref(null);
const deleting = ref(false);

const confirmDelete = () => {
    deleting.value = true;
    router.delete(`/admin/newsletter/${confirming.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            confirming.value = null;
        },
    });
};
</script>

<template>
    <Head title="Newsletter" />

    <AdminLayout title="Newsletter" subtitle="Your subscriber list and engagement at a glance.">
        <div class="mb-6 grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-black/5 bg-white p-5">
                <p class="text-sm text-muted">Total</p>
                <p class="mt-2 text-2xl font-semibold text-ink">{{ props.stats.total }}</p>
            </div>
            <div class="rounded-2xl border border-black/5 bg-white p-5">
                <p class="text-sm text-muted">Subscribed</p>
                <p class="mt-2 text-2xl font-semibold text-emerald-600">{{ props.stats.subscribed }}</p>
            </div>
            <div class="rounded-2xl border border-black/5 bg-white p-5">
                <p class="text-sm text-muted">Unsubscribed</p>
                <p class="mt-2 text-2xl font-semibold text-muted">{{ props.stats.unsubscribed }}</p>
            </div>
        </div>

        <form class="mb-6 flex flex-wrap items-center gap-3" @submit.prevent="applyFilters">
            <div class="relative min-w-[220px] flex-1">
                <Search :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted" />
                <input
                    v-model="filters.search"
                    type="search"
                    placeholder="Search by email"
                    class="w-full rounded-lg border border-black/10 bg-white py-2.5 pl-9 pr-3 text-sm text-ink outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20"
                />
            </div>

            <select
                v-model="filters.status"
                class="rounded-lg border border-black/10 bg-white px-3 py-2.5 text-sm text-ink outline-none transition focus:border-accent"
                @change="applyFilters"
            >
                <option value="">All</option>
                <option value="subscribed">Subscribed</option>
                <option value="unsubscribed">Unsubscribed</option>
            </select>
        </form>

        <div v-if="props.subscribers.data.length" class="overflow-hidden rounded-2xl border border-black/5 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead class="bg-surface text-xs uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-6 py-3 font-medium">Email</th>
                            <th class="px-6 py-3 font-medium">Name</th>
                            <th class="px-6 py-3 font-medium">Status</th>
                            <th class="px-6 py-3 font-medium">Subscribed</th>
                            <th class="px-6 py-3 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/5">
                        <tr v-for="subscriber in props.subscribers.data" :key="subscriber.id" class="transition hover:bg-surface/60">
                            <td class="px-6 py-3 font-medium text-ink">{{ subscriber.email }}</td>
                            <td class="px-6 py-3 text-muted">{{ subscriber.name ?? '—' }}</td>
                            <td class="px-6 py-3">
                                <span
                                    :class="[
                                        'rounded-full px-2.5 py-1 text-xs font-medium',
                                        subscriber.is_subscribed ? 'bg-emerald-50 text-emerald-700' : 'bg-surface text-muted',
                                    ]"
                                >
                                    {{ subscriber.is_subscribed ? 'Subscribed' : 'Unsubscribed' }}
                                </span>
                            </td>
                            <td class="px-6 py-3 text-muted">{{ subscriber.subscribed_at_human ?? '—' }}</td>
                            <td class="px-6 py-3">
                                <div class="flex justify-end">
                                    <button
                                        type="button"
                                        class="rounded-lg p-2 text-muted transition hover:bg-red-50 hover:text-red-600"
                                        aria-label="Remove subscriber"
                                        @click="confirming = subscriber"
                                    >
                                        <Trash2 :size="16" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <EmptyState v-else title="No subscribers" message="Subscribers will appear here once people join the list." />

        <div class="mt-6">
            <Pagination :links="props.subscribers.meta?.links ?? []" :meta="props.subscribers.meta ?? {}" />
        </div>

        <ConfirmationDialog
            :open="confirming !== null"
            title="Remove subscriber"
            :message="confirming ? `Remove ${confirming.email} from the list?` : ''"
            confirm-label="Remove"
            :processing="deleting"
            @confirm="confirmDelete"
            @close="confirming = null"
        />
    </AdminLayout>
</template>
