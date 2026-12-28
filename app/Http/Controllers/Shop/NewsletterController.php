<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\NewsletterSubscriptionRequest;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class NewsletterController extends Controller
{
    /**
     * Subscribe an email address to the AUREN newsletter.
     */
    public function __invoke(NewsletterSubscriptionRequest $request): RedirectResponse
    {
        NewsletterSubscriber::updateOrCreate(
            ['email' => $request->validated('email')],
            [
                'name' => $request->validated('name'),
                'is_subscribed' => true,
                'token' => Str::random(32),
                'subscribed_at' => now(),
            ],
        );

        return back()->with('success', 'You are subscribed. Welcome to AUREN.');
    }
}
