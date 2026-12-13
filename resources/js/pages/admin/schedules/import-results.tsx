import { Head, Link } from '@inertiajs/react';
import admin from '@/routes/admin';

type Result = { imported: string[]; errors: string[] };

export default function ScheduleImportResults({ result }: { result: Result }) {
    return (
        <>
            <Head title="Hasil Impor Jadwal" />
            <main className="min-h-screen bg-slate-100 px-5 py-8 text-slate-950 sm:px-8 dark:bg-slate-950 dark:text-slate-100">
                <div className="mx-auto max-w-5xl space-y-6">
                    <header>
                        <Link
                            className="text-sm text-blue-700 dark:text-blue-300"
                            href={admin.schedules.index.url()}
                        >
                            ← Kembali ke jadwal
                        </Link>
                        <h1 className="mt-3 text-3xl font-bold">
                            Hasil impor jadwal
                        </h1>
                    </header>
                    <div className="grid gap-6 md:grid-cols-2">
                        <section className="rounded-2xl bg-white p-6 shadow-sm dark:bg-slate-900">
                            <h2 className="font-bold text-emerald-700 dark:text-emerald-300">
                                Berhasil ({result.imported.length})
                            </h2>
                            {result.imported.length > 0 ? (
                                <ul className="mt-4 grid gap-2 text-sm">
                                    {result.imported.map((entry, index) => (
                                        <li
                                            className="rounded-lg bg-emerald-50 p-3 dark:bg-emerald-950/30"
                                            key={`${entry}-${index}`}
                                        >
                                            {entry}
                                        </li>
                                    ))}
                                </ul>
                            ) : (
                                <p className="mt-4 text-sm text-slate-500">
                                    Tidak ada baris yang berhasil diimpor.
                                </p>
                            )}
                        </section>
                        <section className="rounded-2xl bg-white p-6 shadow-sm dark:bg-slate-900">
                            <h2 className="font-bold text-red-700 dark:text-red-300">
                                Baris bermasalah / bentrok (
                                {result.errors.length})
                            </h2>
                            {result.errors.length > 0 ? (
                                <ul className="mt-4 grid gap-2 text-sm">
                                    {result.errors.map((error, index) => (
                                        <li
                                            className="rounded-lg bg-red-50 p-3 dark:bg-red-950/30"
                                            key={`${error}-${index}`}
                                        >
                                            {error}
                                        </li>
                                    ))}
                                </ul>
                            ) : (
                                <p className="mt-4 text-sm text-slate-500">
                                    Tidak ada error.
                                </p>
                            )}
                        </section>
                    </div>
                    <Link
                        className="inline-flex rounded-lg bg-blue-700 px-5 py-3 font-semibold text-white"
                        href={admin.schedules.index.url()}
                    >
                        Lihat jadwal
                    </Link>
                </div>
            </main>
        </>
    );
}
