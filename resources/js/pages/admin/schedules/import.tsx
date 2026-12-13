import { Form, Head, Link } from '@inertiajs/react';
import admin from '@/routes/admin';

type Filters = { academic_year: string; semester: string };
type Period = {
    period: number | null;
    starts_at: string;
    ends_at: string;
    is_break: boolean;
};

export default function ScheduleImport({
    filters,
    grid,
}: {
    filters: Filters;
    grid: Period[];
}) {
    const query = {
        academic_year: filters.academic_year,
        semester: filters.semester,
    };

    return (
        <>
            <Head title="Impor Jadwal" />
            <main className="min-h-screen bg-slate-100 px-5 py-8 text-slate-950 sm:px-8 dark:bg-slate-950 dark:text-slate-100">
                <div className="mx-auto grid max-w-6xl gap-6 lg:grid-cols-[1.1fr_0.9fr]">
                    <section className="rounded-2xl bg-white p-6 shadow-sm dark:bg-slate-900">
                        <Link
                            className="text-sm text-blue-700 dark:text-blue-300"
                            href={admin.schedules.index.url({ query })}
                        >
                            ← Kembali ke jadwal
                        </Link>
                        <h1 className="mt-3 text-2xl font-bold">
                            Impor jadwal CSV
                        </h1>
                        <p className="mt-2 text-sm text-slate-600 dark:text-slate-400">
                            Periode: {filters.academic_year} ·{' '}
                            {filters.semester}. Unduh template atau ekspor
                            jadwal yang sudah ada, lalu edit file CSV.
                        </p>
                        <div className="mt-4 flex flex-wrap gap-3">
                            <a
                                className="rounded-lg border px-4 py-2 text-sm font-semibold dark:border-slate-700"
                                href={admin.schedules.import.template.url({
                                    query,
                                })}
                            >
                                Unduh template
                            </a>
                            <a
                                className="rounded-lg border px-4 py-2 text-sm font-semibold dark:border-slate-700"
                                href={admin.schedules.export.url({ query })}
                            >
                                Ekspor jadwal saat ini
                            </a>
                        </div>
                        <ol className="mt-5 list-inside list-decimal space-y-2 text-sm text-slate-600 dark:text-slate-400">
                            <li>
                                Satu baris mewakili satu penugasan guru, mapel,
                                kelas, hari, dan blok JP.
                            </li>
                            <li>
                                Kolom penugasan harus cocok dengan
                                guru/mapel/kelas yang telah ditambahkan pada
                                periode ini.
                            </li>
                            <li>
                                Hari dapat diisi nama Senin–Sabtu atau angka
                                1–6. JP dihitung berdasarkan pengaturan jam.
                            </li>
                            <li>
                                Unggah file maksimal 5 MB dan 1.000 baris.
                                Bentrok guru/kelas akan dilewati dan dilaporkan.
                            </li>
                        </ol>
                        <Form
                            {...admin.schedules.import.process.form({ query })}
                            className="mt-6 grid gap-4"
                            encType="multipart/form-data"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <input
                                        type="hidden"
                                        name="academic_year"
                                        value={filters.academic_year}
                                    />
                                    <input
                                        type="hidden"
                                        name="semester"
                                        value={filters.semester}
                                    />
                                    <label className="grid gap-2 text-sm font-medium">
                                        File CSV
                                        <input
                                            className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                                            type="file"
                                            name="file"
                                            accept=".csv,.txt"
                                            required
                                        />
                                        {errors.file && (
                                            <span className="text-red-700">
                                                {errors.file}
                                            </span>
                                        )}
                                    </label>
                                    <label className="flex items-start gap-3 rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950 dark:bg-amber-950/30 dark:text-amber-100">
                                        <input
                                            className="mt-1"
                                            type="checkbox"
                                            name="replace"
                                            value="1"
                                        />
                                        <span>
                                            Hapus jadwal periode ini terlebih
                                            dahulu, lalu ganti dengan baris
                                            valid dari CSV. Jika tidak
                                            dicentang, data yang ada
                                            dipertahankan.
                                        </span>
                                    </label>
                                    <button
                                        className="rounded-lg bg-blue-700 px-5 py-3 font-semibold text-white disabled:opacity-50"
                                        disabled={processing}
                                        type="submit"
                                    >
                                        {processing
                                            ? 'Mengimpor...'
                                            : 'Impor jadwal'}
                                    </button>
                                </>
                            )}
                        </Form>
                    </section>
                    <section className="h-fit rounded-2xl bg-white p-6 shadow-sm dark:bg-slate-900">
                        <div className="flex items-center justify-between gap-3">
                            <h2 className="font-bold">Jam pelajaran</h2>
                            <Link
                                className="text-sm font-semibold text-blue-700 dark:text-blue-300"
                                href={admin.bellSchedule.edit.url()}
                            >
                                Atur
                            </Link>
                        </div>
                        <ul className="mt-4 grid gap-2 text-sm">
                            {grid.map((period, index) => (
                                <li
                                    className={`flex justify-between rounded-lg p-2 ${period.is_break ? 'bg-amber-50 text-amber-900 dark:bg-amber-950/30 dark:text-amber-100' : 'bg-slate-50 dark:bg-slate-950'}`}
                                    key={`${period.period}-${index}`}
                                >
                                    <span>
                                        {period.is_break
                                            ? 'Istirahat'
                                            : `JP ${period.period}`}
                                    </span>
                                    <span>
                                        {period.starts_at}–{period.ends_at}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </section>
                </div>
            </main>
        </>
    );
}
