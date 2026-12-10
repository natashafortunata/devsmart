import { Link } from '@inertiajs/react';
import { Pagination } from '../../Components/ui';
import AppLayout from '../../Layouts/AppLayout';
import { cx } from '../../lib/format';

export default function NotificationsIndex({ notifications }) {
    return (
        <AppLayout title="Notifikasi">
            <div className="card divide-y divide-slate-100">
                {notifications.data.length === 0 && <p className="px-5 py-14 text-center text-sm text-slate-500">Belum ada notifikasi.</p>}
                {notifications.data.map((notification) => (
                    <Link key={notification.id} href={notification.href} className={cx('flex gap-4 px-5 py-4 hover:bg-slate-50', !notification.read && 'bg-brand-50/40')}>
                        <span className={cx('mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full', notification.read ? 'bg-slate-200' : 'bg-brand-500')} />
                        <span className="flex-1">
                            <span className="block text-sm font-semibold">{notification.title}</span>
                            <span className="block text-sm text-slate-600">{notification.message}</span>
                            <span className="mt-1 block text-xs text-slate-400">{notification.time}</span>
                        </span>
                    </Link>
                ))}
            </div>
            <div className="card mt-4 overflow-hidden empty:hidden">
                <Pagination paginator={notifications} />
            </div>
        </AppLayout>
    );
}
