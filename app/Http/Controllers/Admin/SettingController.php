<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    /**
     * The editable store settings, grouped for the settings screen.
     *
     * @var array<int, array{key: string, title: string, description: string, fields: array<int, array{key: string, label: string, type: string, default: string}>}>
     */
    private const GROUPS = [
        [
            'key' => 'general',
            'title' => 'Store details',
            'description' => 'Core information displayed across the storefront.',
            'fields' => [
                ['key' => 'store_name', 'label' => 'Store name', 'type' => 'text', 'default' => 'AUREN'],
                ['key' => 'store_tagline', 'label' => 'Tagline', 'type' => 'text', 'default' => 'Considered essentials for modern living'],
                ['key' => 'support_email', 'label' => 'Support email', 'type' => 'email', 'default' => 'hello@auren.test'],
                ['key' => 'support_phone', 'label' => 'Support phone', 'type' => 'text', 'default' => '+1 (555) 000-0142'],
                ['key' => 'store_address', 'label' => 'Business address', 'type' => 'textarea', 'default' => ''],
            ],
        ],
        [
            'key' => 'commerce',
            'title' => 'Commerce',
            'description' => 'Currency, shipping and tax defaults used at checkout.',
            'fields' => [
                ['key' => 'currency', 'label' => 'Store currency', 'type' => 'text', 'default' => 'USD'],
                ['key' => 'free_shipping_threshold', 'label' => 'Free shipping threshold', 'type' => 'number', 'default' => '150'],
                ['key' => 'tax_rate', 'label' => 'Tax rate (%)', 'type' => 'number', 'default' => '8'],
                ['key' => 'low_stock_threshold', 'label' => 'Low stock threshold', 'type' => 'number', 'default' => '5'],
            ],
        ],
        [
            'key' => 'social',
            'title' => 'Social profiles',
            'description' => 'Links shown in the storefront footer.',
            'fields' => [
                ['key' => 'instagram_url', 'label' => 'Instagram', 'type' => 'url', 'default' => ''],
                ['key' => 'facebook_url', 'label' => 'Facebook', 'type' => 'url', 'default' => ''],
                ['key' => 'twitter_url', 'label' => 'X / Twitter', 'type' => 'url', 'default' => ''],
                ['key' => 'youtube_url', 'label' => 'YouTube', 'type' => 'url', 'default' => ''],
            ],
        ],
        [
            'key' => 'seo',
            'title' => 'SEO',
            'description' => 'Default metadata used when a page does not define its own.',
            'fields' => [
                ['key' => 'meta_title', 'label' => 'Meta title', 'type' => 'text', 'default' => 'AUREN — Considered essentials'],
                ['key' => 'meta_description', 'label' => 'Meta description', 'type' => 'textarea', 'default' => 'Premium technology and lifestyle essentials, thoughtfully designed.'],
            ],
        ],
    ];

    public function edit(): Response
    {
        $stored = Setting::allKeyed();

        return Inertia::render('Admin/Settings/Edit', [
            'groups' => collect(self::GROUPS)
                ->map(fn (array $group): array => [
                    'key' => $group['key'],
                    'title' => $group['title'],
                    'description' => $group['description'],
                    'fields' => collect($group['fields'])
                        ->map(fn (array $field): array => [
                            ...$field,
                            'value' => $stored[$field['key']] ?? $field['default'],
                        ])
                        ->all(),
                ])
                ->all(),
        ]);
    }

    public function update(UpdateSettingRequest $request): RedirectResponse
    {
        foreach ($request->validated('settings') as $key => $value) {
            Setting::put($key, $value, $this->groupFor($key));
        }

        return back()->with('success', 'Store settings saved.');
    }

    /**
     * Resolve which documented group owns the given setting key.
     */
    private function groupFor(string $settingKey): string
    {
        foreach (self::GROUPS as $group) {
            foreach ($group['fields'] as $field) {
                if ($field['key'] === $settingKey) {
                    return $group['key'];
                }
            }
        }

        return 'general';
    }
}
