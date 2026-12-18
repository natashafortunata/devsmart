<?php

namespace App\Http\Middleware;

use App\Models\AppSetting;
use App\Models\User;
use App\Services\ApprovalRouter;
use App\Services\IdleSession;
use App\Services\SingleDeviceSession;
use Illuminate\Http\Request;
use Inertia\Middleware;

/**
 * Data bersama untuk semua halaman React (Inertia): pengguna, menu samping, notifikasi, pesan flash,
 * jam sistem, dan batas waktu sesi idle.
 */
class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'csrf' => fn () => csrf_token(),
            'flash' => fn () => [
                'success' => $request->session()->get('success'),
                'status' => $request->session()->get('status'),
                'deviceConflict' => $request->session()->get(SingleDeviceSession::FLASH_KEY) ? app(SingleDeviceSession::class)->message() : null,
            ],
            'clock' => fn () => [
                'now' => now()->toIso8601String(),
                'timezone' => config('app.timezone'),
                'abbreviation' => now()->format('T'),
            ],
            'auth' => fn () => $user ? [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'initials' => $user->initials(),
                    'position' => $user->positionLabel(),
                    'isAdmin' => $user->isAdmin(),
                ],
                'scope' => ($user->company?->code ?? 'Holding / Pusat').' · '.($user->branch?->name ?? $user->area?->name ?? 'Seluruh cabang'),
            ] : null,
            'nav' => fn () => $user ? $this->navigation($request, $user) : null,
            'notifications' => fn () => $user ? [
                'unreadCount' => $user->unreadNotifications()->count(),
                'items' => $user->unreadNotifications()->latest()->limit(8)->get()->map(fn ($notification) => [
                    'id' => $notification->id,
                    'title' => $notification->data['title'] ?? 'Notifikasi',
                    'message' => $notification->data['message'] ?? '',
                    'time' => $notification->created_at->diffForHumans(),
                    'url' => route('notifications.open', $notification->id),
                ])->all(),
            ] : null,
            'idle' => fn () => $user ? [
                'timeoutMinutes' => AppSetting::idleTimeoutMinutes(),
                'timeoutSeconds' => AppSetting::idleTimeoutMinutes() * 60,
                'heartbeatSeconds' => IdleSession::HEARTBEAT_SECONDS,
                'heartbeatUrl' => route('session.heartbeat'),
                'expiredUrl' => route('session.expired'),
                'deviceUrl' => route('session.device'),
                'deviceCheckSeconds' => 20,
            ] : null,
        ];
    }

    /**
     * Menu samping: menu utama, lalu kelompok Master dan Admin/Pengawasan sesuai hak akses.
     *
     * @return array{menu: array<int, array<string, mixed>>, groups: array<int, array{label: string, items: array<int, array<string, mixed>>}>}
     */
    private function navigation(Request $request, User $user): array
    {
        $menu = [
            ['label' => 'Dashboard', 'href' => route('dashboard'), 'active' => $request->routeIs('dashboard'), 'icon' => 'M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10', 'show' => true],
            ['label' => 'Pengajuan', 'href' => route('submissions.index'), 'active' => $request->routeIs('submissions.*'), 'icon' => 'M9 12h6m-6 4h6M7 4h7l5 5v11a1 1 0 01-1 1H7a1 1 0 01-1-1V5a1 1 0 011-1z', 'show' => $user->can('menu', 'pengajuan')],
            ['label' => 'Persetujuan', 'href' => route('approvals.index'), 'active' => $request->routeIs('approvals.*'), 'icon' => 'M9 12l2 2 4-4M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7l8-4z', 'badge' => app(ApprovalRouter::class)->pendingFor($user)->count(), 'show' => $user->can('menu', 'persetujuan')],
            ['label' => 'Arsip', 'href' => route('archive.index'), 'active' => $request->routeIs('archive.*'), 'icon' => 'M4 7h16M5 7l1 12h12l1-12M9 11h6', 'show' => $user->can('menu', 'arsip')],
        ];

        // Kelompok Master: data acuan. Kelompok Admin: pengelolaan pengguna, akses, pengawasan, dan pengaturan.
        $groups = [
            'Master' => [
                ['Perusahaan', route('master.companies.index'), $request->routeIs('master.companies.*'), $user->can('menu', 'perusahaan')],
                ['Area', route('master.areas.index'), $request->routeIs('master.areas.*'), $user->can('menu', 'area')],
                ['Cabang', route('master.branches.index'), $request->routeIs('master.branches.*'), $user->can('menu', 'cabang')],
                ['Produk Gadai', route('master.products.index'), $request->routeIs('master.products.*'), $user->can('menu', 'produk')],
                ['Kategori Jaminan', route('master.categories.index'), $request->routeIs('master.categories.*'), $user->can('menu', 'kategori_jaminan')],
                ['Pinjaman', route('master.deviation.index', ['type' => 'pinjaman']), $request->is('master/deviasi/pinjaman*'), $user->can('menu', 'pinjaman')],
                ['Sewa', route('master.deviation.index', ['type' => 'sewa']), $request->is('master/deviasi/sewa*'), $user->can('menu', 'sewa')],
                ['LTV', route('master.deviation.index', ['type' => 'ltv']), $request->is('master/deviasi/ltv*'), $user->can('menu', 'ltv')],
                ['Biaya Admin', route('master.admin-fees.index'), $request->routeIs('master.admin-fees.*'), $user->can('menu', 'biaya_admin')],
                ['STLE', route('master.stle.index'), $request->routeIs('master.stle.*'), $user->can('menu', 'stle')],
                ['HPS', route('master.hps.index'), $request->routeIs('master.hps.*'), $user->can('menu', 'hps')],
            ],
            ($user->isAdmin() ? 'Admin' : 'Pengawasan') => [
                ['Pengguna', route('master.users.index'), $request->routeIs('master.users.*'), $user->can('menu', 'pengguna')],
                ['Peranan', route('master.roles.index'), $request->routeIs('master.roles.*'), $user->isAdmin()],
                ['Delegasi', route('master.delegations.index'), $request->routeIs('master.delegations.*'), $user->can('menu', 'delegasi')],
                ['Log Audit', route('master.audit.index'), $request->routeIs('master.audit.*'), $user->can('menu', 'log_audit')],
                ['Pengaturan Sistem', route('master.settings.index'), $request->routeIs('master.settings.*'), $user->isAdmin()],
            ],
        ];

        return [
            'menu' => array_values(array_filter($menu, fn (array $item) => $item['show'])),
            'groups' => collect($groups)
                ->map(fn (array $items, string $label) => [
                    'label' => $label,
                    'items' => collect($items)->filter(fn (array $item) => $item[3])
                        ->map(fn (array $item) => ['label' => $item[0], 'href' => $item[1], 'active' => $item[2]])->values()->all(),
                ])
                ->filter(fn (array $group) => $group['items'] !== [])
                ->values()
                ->all(),
        ];
    }
}
