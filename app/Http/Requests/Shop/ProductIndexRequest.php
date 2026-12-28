<?php

namespace App\Http\Requests\Shop;

use Illuminate\Foundation\Http\FormRequest;

class ProductIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100', 'exists:categories,slug'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'sort' => ['nullable', 'in:featured,newest,price_asc,price_desc,rating'],
            'sale' => ['nullable', 'boolean'],
            'in_stock' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * The normalised filter set used to build the catalog query.
     *
     * @return array{q: ?string, category: ?string, min_price: ?float, max_price: ?float, sort: string, sale: bool, in_stock: bool}
     */
    public function filters(): array
    {
        return [
            'q' => $this->filled('q') ? trim((string) $this->string('q')) : null,
            'category' => $this->filled('category') ? (string) $this->string('category') : null,
            'min_price' => $this->filled('min_price') ? (float) $this->input('min_price') : null,
            'max_price' => $this->filled('max_price') ? (float) $this->input('max_price') : null,
            'sort' => $this->filled('sort') ? (string) $this->string('sort') : 'featured',
            'sale' => $this->boolean('sale'),
            'in_stock' => $this->boolean('in_stock'),
        ];
    }
}
