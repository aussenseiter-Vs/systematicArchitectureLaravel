import { Form, Head, Link } from '@inertiajs/react';
import admin from '@/routes/admin';

type Assignment = {
    subject_name: string;
    class_name: string;
    teacher: { name: string; email: string };
};
type Schedule = {
    id: number;
    weekday: number;
    starts_at: string;
    ends_at: string;
    period_start: number;
    period_count: number;
    room: string | null;
    teaching_assignment: Assignment;
};
type Filters = {
    academic_year: string;
    semester: string;
    hari: number | '';
    q: string;
};
type Page = {
    data: Schedule[];
    links: { url: string | null; label: string; active: boolean }[];
};

export default function Schedules({
    schedules,
    filters,
    weekdays,
}: {
    schedules: Page;
    filters: Filters;
    weekdays: Record<number, string>;
}) {
    const query = {
        academic_year: filters.academic_year,
        semester: filters.semester,
    };

    return (
        <>
            <Head title="Jadwal Pelajaran" />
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
                                Jadwal pelajaran
                            </h1>
                            <p className="mt-2 text-slate-600 dark:text-slate-400">
                                {filters.academic_year} · Semester{' '}
                                {filters.semester}
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Link
                                className="rounded-lg border px-4 py-2 text-sm font-semibold dark:border-slate-700"
                                href={admin.bellSchedule.edit.url()}
                            >
                                Atur jam
                            </Link>
                            <Link
                                className="rounded-lg border px-4 py-2 text-sm font-semibold dark:border-slate-700"
                                href={admin.schedules.import.url({ query })}
                            >
                                Impor CSV
                            </Link>
                            <a
                                className="rounded-lg border px-4 py-2 text-sm font-semibold dark:border-slate-700"
                                href={admin.schedules.export.url({ query })}
                            >
                                Ekspor CSV
                            </a>
                            <Link
                                className="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white"
                                href={admin.schedules.create.url({ query })}
                            >
                                Tambah jadwal
                            </Link>
                        </div>
                    </header>

                    <Form
                        action={admin.schedules.index.url()}
                        method="get"
                        className="grid gap-3 rounded-2xl bg-white p-4 shadow-sm sm:grid-cols-4 dark:bg-slate-900"
                    >
                        <input
                            className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                            name="academic_year"
                            defaultValue={filters.academic_year}
                            aria-label="Tahun ajaran"
                        />
                        <select
                            className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                            name="semester"
                            defaultValue={filters.semester}
                            aria-label="Semester"
                        >
                            <option>Ganjil</option>
                            <option>Genap</option>
                        </select>
                        <select
                            className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                            name="hari"
                            defaultValue={filters.hari}
                            aria-label="Hari"
                        >
                            <option value="">Semua hari</option>
                            {Object.entries(weekdays).map(([day, label]) => (
                                <option key={day} value={day}>
                                    {label}
                                </option>
                            ))}
                        </select>
                        <div className="flex gap-2">
                            <input
                                className="min-w-0 flex-1 rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                                name="q"
                                defaultValue={filters.q}
                                placeholder="Cari guru, mapel, kelas"
                            />
                            <button
                                className="rounded-lg bg-slate-800 px-4 font-semibold text-white"
                                type="submit"
                            >
                                Filter
                            </button>
                        </div>
                    </Form>

                    <section className="overflow-hidden rounded-2xl bg-white shadow-sm dark:bg-slate-900">
                        {schedules.data.length > 0 ? (
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[850px] text-left text-sm">
                                    <thead className="bg-slate-50 text-slate-600 dark:bg-slate-950 dark:text-slate-300">
                                        <tr>
                                            <th className="p-4">Hari</th>
                                            <th className="p-4">Waktu</th>
                                            <th className="p-4">JP</th>
                                            <th className="p-4">Guru</th>
                                            <th className="p-4">
                                                Mapel / Kelas
                                            </th>
                                            <th className="p-4">Ruangan</th>
                                            <th className="p-4">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {schedules.data.map((schedule) => (
                                            <tr
                                                className="border-t dark:border-slate-800"
                                                key={schedule.id}
                                            >
                                                <td className="p-4">
                                                    {weekdays[schedule.weekday]}
                                                </td>
                                                <td className="p-4 whitespace-nowrap">
                                                    {schedule.starts_at.slice(
                                                        0,
                                                        5,
                                                    )}
                                                    –
                                                    {schedule.ends_at.slice(
                                                        0,
                                                        5,
                                                    )}
                                                </td>
                                                <td className="p-4">
                                                    JP {schedule.period_start} ·{' '}
                                                    {schedule.period_count}
                                                </td>
                                                <td className="p-4">
                                                    {
                                                        schedule
                                                            .teaching_assignment
                                                            .teacher.name
                                                    }
                                                </td>
                                                <td className="p-4">
                                                    {
                                                        schedule
                                                            .teaching_assignment
                                                            .subject_name
                                                    }{' '}
                                                    ·{' '}
                                                    {
                                                        schedule
                                                            .teaching_assignment
                                                            .class_name
                                                    }
                                                </td>
                                                <td className="p-4">
                                                    {schedule.room ?? '—'}
                                                </td>
                                                <td className="p-4">
                                                    <div className="flex gap-3">
                                                        <Link
                                                            className="font-semibold text-blue-700 dark:text-blue-300"
                                                            href={admin.schedules.edit.url(
                                                                schedule.id,
                                                                { query },
                                                            )}
                                                        >
                                                            Edit
                                                        </Link>
                                                        <Form
                                                            {...admin.schedules.destroy.form(
                                                                schedule.id,
                                                                { query },
                                                            )}
                                                        >
                                                            <button
                                                                className="font-semibold text-red-700"
                                                                type="submit"
                                                            >
                                                                Hapus
                                                            </button>
                                                        </Form>
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        ) : (
                            <p className="p-10 text-center text-slate-600 dark:text-slate-400">
                                Belum ada jadwal untuk periode dan filter ini.
                            </p>
                        )}
                    </section>
                    {schedules.links.length > 3 && (
                        <nav
                            aria-label="Halaman jadwal"
                            className="flex flex-wrap gap-2"
                        >
                            {schedules.links.map((link, index) => (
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
