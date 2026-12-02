<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user()?->loadMissing('division:id,name,slug');

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'nim' => $user->nim,
                    'name' => $user->name,
                    'role' => $user->role,
                    'jabatan_detail' => $user->jabatan_detail,
                    'avatar' => $user->avatar,
                    'division' => $user->division ? [
                        'id' => $user->division->id,
                        'name' => $user->division->name,
                        'slug' => $user->division->slug,
                    ] : null,
                    'is_kominfo' => $user->isKominfo(),
                    'must_change_pass' => $user->must_change_pass,
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}