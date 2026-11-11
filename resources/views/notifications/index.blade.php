<x-layouts.app title="Notifikasi">
    <div class="card divide-y divide-slate-100">
        @forelse ($notifications as $notification)
            <a href="{{ route('notifications.open', $notification->id) }}" class="flex gap-4 px-5 py-4 hover:bg-slate-50 {{ $notification->read_at ? '' : 'bg-brand-50/40' }}">
                <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full {{ $notification->read_at ? 'bg-slate-200' : 'bg-brand-500' }}"></span>
                <span class="flex-1">
                    <span class="block text-sm font-semibold">{{ $notification->data['title'] ?? 'Notifikasi' }}</span>
                    <span class="block text-sm text-slate-600">{{ $notification->data['message'] ?? '' }}</span>
                    <span class="mt-1 block text-xs text-slate-400">{{ $notification->created_at->translatedFormat('d M Y H:i') }}</span>
                </span>
            </a>
        @empty
            <p class="px-5 py-14 text-center text-sm text-slate-500">Belum ada notifikasi.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $notifications->links() }}</div>
</x-layouts.app>
