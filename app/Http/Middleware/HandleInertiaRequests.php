<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use App\Models\Setting;
use App\Models\Lead;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $settings = null;
        $activeAIAgent = null;
        $unreadMessagesCount = 0;
        $hotLeadsCount = 0;

        try {
            $settings = Setting::first();
            if ($settings) {
                $activeAIAgent = [
                    'name' => $settings->ai_persona_name ?? 'Sophia (AI Sales Agent)',
                    'model' => $settings->ai_model ?? 'GPT-4o Mini',
                    'status' => 'online',
                    'enabled' => (bool)($settings->ai_auto_pilot ?? true),
                ];
            }
            $hotLeadsCount = Lead::where('temperature', 'HOT')->count();
        } catch (\Throwable $e) {
            // In case DB tables are still migrating
        }

        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $request->user() ? [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                    'role' => $request->user()->role ?? 'admin',
                    'avatar' => $request->user()->avatar,
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'info' => fn () => $request->session()->get('info'),
            ],
            'settings' => $settings,
            'activeAIAgent' => $activeAIAgent ?? [
                'name' => 'Sophia AI',
                'model' => 'GPT-4o Mini',
                'status' => 'online',
                'enabled' => true,
            ],
            'stats_badge' => [
                'hot_leads' => $hotLeadsCount,
                'unread' => $unreadMessagesCount,
            ],
        ]);
    }
}
