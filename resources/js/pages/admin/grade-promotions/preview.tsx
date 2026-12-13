import { Form, Head, Link } from '@inertiajs/react';
import admin from '@/routes/admin';

type PreviewRow = {
    student_id: number;
    nis: string;
    name: string;
    current_class: string;
    new_class: string | null;
    status: 'aktif' | 'lulus' | 'keluar';
};

type Notice = { nis: string; reason?: string };

export default function GradePromotionPreview({
    previewKey,
    rows,
    skipped,
    errors,
    counts,
}: {
    previewKey: string;
    rows: PreviewRow[];
    skipped: Notice[];
    errors: string[];
    counts: { promoted: number; graduated: number };
}) {
    return (
        <>
            <Head title="Preview Kenaikan Kelas" />
            <main className="min-h-screen bg-slate-100 px-5 py-8 text-slate-950 sm:px-8 dark:bg-slate-950 dark:text-slate-100">
                <div className="mx-auto max-w-7xl space-y-6">
                    <header>
                        <Link
                            className="text-sm text-blue-700 dark:text-blue-300"
                            href={admin.gradePromotions.index.url()}
                        >
                            ← Kembali
                        </Link>
                        <h1 className="mt-2 text-3xl font-bold">
                            Preview kenaikan kelas
                        </h1>
                        <p className="mt-2 text-slate-600 dark:text-slate-400">
                            Periksa semua perubahan sebelum dieksekusi. Preview
                            berlaku selama 30 menit.
                        </p>
                    </header>

                    {errors.length > 0 && (
                        <section className="rounded-xl border border-amber-300 bg-amber-50 p-4 text-amber-950 dark:bg-amber-950/30 dark:text-amber-100">
                            <h2 className="font-bold">
                                {errors.length} baris bermasalah
                            </h2>
                            <ul className="mt-2 list-inside list-disc text-sm">
                                {errors.map((error) => (
                                    <li key={error}>{error}</li>
                                ))}
                            </ul>
                        </section>
                    )}
                    {skipped.length > 0 && (
                        <section className="rounded-xl border border-blue-300 bg-blue-50 p-4 text-blue-950 dark:bg-blue-950/30 dark:text-blue-100">
                            <h2 className="font-bold">
                                {skipped.length} baris dilewati
                            </h2>
                            <ul className="mt-2 list-inside list-disc text-sm">
                                {skipped.map((item, index) => (
                                    <li key={`${item.nis}-${index}`}>
                                        {item.nis}: {item.reason}
                                    </li>
                                ))}
                            </ul>
                        </section>
                    )}

                    <section className="grid gap-4 sm:grid-cols-3">
                        {[
                            ['Naik kelas', counts.promoted],
                            ['Lulus/keluar', counts.graduated],
                            ['Baris valid', rows.length],
                        ].map(([label, value]) => (
                            <article
                                className="rounded-xl bg-white p-5 shadow-sm dark:bg-slate-900"
                                key={label}
                            >
                                <p className="text-sm text-slate-500">
                                    {label}
                                </p>
                                <p className="mt-2 text-3xl font-bold">
                                    {value}
                                </p>
                            </article>
                        ))}
                    </section>

                    <section className="overflow-hidden rounded-2xl bg-white shadow-sm dark:bg-slate-900">
                        <h2 className="p-5 font-bold">Perubahan siswa</h2>
                        {rows.length > 0 ? (
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[700px] text-left text-sm">
                                    <thead className="bg-slate-50 text-slate-600 dark:bg-slate-950 dark:text-slate-300">
                                        <tr>
                                            <th className="p-3">NIS</th>
                                            <th className="p-3">Nama</th>
                                            <th className="p-3">
                                                Kelas saat ini
                                            </th>
                                            <th className="p-3">
                                                Kelas tujuan
                                            </th>
                                            <th className="p-3">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {rows.map((row) => (
                                            <tr
                                                className="border-t dark:border-slate-800"
                                                key={row.student_id}
                                            >
                                                <td className="p-3">
                                                    {row.nis}
                                                </td>
                                                <td className="p-3">
                                                    {row.name}
                                                </td>
                                                <td className="p-3">
                                                    {row.current_class}
                                                </td>
                                                <td className="p-3">
                                                    {row.new_class ?? '—'}
                                                </td>
                                                <td className="p-3 capitalize">
                                                    {row.status === 'aktif'
                                                        ? 'Naik kelas'
                                                        : row.status}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        ) : (
                            <p className="p-8 text-center text-slate-500">
                                Tidak ada data valid untuk diproses. Perbaiki
                                CSV lalu unggah ulang.
                            </p>
                        )}
                    </section>

                    {rows.length > 0 && (
                        <section className="flex flex-col justify-between gap-4 rounded-2xl border border-amber-300 bg-white p-5 sm:flex-row sm:items-center dark:bg-slate-900">
                            <div>
                                <h2 className="font-bold">
                                    Konfirmasi kenaikan kelas
                                </h2>
                                <p className="text-sm text-slate-600 dark:text-slate-400">
                                    Perubahan tidak dapat dibatalkan. Data nilai
                                    dan tugas tidak disentuh.
                                </p>
                            </div>
                            <div className="flex gap-3">
                                <Link
                                    className="rounded-lg border border-slate-300 px-4 py-3 font-semibold dark:border-slate-700"
                                    href={admin.gradePromotions.index.url()}
                                >
                                    Batal
                                </Link>
                                <Form {...admin.gradePromotions.execute.form()}>
                                    <input
                                        type="hidden"
                                        name="preview_key"
                                        value={previewKey}
                                    />
                                    <button
                                        className="rounded-lg bg-emerald-700 px-4 py-3 font-semibold text-white"
                                        type="submit"
                                    >
                                        Eksekusi sekarang
                                    </button>
                                </Form>
                            </div>
                        </section>
                    )}
                </div>
            </main>
        </>
    );
}
