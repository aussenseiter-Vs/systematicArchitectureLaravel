import { Head, Link } from '@inertiajs/react';
import { type PropsWithChildren } from 'react';
import { home } from '@/routes';
import admin from '@/routes/admin';

type AdminLayoutProps = PropsWithChildren<{
    title: string;
}>;

export default function AdminLayout({ children, title }: AdminLayoutProps) {
    return (
        <>
            <Head title={`${title} · Super Admin`} />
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
                            <Link
                                className="rounded-lg px-4 py-3 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-950 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white"
                                href={admin.dashboard()}
                            >
                                Dashboard
                            </Link>
                            <Link
                                aria-current={
                                    title === 'Kelola Pengguna'
                                        ? 'page'
                                        : undefined
                                }
                                className={`rounded-lg px-4 py-3 text-sm font-medium ${
                                    title === 'Kelola Pengguna'
                                        ? 'bg-blue-50 font-semibold text-blue-800 dark:bg-blue-950/50 dark:text-blue-200'
                                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-950 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white'
                                }`}
                                href={admin.users.index()}
                            >
                                Kelola Pengguna
                            </Link>
                            <Link
                                aria-current={
                                    title === 'Jadwal Pelajaran'
                                        ? 'page'
                                        : undefined
                                }
                                className={`rounded-lg px-4 py-3 text-sm font-medium ${
                                    title === 'Jadwal Pelajaran'
                                        ? 'bg-blue-50 font-semibold text-blue-800 dark:bg-blue-950/50 dark:text-blue-200'
                                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-950 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white'
                                }`}
                                href={admin.schedules.index()}
                            >
                                Jadwal
                            </Link>
                            <Link
                                className="rounded-lg px-4 py-3 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                                href={admin.jurusans.index()}
                            >
                                Jurusan
                            </Link>
                            <Link
                                className="rounded-lg px-4 py-3 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                                href={admin.kelas.index()}
                            >
                                Kelas
                            </Link>
                            <Link
                                className="rounded-lg px-4 py-3 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                                href={admin.mataPelajaran.index()}
                            >
                                Mata pelajaran
                            </Link>
                        </nav>
                    </aside>

                    <main className="min-w-0 flex-1">
                        <header className="border-b border-slate-200 bg-white px-5 py-6 sm:px-8 dark:border-slate-800 dark:bg-slate-900">
                            <div className="mx-auto flex max-w-7xl items-center justify-between gap-4">
                                <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
                                    {title}
                                </h1>
                                <Link
                                    className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                                    href={home()}
                                >
                                    Portal utama
                                </Link>
                            </div>
                        </header>
                        <div className="mx-auto max-w-7xl px-5 py-8 sm:px-8">
                            {children}
                        </div>
                    </main>
                </div>
            </div>
        </>
    );
}
