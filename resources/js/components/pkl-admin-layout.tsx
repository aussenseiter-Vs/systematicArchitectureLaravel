import { Head, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import pkl from '@/routes/pkl';

export default function PklAdminLayout({
    title,
    description,
    children,
}: {
    title: string;
    description: string;
    children: ReactNode;
}) {
    return (
        <>
            <Head title={title} />
            <main className="min-h-screen bg-slate-100 px-4 py-8 text-slate-950 sm:px-8 dark:bg-slate-950 dark:text-slate-100">
                <div className="mx-auto max-w-7xl space-y-6">
                    <header className="space-y-4">
                        <Link
                            className="text-sm text-blue-700 dark:text-blue-300"
                            href={pkl.entry()}
                        >
                            ← Portal PKL
                        </Link>
                        <div>
                            <h1 className="text-3xl font-bold">{title}</h1>
                            <p className="mt-2 text-slate-600 dark:text-slate-400">
                                {description}
                            </p>
                        </div>
                        <nav
                            aria-label="Administrasi PKL"
                            className="flex flex-wrap gap-2"
                        >
                            <Link
                                className="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium hover:border-blue-500 dark:border-slate-700 dark:bg-slate-900"
                                href={pkl.admin.students.index.url()}
                            >
                                Siswa
                            </Link>
                            <Link
                                className="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium hover:border-blue-500 dark:border-slate-700 dark:bg-slate-900"
                                href={pkl.admin.supervisors.index.url()}
                            >
                                Pembimbing
                            </Link>
                            <Link
                                className="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium hover:border-blue-500 dark:border-slate-700 dark:bg-slate-900"
                                href={pkl.admin.workplaces.index.url()}
                            >
                                Tempat PKL &amp; MoU
                            </Link>
                            <Link
                                className="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium hover:border-blue-500 dark:border-slate-700 dark:bg-slate-900"
                                href={pkl.admin.placements.index.url()}
                            >
                                Penempatan
                            </Link>
                            <Link
                                className="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium hover:border-blue-500 dark:border-slate-700 dark:bg-slate-900"
                                href={pkl.approval.index.url()}
                            >
                                Persetujuan
                            </Link>
                        </nav>
                    </header>
                    {children}
                </div>
            </main>
        </>
    );
}
