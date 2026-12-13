import { Head, Link } from '@inertiajs/react';
import lms from '@/routes/lms';
import pkl from '@/routes/pkl';
import spmb from '@/routes/spmb';

const modules = [
    {
        name: 'PKL & Magang Industri',
        description:
            'Akses informasi praktik kerja lapangan dan layanan pendampingan industri.',
        icon: '🏭',
        href: pkl.entry(),
        tone: 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200',
    },
    {
        name: 'SPMB',
        description:
            'Temukan informasi penerimaan murid baru dan langkah pendaftaran.',
        icon: '🎓',
        href: spmb.entry(),
        tone: 'border-blue-200 bg-blue-50 text-blue-800 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-200',
    },
    {
        name: 'LMS EduCore',
        description: 'Buka portal pembelajaran untuk kegiatan guru dan siswa.',
        icon: '💻',
        href: lms.entry(),
        tone: 'border-violet-200 bg-violet-50 text-violet-800 dark:border-violet-900 dark:bg-violet-950/40 dark:text-violet-200',
    },
];

export default function Welcome() {
    return (
        <>
            <Head title="Portal SMK Yadika Soreang" />
            <div className="min-h-screen bg-slate-50 text-slate-950 dark:bg-slate-950 dark:text-slate-100">
                <header className="border-b border-slate-200 bg-white/90 dark:border-slate-800 dark:bg-slate-950/90">
                    <div className="mx-auto flex max-w-7xl items-center justify-between gap-6 px-5 py-4 sm:px-8">
                        <a
                            className="flex items-center gap-3 rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-blue-600"
                            href="#home"
                        >
                            <span
                                aria-hidden="true"
                                className="flex size-11 items-center justify-center rounded-xl bg-blue-700 text-xl text-white"
                            >
                                Y
                            </span>
                            <span>
                                <span className="block font-bold">
                                    Portal SMK Yadika Soreang
                                </span>
                                <span className="block text-sm text-slate-600 dark:text-slate-400">
                                    Sekolah Berkarakter &amp; Berprestasi
                                </span>
                            </span>
                        </a>
                        <nav
                            aria-label="Navigasi utama"
                            className="hidden items-center gap-6 text-sm font-medium text-slate-700 md:flex dark:text-slate-300"
                        >
                            <a className="hover:text-blue-700" href="#layanan">
                                Layanan
                            </a>
                            <a className="hover:text-blue-700" href="#tentang">
                                Tentang sekolah
                            </a>
                        </nav>
                        <Link
                            className="rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700"
                            href={spmb.entry()}
                        >
                            Info SPMB
                        </Link>
                    </div>
                </header>

                <main id="home">
                    <section className="relative isolate overflow-hidden bg-slate-900 text-white">
                        <div
                            aria-hidden="true"
                            className="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top_right,_var(--tw-gradient-stops))] from-blue-700/60 via-slate-900 to-slate-950"
                        />
                        <div className="mx-auto grid max-w-7xl gap-12 px-5 py-20 sm:px-8 sm:py-28 lg:grid-cols-[1.1fr_0.9fr] lg:items-center">
                            <div>
                                <p className="mb-5 inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-4 py-2 text-sm font-medium text-blue-100">
                                    <span
                                        aria-hidden="true"
                                        className="size-2 rounded-full bg-emerald-400"
                                    />
                                    Portal layanan digital sekolah
                                </p>
                                <h1 className="max-w-3xl text-4xl leading-tight font-bold tracking-tight sm:text-5xl lg:text-6xl">
                                    Selamat datang di Portal SMK Yadika Soreang
                                </h1>
                                <p className="mt-6 max-w-2xl text-lg leading-8 text-slate-300">
                                    Satu tempat untuk menemukan layanan praktik
                                    kerja lapangan, penerimaan murid baru, dan
                                    pembelajaran digital.
                                </p>
                                <a
                                    className="mt-8 inline-flex items-center gap-2 rounded-lg bg-amber-400 px-5 py-3 font-semibold text-slate-950 transition hover:bg-amber-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-300"
                                    href="#layanan"
                                >
                                    Jelajahi layanan
                                    <span aria-hidden="true">↓</span>
                                </a>
                            </div>

                            <div className="rounded-3xl border border-white/15 bg-white/10 p-6 shadow-2xl backdrop-blur sm:p-8">
                                <p className="text-sm font-semibold tracking-wide text-blue-200 uppercase">
                                    Akses layanan
                                </p>
                                <h2 className="mt-2 text-2xl font-bold">
                                    Pilih portal yang Anda butuhkan
                                </h2>
                                <ul className="mt-6 grid gap-3">
                                    {modules.map((module) => (
                                        <li key={module.name}>
                                            <Link
                                                className="group flex items-center gap-4 rounded-2xl border border-white/10 bg-slate-950/30 p-4 transition hover:border-white/30 hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                                                href={module.href}
                                            >
                                                <span
                                                    aria-hidden="true"
                                                    className="flex size-12 shrink-0 items-center justify-center rounded-xl bg-white/10 text-2xl"
                                                >
                                                    {module.icon}
                                                </span>
                                                <span className="min-w-0 flex-1">
                                                    <span className="block font-semibold">
                                                        {module.name}
                                                    </span>
                                                    <span className="mt-1 block text-sm text-slate-300">
                                                        Buka portal
                                                    </span>
                                                </span>
                                                <span
                                                    aria-hidden="true"
                                                    className="text-xl text-slate-300 transition group-hover:translate-x-1"
                                                >
                                                    →
                                                </span>
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        </div>
                    </section>

                    <section
                        className="mx-auto max-w-7xl px-5 py-20 sm:px-8 sm:py-24"
                        id="layanan"
                    >
                        <div className="mx-auto max-w-3xl text-center">
                            <p className="text-sm font-bold tracking-widest text-blue-700 uppercase dark:text-blue-300">
                                Layanan digital terpadu
                            </p>
                            <h2 className="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">
                                Pilih layanan untuk melanjutkan
                            </h2>
                            <p className="mt-4 text-lg leading-8 text-slate-600 dark:text-slate-400">
                                Setiap portal memiliki pintu masuk tersendiri.
                                Pilih sesuai kebutuhan Anda.
                            </p>
                        </div>
                        <div className="mt-12 grid gap-6 md:grid-cols-3">
                            {modules.map((module) => (
                                <article
                                    className="flex h-full flex-col rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-lg dark:border-slate-800 dark:bg-slate-900"
                                    key={module.name}
                                >
                                    <span
                                        aria-hidden="true"
                                        className={`flex size-14 items-center justify-center rounded-2xl border text-2xl ${module.tone}`}
                                    >
                                        {module.icon}
                                    </span>
                                    <h3 className="mt-5 text-xl font-bold">
                                        {module.name}
                                    </h3>
                                    <p className="mt-3 flex-1 leading-7 text-slate-600 dark:text-slate-400">
                                        {module.description}
                                    </p>
                                    <Link
                                        className="mt-6 inline-flex w-fit items-center gap-2 rounded-lg font-semibold text-blue-700 hover:text-blue-900 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-blue-700 dark:text-blue-300 dark:hover:text-blue-200"
                                        href={module.href}
                                    >
                                        Buka portal
                                        <span aria-hidden="true">→</span>
                                    </Link>
                                </article>
                            ))}
                        </div>
                    </section>

                    <section
                        className="border-y border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900"
                        id="tentang"
                    >
                        <div className="mx-auto max-w-7xl px-5 py-14 sm:px-8">
                            <h2 className="text-2xl font-bold">
                                SMK Yadika Soreang
                            </h2>
                            <p className="mt-3 max-w-3xl leading-7 text-slate-600 dark:text-slate-400">
                                Sekolah menengah kejuruan di Soreang, Kabupaten
                                Bandung, dengan layanan pendidikan dan vokasi
                                yang terus dikembangkan.
                            </p>
                        </div>
                    </section>
                </main>

                <footer className="mx-auto flex max-w-7xl flex-col gap-2 px-5 py-8 text-sm text-slate-600 sm:flex-row sm:items-center sm:justify-between sm:px-8 dark:text-slate-400">
                    <span>© {new Date().getFullYear()} SMK Yadika Soreang</span>
                    <span>Sekolah Berkarakter &amp; Berprestasi</span>
                </footer>
            </div>
        </>
    );
}
