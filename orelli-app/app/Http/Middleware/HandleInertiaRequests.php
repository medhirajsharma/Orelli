<?php

namespace App\Http\Middleware;

use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Inertia\Middleware;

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
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'brandLogo' => fn (): ?string => SiteSetting::query()
                ->whereIn('key', ['site_logo_light_url', 'site_logo_dark_url'])
                ->pluck('value', 'key')
                ->pipe(fn ($m) => ($m->get('site_logo_light_url') ?: $m->get('site_logo_dark_url')) ?: null),
            'auth' => [
                'user' => $request->user(),
            ],
            'flash' => [
                'success' => fn (): mixed => $request->session()->get('success'),
                'error' => fn (): mixed => $request->session()->get('error'),
                'toast' => function () use ($request): ?array {
                    if ($request->session()->has('success')) {
                        return [
                            'type' => 'success',
                            'message' => (string) $request->session()->get('success'),
                        ];
                    }
                    if ($request->session()->has('error')) {
                        return [
                            'type' => 'error',
                            'message' => (string) $request->session()->get('error'),
                        ];
                    }

                    return null;
                },
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
