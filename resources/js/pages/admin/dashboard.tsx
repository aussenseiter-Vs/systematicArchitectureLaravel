import { Head, Link } from '@inertiajs/react';
import admin from '@/routes/admin';
import { home } from '@/routes';

type DashboardProps = {
    statistics: {
        totalUsers: number;
        activeUsers: number;
        modules: number;
    };
};

const navigation = [
    { label: 'Dashboard', href: admin.dashboard.url(), current: true },
    {
        label: 'Kenaikan kelas',
        href: admin.gradePromotions.index.url(),
        current: false,
    },
    { label: 'Jadwal', href: admin.schedules.index.url(), current: false },
    {
        label: 'Arsip modul ajar',
        href: admin.teachingModules.index.url(),
        current: false,
    },
    { label: 'Pengguna', href: '#pengguna', current: false },
    { label: 'Modul', href: '#modul', current: false },
];

export default function Dashboard({ statistics }: DashboardProps) {
    return (
        <>
            <Head title="Dashboard Super Admin" />
            <div className="min-h-screen bg-slate-100 text-slate-950 dark:bg-slate-950 dark:text-slate-100">
                <div className="flex min-h-screen flex-col lg:flex-row">
                    <aside className="border-b border-slate-200 bg-white px-5 py-6 lg:w-72 lg:border-r lg:border-b-0 dark:border-slate-800 dark:bg-slate-900">
                        <div className="flex items-center gap-3">
                            <span
                                aria-hidden="true"
                                className="flex size-11 items-center justify-center rounded-xl bg-blue-700 text-xl font-bold text-white"
                            >
                                Y
                            </span>
                            <div>
                                <p className="font-bold">Portal Yadika</p>
                                <p className="text-sm text-slate-500 dark:text-slate-400">
                                    Super Admin
                                </p>
                            </div>
                        </div>
                        <nav
                            aria-label="Navigasi admin"
                            className="mt-8 grid gap-2"
                        >
                            {navigation.map((item) =>
                                item.current ? (
                                    <span
                                        aria-current="page"
                                        className="rounded-lg bg-blue-50 px-4 py-3 text-sm font-semibold text-blue-800 dark:bg-blue-950/50 dark:text-blue-200"
                                        key={item.label}
                                    >
                                        {item.label}
                                    </span>
                                ) : (
                                    <a
                                        className="rounded-lg px-4 py-3 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-950 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white"
                                        href={item.href}
                                        key={item.label}
                                    >
                                        {item.label}
                                    </a>
                                ),
                            )}
                        </nav>
                    </aside>

                    <main className="flex-1">
                        <header className="border-b border-slate-200 bg-white px-5 py-6 sm:px-8 dark:border-slate-800 dark:bg-slate-900">
                            <div className="mx-auto flex max-w-7xl items-center justify-between gap-4">
                                <div>
                                    <p className="text-sm font-medium text-blue-700 dark:text-blue-300">
                                        Ringkasan sistem
                                    </p>
                                    <h1 className="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">
                                        Dashboard Super Admin
                                    </h1>
                                </div>
                                <Link
                                    className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                                    href={home()}
                                >
                                    Portal utama
                                </Link>
                            </div>
                        </header>

                        <div className="mx-auto max-w-7xl space-y-8 px-5 py-8 sm:px-8">
                            <section aria-labelledby="statistics-heading">
                                <h2 id="statistics-heading" className="sr-only">
                                    Statistik sistem
                                </h2>
                                <div className="grid gap-4 sm:grid-cols-3">
                                    {[
                                        [
                                            'Total pengguna',
                                            statistics.totalUsers,
                                            '',
                                        ],
                                        [
                                            'Pengguna aktif',
                                            statistics.activeUsers,
                                            'text-emerald-700 dark:text-emerald-300',
                                        ],
                                        [
                                            'Modul tersedia',
                                            statistics.modules,
                                            'text-violet-700 dark:text-violet-300',
                                        ],
                                    ].map(([label, value, tone]) => (
                                        <article
                                            className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900"
                                            key={label}
                                        >
                                            <p className="text-sm text-slate-500 dark:text-slate-400">
                                                {label}
                                            </p>
                                            <p
                                                className={`mt-3 text-3xl font-bold ${tone}`}
                                            >
                                                {value}
                                            </p>
                                        </article>
                                    ))}
                                </div>
                            </section>

                            <section
                                className="rounded-2xl border border-dashed border-slate-300 bg-white p-6 dark:border-slate-700 dark:bg-slate-900"
                                aria-labelledby="empty-state-heading"
                            >
                                <h2
                                    id="empty-state-heading"
                                    className="text-lg font-bold"
                                >
                                    Kelola portal dari satu tempat
                                </h2>
                                <p className="mt-2 max-w-2xl leading-7 text-slate-600 dark:text-slate-400">
                                    Pilih menu di samping untuk mengelola
                                    pengguna, hak akses, dan konfigurasi modul.
                                    Fitur pengelolaan detail akan tersedia pada
                                    tiket modul berikutnya.
                                </p>
                            </section>
                        </div>
                    </main>
                </div>
            </div>
        </>
    );
}
