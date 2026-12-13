import { Head, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import spmb from '@/routes/spmb';

export default function SpmbAdminLayout({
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
                            href={spmb.entry()}
                        >
                            ← Portal SPMB
                        </Link>
                        <div>
                            <h1 className="text-3xl font-bold">{title}</h1>
                            <p className="mt-2 text-slate-600 dark:text-slate-400">
                                {description}
                            </p>
                        </div>
                        <nav aria-label="Administrasi SPMB">
                            <Link
                                className="inline-flex rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium hover:border-blue-500 dark:border-slate-700 dark:bg-slate-900"
                                href={spmb.admin.applicants.index.url()}
                            >
                                Pendaftar SPMB
                            </Link>
                        </nav>
                    </header>
                    {children}
                </div>
            </main>
        </>
    );
}
