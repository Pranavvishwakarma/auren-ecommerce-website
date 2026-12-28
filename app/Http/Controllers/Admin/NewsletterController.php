<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\AdminNewsletterResource;
use App\Models\NewsletterSubscriber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NewsletterController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();

        $subscribers = NewsletterSubscriber::query()
            ->when($request->string('search')->toString(), fn (Builder $query, string $search): Builder => $query->where('email', 'like', "%{$search}%"))
            ->when($status === 'subscribed', fn (Builder $query): Builder => $query->where('is_subscribed', true))
            ->when($status === 'unsubscribed', fn (Builder $query): Builder => $query->where('is_subscribed', false))
            ->latest('subscribed_at')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Newsletter/Index', [
            'subscribers' => AdminNewsletterResource::collection($subscribers),
            'stats' => [
                'total' => NewsletterSubscriber::query()->count(),
                'subscribed' => NewsletterSubscriber::query()->where('is_subscribed', true)->count(),
                'unsubscribed' => NewsletterSubscriber::query()->where('is_subscribed', false)->count(),
            ],
            'filters' => [
                'search' => $request->string('search')->toString(),
                'status' => $status,
            ],
        ]);
    }

    public function destroy(NewsletterSubscriber $subscriber): RedirectResponse
    {
        $subscriber->delete();

        return back()->with('success', 'Subscriber removed.');
    }
}
