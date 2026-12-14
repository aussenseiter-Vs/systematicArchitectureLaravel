import { Head, Link } from '@inertiajs/react';
import pkl from '@/routes/pkl';

export default function PklPortal({
    statistics,
}: {
    statistics: { partners: number; agreements: number; publicFiles: number };
}) {
    return (
        <>
            <Head title="Portal Praktik Kerja Lapangan" />
            <main className="min-h-screen bg-slate-100 text-slate-950 dark:bg-slate-950 dark:text-slate-100">
                <header className="bg-gradient-to-br from-slate-950 via-blue-950 to-sky-900 px-5 py-16 text-white sm:px-8 sm:py-24">
                    <div className="mx-auto max-w-6xl">
                        <p className="text-sm font-bold tracking-[0.2em] text-sky-200 uppercase">
                            SMK Yadika Soreang
                        </p>
                        <h1 className="mt-4 max-w-3xl text-4xl font-bold tracking-tight sm:text-5xl">
                            Praktik Kerja Lapangan
                        </h1>
                        <p className="mt-5 max-w-2xl text-lg leading-8 text-sky-100">
                            Informasi mitra industri dan layanan pengajuan
                            tempat praktik kerja lapangan.
                        </p>
                        <div className="mt-8 flex flex-wrap gap-3">
                            <Link
                                className="rounded-lg bg-white px-5 py-3 text-sm font-bold text-blue-950 hover:bg-sky-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                                href={pkl.applications.create.url()}
                            >
                                Ajukan tempat PKL
                            </Link>
                            <Link
                                className="rounded-lg border border-white/30 bg-white/10 px-5 py-3 text-sm font-semibold text-white hover:bg-white/20 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                                href={pkl.partners.index.url()}
                            >
                                Lihat mitra dan MOU
                            </Link>
                        </div>
                    </div>
                </header>

                <div className="mx-auto max-w-6xl space-y-8 px-5 py-10 sm:px-8">
                    <section
                        aria-label="Ringkasan mitra"
                        className="grid gap-4 sm:grid-cols-3"
                    >
                        {[
                            ['Mitra terdaftar', statistics.partners],
                            ['Dokumen kerja sama', statistics.agreements],
                            [
                                'Berkas yang dibuka untuk publik',
                                statistics.publicFiles,
                            ],
                        ].map(([label, value]) => (
                            <article
                                className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900"
                                key={label}
                            >
                                <p className="text-sm text-slate-600 dark:text-slate-400">
                                    {label}
                                </p>
                                <p className="mt-2 text-3xl font-bold text-blue-800 dark:text-blue-300">
                                    {value}
                                </p>
                            </article>
                        ))}
                    </section>

                    <section className="grid gap-6 rounded-2xl border border-slate-200 bg-white p-6 sm:grid-cols-2 sm:p-8 dark:border-slate-800 dark:bg-slate-900">
                        <div>
                            <h2 className="text-xl font-bold">
                                Mengajukan tempat PKL
                            </h2>
                            <p className="mt-2 leading-7 text-slate-600 dark:text-slate-400">
                                Kirim informasi diri dan pilihan mitra. Jika
                                tempat yang dituju belum tersedia, ajukan
                                sebagai usulan baru untuk ditinjau tim PKL.
                            </p>
                            <Link
                                className="mt-5 inline-flex rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800"
                                href={pkl.applications.create.url()}
                            >
                                Isi formulir pengajuan
                            </Link>
                        </div>
                        <div>
                            <h2 className="text-xl font-bold">
                                Mitra industri dan MOU
                            </h2>
                            <p className="mt-2 leading-7 text-slate-600 dark:text-slate-400">
                                Telusuri perusahaan mitra, masa berlaku
                                perjanjian, dan dokumen yang memang telah
                                ditandai untuk dipublikasikan.
                            </p>
                            <Link
                                className="mt-5 inline-flex rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"
                                href={pkl.partners.index.url()}
                            >
                                Jelajahi daftar mitra
                            </Link>
                        </div>
                    </section>
                </div>
            </main>
        </>
    );
}
