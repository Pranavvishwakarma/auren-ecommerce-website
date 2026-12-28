<?php

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReviewModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_browse_reviews_with_stats(): void
    {
        Review::factory()->approved()->create();
        Review::factory()->pending()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/reviews')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Reviews/Index')
                ->has('reviews.data', 2)
                ->where('stats.total', 2)
                ->where('stats.pending', 1)
                ->where('stats.approved', 1)
            );
    }

    public function test_approving_a_review_recalculates_the_product_rating(): void
    {
        $product = Product::factory()->create(['rating_avg' => 0, 'rating_count' => 0]);
        $review = Review::factory()->pending()->fiveStar()->create(['product_id' => $product->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->patch("/admin/reviews/{$review->id}/approve")
            ->assertRedirect();

        $this->assertTrue($review->fresh()->is_approved);
        $this->assertSame(5.0, (float) $product->fresh()->rating_avg);
        $this->assertSame(1, $product->fresh()->rating_count);
    }

    public function test_rejecting_a_review_hides_it_and_recalculates_the_rating(): void
    {
        $product = Product::factory()->create();
        $review = Review::factory()->approved()->fiveStar()->create(['product_id' => $product->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->patch("/admin/reviews/{$review->id}/reject")
            ->assertRedirect();

        $this->assertFalse($review->fresh()->is_approved);
        $this->assertSame(0, $product->fresh()->rating_count);
    }

    public function test_deleting_a_review_removes_it_and_recalculates_the_rating(): void
    {
        $product = Product::factory()->create();
        $review = Review::factory()->approved()->create(['product_id' => $product->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->delete("/admin/reviews/{$review->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
        $this->assertSame(0, $product->fresh()->rating_count);
    }

    public function test_a_customer_cannot_moderate_reviews(): void
    {
        $review = Review::factory()->pending()->create();

        $this->actingAs(User::factory()->create())
            ->patch("/admin/reviews/{$review->id}/approve")
            ->assertForbidden();

        $this->assertFalse($review->fresh()->is_approved);
    }
}
