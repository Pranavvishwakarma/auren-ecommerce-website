<?php

namespace App\Http\Resources\Admin;

use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin NewsletterSubscriber
 */
class AdminNewsletterResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'name' => $this->name,
            'is_subscribed' => (bool) $this->is_subscribed,
            'subscribed_at' => $this->subscribed_at?->toDateString(),
            'subscribed_at_human' => $this->subscribed_at?->diffForHumans(),
            'created_at' => $this->created_at?->toDateString(),
        ];
    }
}
