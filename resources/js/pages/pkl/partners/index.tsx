import { Form, Head, Link } from '@inertiajs/react';
import pkl from '@/routes/pkl';

type Memorandum = {
    id: number;
    title: string;
    agreement_number: string | null;
    starts_on: string | null;
    ends_on: string | null;
    is_public: boolean;
    file_url: string | null;
};

type Partner = {
    id: number;
    name: string;
    business_field: string | null;
    address: string | null;
    memoranda: Memorandum[];
};

type Page = {
    data: Partner[];
    links: { url: string | null; label: string; active: boolean }[];
};

function formatDate(date: string | null): string {
    return date
        ? new Date(`${date}T00:00:00`).toLocaleDateString('id-ID')
        : 'Tidak ditentukan';
}

export default function PublicPartners({
    partners,
    filters,
    statistics,
}: {
    partners: Page;
    filters: { q: string; status: string };
    statistics: { partners: number; agreements: number; publicFiles: number };
}) {
    const today = new Date().toISOString().slice(0, 10);

    return (
        <>
            <Head title="Mitra Industri dan MOU" />
            <main className="min-h-screen bg-slate-100 text-slate-950 dark:bg-slate-950 dark:text-slate-100">
                <header className="bg-gradient-to-br from-slate-950 via-blue-950 to-sky-900 px-5 py-10 text-white sm:px-8">
                    <div className="mx-auto max-w-6xl">
                        <Link
                            className="text-sm font-semibold text-sky-200 hover:text-white"
                            href={pkl.entry.url()}
                        >
                            ← Portal PKL
                        </Link>
                        <div className="mt-5 flex flex-wrap items-end justify-between gap-5">
                            <div>
                                <h1 className="text-3xl font-bold sm:text-4xl">
                                    Mitra industri dan MOU
                                </h1>
                                <p className="mt-3 max-w-2xl leading-7 text-sky-100">
                                    Daftar mitra praktik kerja lapangan beserta
                                    masa kerja sama. Unduhan hanya tersedia
                                    untuk dokumen yang diizinkan publik.
                                </p>
                            </div>
                            <Link
                                className="rounded-lg bg-white px-4 py-2.5 text-sm font-bold text-blue-950 hover:bg-sky-100"
                                href={pkl.applications.create.url()}
                            >
                                Ajukan tempat PKL
                            </Link>
                        </div>
                    </div>
                </header>

                <div className="mx-auto max-w-6xl space-y-6 px-5 py-8 sm:px-8">
                    <section className="grid gap-3 sm:grid-cols-3">
                        {[
                            ['Mitra industri', statistics.partners],
                            ['Dokumen MOU', statistics.agreements],
                            ['Berkas publik', statistics.publicFiles],
                        ].map(([label, value]) => (
                            <article
                                className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
                                key={label}
                            >
                                <p className="text-sm text-slate-600 dark:text-slate-400">
                                    {label}
                                </p>
                                <p className="mt-2 text-2xl font-bold text-blue-800 dark:text-blue-300">
                                    {value}
                                </p>
                            </article>
                        ))}
                    </section>

                    <Form
                        action={pkl.partners.index.url()}
                        className="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-[minmax(0,1fr)_12rem_auto] dark:border-slate-800 dark:bg-slate-900"
                        method="get"
                    >
                        <input
                            aria-label="Cari perusahaan atau bidang usaha"
                            className="min-w-0 rounded-lg border border-slate-300 bg-white px-3 py-2.5 dark:border-slate-700 dark:bg-slate-950"
                            defaultValue={filters.q}
                            name="q"
                            placeholder="Cari perusahaan atau bidang usaha"
                        />
                        <select
                            aria-label="Filter status MOU"
                            className="rounded-lg border border-slate-300 bg-white px-3 py-2.5 dark:border-slate-700 dark:bg-slate-950"
                            defaultValue={filters.status}
                            name="status"
                        >
                            <option value="">Semua status</option>
                            <option value="aktif">Aktif</option>
                            <option value="berakhir">Berakhir</option>
                        </select>
                        <button
                            className="rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-800"
                            type="submit"
                        >
                            Cari
                        </button>
                    </Form>

                    <section aria-label="Daftar mitra">
                        {partners.data.length > 0 ? (
                            <div className="grid gap-4">
                                {partners.data.map((partner) => (
                                    <article
                                        className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900"
                                        key={partner.id}
                                    >
                                        <header className="border-b border-slate-200 bg-slate-50 p-5 sm:p-6 dark:border-slate-800 dark:bg-slate-950">
                                            <h2 className="text-xl font-bold">
                                                {partner.name}
                                            </h2>
                                            <p className="mt-1 text-sm text-slate-600 dark:text-slate-400">
                                                {partner.business_field ??
                                                    'Bidang usaha tidak dicantumkan'}
                                            </p>
                                            {partner.address && (
                                                <p className="mt-2 text-sm text-slate-600 dark:text-slate-400">
                                                    {partner.address}
                                                </p>
                                            )}
                                        </header>
                                        <ul className="divide-y divide-slate-200 dark:divide-slate-800">
                                            {partner.memoranda.map(
                                                (memorandum) => {
                                                    const active =
                                                        !memorandum.ends_on ||
                                                        memorandum.ends_on >=
                                                            today;

                                                    return (
                                                        <li
                                                            className="flex flex-wrap items-center justify-between gap-4 p-5 sm:px-6"
                                                            key={memorandum.id}
                                                        >
                                                            <div>
                                                                <h3 className="font-semibold">
                                                                    {
                                                                        memorandum.title
                                                                    }
                                                                </h3>
                                                                <p className="mt-1 text-sm text-slate-600 dark:text-slate-400">
                                                                    {memorandum.agreement_number
                                                                        ? `No. ${memorandum.agreement_number} · `
                                                                        : ''}
                                                                    {formatDate(
                                                                        memorandum.starts_on,
                                                                    )}{' '}
                                                                    –{' '}
                                                                    {formatDate(
                                                                        memorandum.ends_on,
                                                                    )}
                                                                </p>
                                                                <span
                                                                    className={`mt-2 inline-flex rounded-full px-3 py-1 text-xs font-semibold ${active ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'}`}
                                                                >
                                                                    {active
                                                                        ? 'MOU aktif'
                                                                        : 'MOU berakhir'}
                                                                </span>
                                                            </div>
                                                            {memorandum.file_url ? (
                                                                <a
                                                                    className="rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800"
                                                                    href={
                                                                        memorandum.file_url
                                                                    }
                                                                >
                                                                    Lihat berkas
                                                                </a>
                                                            ) : (
                                                                <span className="rounded-lg border border-dashed border-slate-300 px-4 py-2.5 text-sm text-slate-600 dark:border-slate-700 dark:text-slate-400">
                                                                    Berkas tidak
                                                                    dipublikasikan
                                                                </span>
                                                            )}
                                                        </li>
                                                    );
                                                },
                                            )}
                                        </ul>
                                    </article>
                                ))}
                            </div>
                        ) : (
                            <p className="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                                Belum ada mitra atau MOU yang sesuai dengan
                                filter ini.
                            </p>
                        )}
                    </section>

                    {partners.links.length > 3 && (
                        <nav
                            aria-label="Halaman mitra"
                            className="flex flex-wrap gap-2"
                        >
                            {partners.links.map((link, index) => (
                                <Link
                                    aria-current={
                                        link.active ? 'page' : undefined
                                    }
                                    className={`rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 ${link.active ? 'bg-blue-700 text-white' : ''} ${!link.url ? 'pointer-events-none opacity-40' : ''}`}
                                    href={link.url ?? '#'}
                                    key={`${link.label}-${index}`}
                                >
                                    {link.label
                                        .replaceAll('&laquo;', '‹')
                                        .replaceAll('&raquo;', '›')}
                                </Link>
                            ))}
                        </nav>
                    )}
                </div>
            </main>
        </>
    );
}
