import { Form, Head, Link } from '@inertiajs/react';
import admin from '@/routes/admin';

type TeachingModule = {
    id: number;
    title: string;
    description: string | null;
    created_at: string;
    file_url: string;
    teaching_assignment: {
        subject_name: string;
        class_name: string;
        teacher: { name: string };
    };
};

type Page = {
    data: TeachingModule[];
    links: { url: string | null; label: string; active: boolean }[];
};

export default function TeachingModules({
    modules,
    filters,
}: {
    modules: Page;
    filters: { q: string };
}) {
    return (
        <>
            <Head title="Arsip Modul Ajar" />
            <main className="min-h-screen bg-slate-100 px-5 py-8 text-slate-950 sm:px-8 dark:bg-slate-950 dark:text-slate-100">
                <div className="mx-auto max-w-7xl space-y-6">
                    <header className="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <Link
                                className="text-sm text-blue-700 dark:text-blue-300"
                                href={admin.dashboard.url()}
                            >
                                ← Dashboard
                            </Link>
                            <h1 className="mt-2 text-3xl font-bold">
                                Arsip modul ajar
                            </h1>
                            <p className="mt-2 text-slate-600 dark:text-slate-400">
                                Arsip privat yang diunggah guru. Monitoring ini
                                hanya tersedia bagi super admin.
                            </p>
                        </div>
                    </header>

                    <Form
                        action={admin.teachingModules.index.url()}
                        method="get"
                        className="flex flex-wrap gap-3 rounded-2xl bg-white p-4 shadow-sm dark:bg-slate-900"
                    >
                        {({ errors, processing }) => (
                            <>
                                <input
                                    className="min-w-0 flex-1 rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                                    name="q"
                                    defaultValue={filters.q}
                                    placeholder="Cari judul atau nama guru"
                                    aria-label="Cari judul atau nama guru"
                                    maxLength={100}
                                    aria-invalid={Boolean(errors.q)}
                                    aria-describedby={
                                        errors.q ? 'search-error' : undefined
                                    }
                                />
                                <button
                                    className="rounded-lg bg-slate-800 px-4 font-semibold text-white disabled:opacity-50"
                                    type="submit"
                                    disabled={processing}
                                >
                                    {processing ? 'Memuat…' : 'Cari'}
                                </button>
                                {errors.q && (
                                    <p
                                        id="search-error"
                                        role="alert"
                                        className="w-full text-sm text-red-700 dark:text-red-300"
                                    >
                                        {errors.q}
                                    </p>
                                )}
                            </>
                        )}
                    </Form>

                    <section className="overflow-hidden rounded-2xl bg-white shadow-sm dark:bg-slate-900">
                        {modules.data.length > 0 ? (
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[760px] text-left text-sm">
                                    <thead className="bg-slate-50 text-slate-600 dark:bg-slate-950 dark:text-slate-300">
                                        <tr>
                                            <th className="p-4">Judul</th>
                                            <th className="p-4">Guru</th>
                                            <th className="p-4">
                                                Mata pelajaran
                                            </th>
                                            <th className="p-4">Kelas</th>
                                            <th className="p-4">Diunggah</th>
                                            <th className="p-4">Berkas</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {modules.data.map((module) => (
                                            <tr
                                                className="border-t dark:border-slate-800"
                                                key={module.id}
                                            >
                                                <td className="p-4">
                                                    <p className="font-semibold">
                                                        {module.title}
                                                    </p>
                                                    {module.description && (
                                                        <p className="mt-1 text-slate-600 dark:text-slate-400">
                                                            {module.description}
                                                        </p>
                                                    )}
                                                </td>
                                                <td className="p-4">
                                                    {
                                                        module
                                                            .teaching_assignment
                                                            .teacher.name
                                                    }
                                                </td>
                                                <td className="p-4">
                                                    {
                                                        module
                                                            .teaching_assignment
                                                            .subject_name
                                                    }
                                                </td>
                                                <td className="p-4">
                                                    {
                                                        module
                                                            .teaching_assignment
                                                            .class_name
                                                    }
                                                </td>
                                                <td className="p-4 whitespace-nowrap">
                                                    {new Date(
                                                        module.created_at,
                                                    ).toLocaleDateString(
                                                        'id-ID',
                                                    )}
                                                </td>
                                                <td className="p-4">
                                                    <a
                                                        className="font-semibold text-blue-700 underline dark:text-blue-300"
                                                        href={module.file_url}
                                                    >
                                                        Unduh berkas
                                                    </a>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        ) : (
                            <p className="p-10 text-center text-slate-600 dark:text-slate-400">
                                Belum ada modul ajar yang diunggah.
                            </p>
                        )}
                    </section>
                    {modules.links.length > 3 && (
                        <nav
                            aria-label="Halaman modul ajar"
                            className="flex flex-wrap gap-2"
                        >
                            {modules.links.map((link, index) => (
                                <Link
                                    aria-current={
                                        link.active ? 'page' : undefined
                                    }
                                    className={`rounded-lg border px-3 py-2 text-sm dark:border-slate-700 ${link.active ? 'bg-blue-700 text-white' : ''} ${!link.url ? 'pointer-events-none opacity-40' : ''}`}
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
