import { Form, Head, Link } from '@inertiajs/react';
import admin from '@/routes/admin';

type Promotion = {
    id: number;
    source_class: string | null;
    academic_year: string;
    affected_students: number;
    graduated_students: number;
    skipped_students: number;
    executed_at: string | null;
};

export default function GradePromotions({
    classes,
    promotions,
}: {
    classes: string[];
    promotions: Promotion[];
}) {
    return (
        <>
            <Head title="Kenaikan Kelas" />
            <main className="min-h-screen bg-slate-100 px-5 py-8 text-slate-950 sm:px-8 dark:bg-slate-950 dark:text-slate-100">
                <div className="mx-auto max-w-6xl space-y-8">
                    <header>
                        <Link
                            className="text-sm text-blue-700 dark:text-blue-300"
                            href={admin.dashboard.url()}
                        >
                            ← Dashboard
                        </Link>
                        <h1 className="mt-2 text-3xl font-bold">
                            Kenaikan kelas
                        </h1>
                        <p className="mt-2 text-slate-600 dark:text-slate-400">
                            Unggah template CSV, periksa pratinjau, lalu
                            konfirmasi perubahan. Data nilai dan tugas tidak
                            diubah.
                        </p>
                    </header>

                    <section className="grid gap-6 lg:grid-cols-2">
                        <article className="space-y-4 rounded-2xl bg-white p-6 shadow-sm dark:bg-slate-900">
                            <h2 className="text-lg font-bold">
                                1. Unduh template per kelas
                            </h2>
                            {classes.length > 0 ? (
                                <Form
                                    {...admin.gradePromotions.template.form()}
                                    className="flex flex-col gap-3 sm:flex-row"
                                >
                                    <select
                                        className="min-w-0 flex-1 rounded-lg border border-slate-300 bg-white p-3 dark:border-slate-700 dark:bg-slate-950"
                                        name="source_class"
                                        required
                                        defaultValue=""
                                    >
                                        <option value="" disabled>
                                            Pilih kelas asal
                                        </option>
                                        {classes.map((className) => (
                                            <option
                                                key={className}
                                                value={className}
                                            >
                                                {className}
                                            </option>
                                        ))}
                                    </select>
                                    <button
                                        className="rounded-lg bg-emerald-700 px-5 py-3 font-semibold text-white"
                                        type="submit"
                                    >
                                        Unduh CSV
                                    </button>
                                </Form>
                            ) : (
                                <p className="rounded-lg bg-slate-50 p-4 text-sm text-slate-600 dark:bg-slate-950 dark:text-slate-400">
                                    Belum ada kelas dengan siswa aktif untuk
                                    dibuatkan template.
                                </p>
                            )}
                            <p className="text-sm text-slate-500 dark:text-slate-400">
                                Isi kolom <code>new_class</code> untuk siswa
                                yang naik kelas. Gunakan status{' '}
                                <code>lulus</code> atau <code>keluar</code>
                                untuk menonaktifkan siswa.
                            </p>
                        </article>

                        <article className="space-y-4 rounded-2xl bg-white p-6 shadow-sm dark:bg-slate-900">
                            <h2 className="text-lg font-bold">
                                2. Unggah untuk preview
                            </h2>
                            <Form
                                {...admin.gradePromotions.preview.form()}
                                className="grid gap-4"
                                encType="multipart/form-data"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <label className="grid gap-2 text-sm font-medium">
                                            Berkas CSV (maksimal 5 MB)
                                            <input
                                                className="rounded-lg border border-slate-300 p-3 dark:border-slate-700"
                                                name="file"
                                                type="file"
                                                accept=".csv,.txt"
                                                required
                                            />
                                        </label>
                                        {errors.file && (
                                            <p className="text-sm text-red-700">
                                                {errors.file}
                                            </p>
                                        )}
                                        <button
                                            className="rounded-lg bg-blue-700 px-5 py-3 font-semibold text-white disabled:opacity-50"
                                            disabled={processing}
                                            type="submit"
                                        >
                                            {processing
                                                ? 'Memeriksa...'
                                                : 'Tampilkan preview'}
                                        </button>
                                    </>
                                )}
                            </Form>
                        </article>
                    </section>

                    <section className="rounded-2xl bg-white p-6 shadow-sm dark:bg-slate-900">
                        <h2 className="text-lg font-bold">Riwayat eksekusi</h2>
                        {promotions.length > 0 ? (
                            <div className="mt-4 overflow-x-auto">
                                <table className="w-full min-w-[600px] text-left text-sm">
                                    <thead className="border-b text-slate-500 dark:border-slate-700">
                                        <tr>
                                            <th className="p-3">Tanggal</th>
                                            <th className="p-3">Kelas asal</th>
                                            <th className="p-3">Naik kelas</th>
                                            <th className="p-3">
                                                Lulus/keluar
                                            </th>
                                            <th className="p-3">Dilewati</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {promotions.map((promotion) => (
                                            <tr
                                                className="border-b last:border-0 dark:border-slate-800"
                                                key={promotion.id}
                                            >
                                                <td className="p-3">
                                                    {promotion.executed_at ??
                                                        '—'}
                                                </td>
                                                <td className="p-3">
                                                    {promotion.source_class ??
                                                        'Beberapa kelas'}
                                                </td>
                                                <td className="p-3">
                                                    {
                                                        promotion.affected_students
                                                    }
                                                </td>
                                                <td className="p-3">
                                                    {
                                                        promotion.graduated_students
                                                    }
                                                </td>
                                                <td className="p-3">
                                                    {promotion.skipped_students}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        ) : (
                            <p className="mt-3 text-sm text-slate-500 dark:text-slate-400">
                                Belum ada kenaikan kelas yang dieksekusi.
                            </p>
                        )}
                    </section>
                </div>
            </main>
        </>
    );
}
