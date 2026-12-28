<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Review
 */
class ReviewResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'rating' => (int) $this->rating,
            'title' => $this->title,
            'body' => $this->body,
            'author' => $this->whenLoaded('user', fn (): ?string => $this->user?->name),
            'is_verified' => $this->order_id !== null,
            'created_at' => $this->created_at?->toDateString(),
            'created_at_human' => $this->created_at?->diffForHumans(),
        ];
    }
}
