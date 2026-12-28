<script setup>
import { reactive, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Check, CheckCheck, Star, Trash2, X } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import EmptyState from '@/Components/EmptyState.vue';
import RatingStars from '@/Components/RatingStars.vue';
import ConfirmationDialog from '@/Components/ConfirmationDialog.vue';

const props = defineProps({
    reviews: {
        type: Object,
        required: true,
    },
    stats: {
        type: Object,
        default: () => ({ total: 0, pending: 0, approved: 0, average: 0 }),
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
});

const filters = reactive({
    status: props.filters.status ?? '',
    rating: props.filters.rating ?? '',
});

const applyFilters = () => {
    const params = {};
    if (filters.status) {
        params.status = filters.status;
    }
    if (filters.rating) {
        params.rating = filters.rating;
    }

    router.get('/admin/reviews', params, { preserveState: true, replace: true, preserveScroll: true });
};

const processing = ref(null);

const moderate = (review, action) => {
    processing.value = review.id;
    router.patch(`/admin/reviews/${review.id}/${action}`, {}, {
        preserveScroll: true,
        onFinish: () => (processing.value = null),
    });
};

const confirming = ref(null);
const deleting = ref(false);

const confirmDelete = () => {
    deleting.value = true;
    router.delete(`/admin/reviews/${confirming.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            confirming.value = null;
        },
    });
};
</script>

<template>
    <Head title="Reviews" />

    <AdminLayout title="Reviews" subtitle="Moderate customer feedback before it appears on the storefront.">
        <div class="mb-6 grid gap-4 sm:grid-cols-4">
            <div class="rounded-2xl border border-black/5 bg-white p-5">
                <p class="text-sm text-muted">Total</p>
                <p class="mt-2 text-2xl font-semibold text-ink">{{ props.stats.total }}</p>
            </div>
            <div class="rounded-2xl border border-black/5 bg-white p-5">
                <p class="text-sm text-muted">Pending</p>
                <p class="mt-2 text-2xl font-semibold text-amber-600">{{ props.stats.pending }}</p>
            </div>
            <div class="rounded-2xl border border-black/5 bg-white p-5">
                <p class="text-sm text-muted">Approved</p>
                <p class="mt-2 text-2xl font-semibold text-emerald-600">{{ props.stats.approved }}</p>
            </div>
            <div class="rounded-2xl border border-black/5 bg-white p-5">
                <p class="text-sm text-muted">Average</p>
                <div class="mt-2 flex items-center gap-2">
                    <span class="text-2xl font-semibold text-ink">{{ props.stats.average }}</span>
                    <Star :size="18" class="fill-ink text-ink" />
                </div>
            </div>
        </div>

        <div class="mb-6 flex flex-wrap items-center gap-3">
            <select
                v-model="filters.status"
                class="rounded-lg border border-black/10 bg-white px-3 py-2.5 text-sm text-ink outline-none transition focus:border-accent"
                @change="applyFilters"
            >
                <option value="">All reviews</option>
                <option value="pending">Pending</option>
                <option value="approved">Approved</option>
            </select>

            <select
                v-model="filters.rating"
                class="rounded-lg border border-black/10 bg-white px-3 py-2.5 text-sm text-ink outline-none transition focus:border-accent"
                @change="applyFilters"
            >
                <option value="">Any rating</option>
                <option v-for="star in [5, 4, 3, 2, 1]" :key="star" :value="star">{{ star }} stars</option>
            </select>
        </div>

        <div v-if="props.reviews.data.length" class="space-y-4">
            <article v-for="review in props.reviews.data" :key="review.id" class="rounded-2xl border border-black/5 bg-white p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-3">
                            <RatingStars :rating="review.rating" :show-count="false" />
                            <span
                                :class="[
                                    'rounded-full px-2.5 py-1 text-xs font-medium',
                                    review.is_approved ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700',
                                ]"
                            >
                                {{ review.is_approved ? 'Approved' : 'Pending' }}
                            </span>
                            <span v-if="review.is_verified" class="rounded-full bg-surface px-2.5 py-1 text-xs text-muted">Verified purchase</span>
                        </div>

                        <p v-if="review.title" class="mt-3 text-sm font-semibold text-ink">{{ review.title }}</p>
                        <p class="mt-1 text-sm leading-relaxed text-muted">{{ review.body }}</p>

                        <p class="mt-3 text-xs text-muted">
                            {{ review.author ?? 'Anonymous' }} · {{ review.created_at_human }}
                            <template v-if="review.product">
                                · on
                                <Link :href="`/shop/${review.product.slug}`" class="text-accent hover:underline">
                                    {{ review.product.name }}
                                </Link>
                            </template>
                        </p>
                    </div>

                    <div class="flex items-center gap-1">
                        <button
                            v-if="!review.is_approved"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-3 py-2 text-xs font-medium text-emerald-700 transition hover:bg-emerald-100"
                            :disabled="processing === review.id"
                            @click="moderate(review, 'approve')"
                        >
                            <Check :size="14" />
                            Approve
                        </button>
                        <button
                            v-else
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-surface px-3 py-2 text-xs font-medium text-ink transition hover:bg-surface/70"
                            :disabled="processing === review.id"
                            @click="moderate(review, 'reject')"
                        >
                            <X :size="14" />
                            Hide
                        </button>
                        <button
                            type="button"
                            class="rounded-lg p-2 text-muted transition hover:bg-red-50 hover:text-red-600"
                            aria-label="Delete review"
                            @click="confirming = review"
                        >
                            <Trash2 :size="16" />
                        </button>
                    </div>
                </div>
            </article>
        </div>

        <EmptyState v-else title="No reviews found" message="Adjust the filters or wait for customers to leave feedback." :icon="CheckCheck" />

        <div class="mt-6">
            <Pagination :links="props.reviews.meta?.links ?? []" :meta="props.reviews.meta ?? {}" />
        </div>

        <ConfirmationDialog
            :open="confirming !== null"
            title="Delete review"
            message="This review will be permanently removed and product ratings recalculated."
            confirm-label="Delete"
            :processing="deleting"
            @confirm="confirmDelete"
            @close="confirming = null"
        />
    </AdminLayout>
</template>
