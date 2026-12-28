<?php

namespace Tests\Feature\Admin;

use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NewsletterManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_browse_subscribers_with_stats(): void
    {
        NewsletterSubscriber::factory()->count(2)->create();
        NewsletterSubscriber::factory()->unsubscribed()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/newsletter')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Newsletter/Index')
                ->has('subscribers.data', 3)
                ->where('stats.total', 3)
                ->where('stats.subscribed', 2)
                ->where('stats.unsubscribed', 1)
            );
    }

    public function test_subscribers_can_be_filtered_by_status(): void
    {
        NewsletterSubscriber::factory()->create();
        NewsletterSubscriber::factory()->unsubscribed()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/newsletter?status=unsubscribed')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('subscribers.data', 1));
    }

    public function test_an_admin_can_remove_a_subscriber(): void
    {
        $subscriber = NewsletterSubscriber::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete("/admin/newsletter/{$subscriber->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('newsletter_subscribers', ['id' => $subscriber->id]);
    }
}
