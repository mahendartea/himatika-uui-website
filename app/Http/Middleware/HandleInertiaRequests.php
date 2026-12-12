<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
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

        if ($user) {
            $this->encryptHistory = true;
        }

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
                    'photo_url' => $user->photo_url,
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
                'generated_credential' => fn () => $request->session()->get('generated_credential'),
            ],
            'meta' => $this->meta($request),
        ];
    }

    /**
     * Meta SEO default. Halaman boleh menimpanya lewat prop "meta".
     */
    private function meta(Request $request): array
    {
        $route = $request->route()?->getName() ?? '';

        $private = $request->routeIs('login', 'password.force.*')
            || Str::startsWith($route, [
                'superadmin.',
                'kahim.',
                'wakahim.',
                'sekben.',
                'kadiv.',
                'anggota.',
            ]);

        return [
            'title' => config('app.name', 'HIMATIKA UUI'),
            'description' => 'Portal resmi HIMATIKA UUI — Himpunan Mahasiswa Informatika, Universitas Ubudiyah Indonesia. Berita, agenda, struktur kepengurusan, galeri kegiatan, dan kanal aspirasi mahasiswa.',
            'image' => asset('images/og-default.jpg'),
            'type' => 'website',
            'url' => url()->current(),
            'noindex' => $private,
        ];
    }
}