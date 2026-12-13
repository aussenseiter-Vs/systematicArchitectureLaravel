import { Head, Link } from '@inertiajs/react';
import { home } from '@/routes';
import lms from '@/routes/lms';

type ModuleEntryProps = {
    module: {
        code: 'pkl' | 'spmb' | 'lms';
        name: string;
        description: string;
    };
};

export default function ModuleEntry({ module }: ModuleEntryProps) {
    return (
        <>
            <Head title={module.name} />
            <main className="flex min-h-screen items-center justify-center bg-slate-50 px-5 py-12 text-slate-950 dark:bg-slate-950 dark:text-slate-100">
                <section className="w-full max-w-xl rounded-3xl border border-slate-200 bg-white p-8 text-center shadow-sm sm:p-12 dark:border-slate-800 dark:bg-slate-900">
                    <span
                        aria-hidden="true"
                        className="mx-auto flex size-16 items-center justify-center rounded-2xl bg-blue-100 text-3xl dark:bg-blue-950"
                    >
                        {module.code === 'pkl'
                            ? '🏭'
                            : module.code === 'spmb'
                              ? '🎓'
                              : '💻'}
                    </span>
                    <p className="mt-6 text-sm font-bold tracking-widest text-blue-700 uppercase dark:text-blue-300">
                        Portal SMK Yadika Soreang
                    </p>
                    <h1 className="mt-3 text-3xl font-bold">{module.name}</h1>
                    <p className="mt-4 leading-7 text-slate-600 dark:text-slate-400">
                        {module.description}
                    </p>
                    {module.code === 'lms' ? (
                        <p className="mt-6 rounded-xl bg-slate-100 px-4 py-3 text-sm text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            Masuk untuk membuka dashboard pembelajaran sesuai
                            peran Anda.
                        </p>
                    ) : (
                        <p className="mt-6 rounded-xl bg-slate-100 px-4 py-3 text-sm text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            Layanan modul ini sedang dalam proses migrasi dan
                            belum tersedia.
                        </p>
                    )}
                    {module.code === 'lms' && (
                        <Link
                            className="mt-6 inline-flex rounded-lg bg-blue-700 px-5 py-3 font-semibold text-white transition hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700"
                            href={lms.login.url()}
                        >
                            Masuk ke LMS
                        </Link>
                    )}
                    <Link
                        className="mt-8 inline-flex rounded-lg bg-blue-700 px-5 py-3 font-semibold text-white transition hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700"
                        href={home()}
                    >
                        Kembali ke beranda
                    </Link>
                </section>
            </main>
        </>
    );
}
