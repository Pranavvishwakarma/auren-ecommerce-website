<?php

namespace App\Http\Requests\Checkout;

use App\Enums\DeliveryMethod;
use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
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
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'string', 'email', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:40'],
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:40'],
            'line1' => ['required', 'string', 'max:255'],
            'line2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['required', 'string', 'max:20'],
            'country' => ['required', 'string', 'max:60'],
            'delivery_method' => ['required', Rule::enum(DeliveryMethod::class)],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function deliveryMethod(): DeliveryMethod
    {
        return DeliveryMethod::from($this->string('delivery_method')->value());
    }

    public function paymentMethod(): PaymentMethod
    {
        return PaymentMethod::from($this->string('payment_method')->value());
    }

    /**
     * The shipping address snapshot stored on the order.
     *
     * @return array<string, string|null>
     */
    public function shippingSnapshot(): array
    {
        return [
            'full_name' => (string) $this->input('full_name'),
            'phone' => (string) $this->input('phone'),
            'line1' => (string) $this->input('line1'),
            'line2' => $this->input('line2'),
            'city' => (string) $this->input('city'),
            'state' => $this->input('state'),
            'postal_code' => (string) $this->input('postal_code'),
            'country' => (string) $this->input('country'),
        ];
    }

    /**
     * The customer details stored on the order.
     *
     * @return array{name: string, email: string, phone: string|null}
     */
    public function customer(): array
    {
        return [
            'name' => (string) $this->input('customer_name'),
            'email' => (string) $this->input('customer_email'),
            'phone' => $this->input('customer_phone'),
        ];
    }
}
