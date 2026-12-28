<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PrimaryButton from '@/Components/Form/PrimaryButton.vue';
import InputError from '@/Components/Form/InputError.vue';

const props = defineProps({
    product: {
        type: Object,
        default: null,
    },
    categories: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    category_id: props.product?.category_id ?? props.categories[0]?.id ?? '',
    name: props.product?.name ?? '',
    slug: props.product?.slug ?? '',
    sku: props.product?.sku ?? '',
    short_description: props.product?.short_description ?? '',
    description: props.product?.description ?? '',
    price: props.product?.price ?? '',
    compare_at_price: props.product?.compare_at_price ?? '',
    currency: props.product?.currency ?? 'USD',
    stock: props.product?.stock ?? 0,
    low_stock_threshold: props.product?.low_stock_threshold ?? 5,
    is_active: props.product?.is_active ?? true,
    is_featured: props.product?.is_featured ?? false,
    is_new_arrival: props.product?.is_new_arrival ?? false,
    is_best_seller: props.product?.is_best_seller ?? false,
    meta_title: props.product?.meta_title ?? '',
    meta_description: props.product?.meta_description ?? '',
    published_at: props.product?.published_at ?? '',
});

const isEditing = computed(() => props.product !== null);

const fieldClass =
    'mt-2 block w-full rounded-lg border border-black/10 bg-white px-4 py-3 text-sm text-ink outline-none transition placeholder:text-muted/60 focus:border-accent focus:ring-2 focus:ring-accent/20';

const submit = () => {
    if (isEditing.value) {
        form.put(`/admin/products/${props.product.slug}`);
    } else {
        form.post('/admin/products');
    }
};

const flags = [
    { key: 'is_active', label: 'Active', hint: 'Visible on the storefront' },
    { key: 'is_featured', label: 'Featured', hint: 'Highlight on the homepage' },
    { key: 'is_new_arrival', label: 'New arrival', hint: 'Include in new arrivals' },
    { key: 'is_best_seller', label: 'Best seller', hint: 'Include in best sellers' },
];
</script>

<template>
    <Head :title="isEditing ? 'Edit product' : 'New product'" />

    <AdminLayout :title="isEditing ? 'Edit product' : 'New product'">
        <div class="mb-6">
            <Link href="/admin/products" class="inline-flex items-center gap-2 text-sm text-muted transition hover:text-ink">
                <ArrowLeft :size="15" />
                Back to products
            </Link>
        </div>

        <form class="grid gap-6 lg:grid-cols-3" @submit.prevent="submit">
            <div class="space-y-6 lg:col-span-2">
                <section class="rounded-2xl border border-black/5 bg-white p-6">
                    <h2 class="text-sm font-semibold text-ink">Details</h2>

                    <div class="mt-5 space-y-4">
                        <div>
                            <label for="name" class="block text-sm font-medium text-ink">Name</label>
                            <input id="name" v-model="form.name" type="text" :class="fieldClass" placeholder="AUREN Wireless Headphones" />
                            <InputError :message="form.errors.name" />
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="slug" class="block text-sm font-medium text-ink">Slug</label>
                                <input id="slug" v-model="form.slug" type="text" :class="fieldClass" placeholder="auto-generated" />
                                <InputError :message="form.errors.slug" />
                            </div>
                            <div>
                                <label for="sku" class="block text-sm font-medium text-ink">SKU</label>
                                <input id="sku" v-model="form.sku" type="text" :class="fieldClass" placeholder="AUR-HDP-0001" />
                                <InputError :message="form.errors.sku" />
                            </div>
                        </div>

                        <div>
                            <label for="category_id" class="block text-sm font-medium text-ink">Category</label>
                            <select id="category_id" v-model="form.category_id" :class="fieldClass">
                                <option value="" disabled>Select a category</option>
                                <option v-for="category in categories" :key="category.id" :value="category.id">
                                    {{ category.name }}
                                </option>
                            </select>
                            <InputError :message="form.errors.category_id" />
                        </div>

                        <div>
                            <label for="short_description" class="block text-sm font-medium text-ink">Short description</label>
                            <input id="short_description" v-model="form.short_description" type="text" :class="fieldClass" />
                            <InputError :message="form.errors.short_description" />
                        </div>

                        <div>
                            <label for="description" class="block text-sm font-medium text-ink">Description</label>
                            <textarea id="description" v-model="form.description" rows="6" :class="fieldClass" />
                            <InputError :message="form.errors.description" />
                        </div>
                    </div>
                </section>

                <section class="rounded-2xl border border-black/5 bg-white p-6">
                    <h2 class="text-sm font-semibold text-ink">Search engine</h2>

                    <div class="mt-5 space-y-4">
                        <div>
                            <label for="meta_title" class="block text-sm font-medium text-ink">Meta title</label>
                            <input id="meta_title" v-model="form.meta_title" type="text" :class="fieldClass" />
                            <InputError :message="form.errors.meta_title" />
                        </div>
                        <div>
                            <label for="meta_description" class="block text-sm font-medium text-ink">Meta description</label>
                            <textarea id="meta_description" v-model="form.meta_description" rows="3" :class="fieldClass" />
                            <InputError :message="form.errors.meta_description" />
                        </div>
                    </div>
                </section>
            </div>

            <div class="space-y-6">
                <section class="rounded-2xl border border-black/5 bg-white p-6">
                    <h2 class="text-sm font-semibold text-ink">Pricing</h2>

                    <div class="mt-5 space-y-4">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="price" class="block text-sm font-medium text-ink">Price</label>
                                <input id="price" v-model="form.price" type="number" step="0.01" min="0" :class="fieldClass" />
                                <InputError :message="form.errors.price" />
                            </div>
                            <div>
                                <label for="compare_at_price" class="block text-sm font-medium text-ink">Compare at</label>
                                <input id="compare_at_price" v-model="form.compare_at_price" type="number" step="0.01" min="0" :class="fieldClass" />
                                <InputError :message="form.errors.compare_at_price" />
                            </div>
                        </div>

                        <div>
                            <label for="currency" class="block text-sm font-medium text-ink">Currency</label>
                            <input id="currency" v-model="form.currency" type="text" maxlength="3" :class="fieldClass" />
                            <InputError :message="form.errors.currency" />
                        </div>
                    </div>
                </section>

                <section class="rounded-2xl border border-black/5 bg-white p-6">
                    <h2 class="text-sm font-semibold text-ink">Inventory</h2>

                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="stock" class="block text-sm font-medium text-ink">Stock</label>
                            <input id="stock" v-model="form.stock" type="number" min="0" :class="fieldClass" />
                            <InputError :message="form.errors.stock" />
                        </div>
                        <div>
                            <label for="low_stock_threshold" class="block text-sm font-medium text-ink">Low stock at</label>
                            <input id="low_stock_threshold" v-model="form.low_stock_threshold" type="number" min="0" :class="fieldClass" />
                            <InputError :message="form.errors.low_stock_threshold" />
                        </div>
                    </div>
                </section>

                <section class="rounded-2xl border border-black/5 bg-white p-6">
                    <h2 class="text-sm font-semibold text-ink">Visibility</h2>

                    <div class="mt-5 space-y-3">
                        <label
                            v-for="flag in flags"
                            :key="flag.key"
                            class="flex items-start gap-3 rounded-lg border border-black/5 p-3 transition hover:bg-surface/60"
                        >
                            <input
                                v-model="form[flag.key]"
                                type="checkbox"
                                class="mt-0.5 h-4 w-4 rounded border-black/20 text-accent focus:ring-accent/30"
                            />
                            <span>
                                <span class="block text-sm font-medium text-ink">{{ flag.label }}</span>
                                <span class="block text-xs text-muted">{{ flag.hint }}</span>
                            </span>
                        </label>
                    </div>

                    <div class="mt-4">
                        <label for="published_at" class="block text-sm font-medium text-ink">Published at</label>
                        <input id="published_at" v-model="form.published_at" type="date" :class="fieldClass" />
                        <InputError :message="form.errors.published_at" />
                    </div>
                </section>

                <div class="flex items-center gap-3">
                    <div class="flex-1">
                        <PrimaryButton :loading="form.processing">
                            {{ isEditing ? 'Save changes' : 'Create product' }}
                        </PrimaryButton>
                    </div>
                    <Link href="/admin/products" class="text-sm font-medium text-muted transition hover:text-ink">
                        Cancel
                    </Link>
                </div>
            </div>
        </form>
    </AdminLayout>
</template>
