import { Form, Link } from '@inertiajs/react';
import lms from '@/routes/lms';

type Assignment = {
    id: number;
    subject_name: string;
    class_name: string;
    academic_year: string;
    semester: string;
};

type StudentGrade = {
    id: number;
    nis: string;
    name: string;
    task_average: number | null;
    graded_tasks: number;
    midterm_score: string | null;
    final_score: string | null;
    conduct_rating: string | null;
    conduct_notes: string | null;
    final_score_weighted: number;
    complete: boolean;
};

type LessonPlanModule = {
    id: number;
    title: string;
    description: string | null;
    original_filename: string;
    created_at: string;
};

type Weights = {
    task_weight: number;
    midterm_weight: number;
    final_weight: number;
    conduct_weight: number;
};

const field =
    'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-950';

export default function ShowGrades({
    assignment,
    weights,
    students,
    conductRatings,
    modules,
}: {
    assignment: Assignment;
    weights: Weights;
    students: StudentGrade[];
    conductRatings: string[];
    modules: LessonPlanModule[];
}) {
    return (
        <>
            <title>{`Nilai ${assignment.subject_name}`}</title>
            <main className="min-h-screen bg-slate-100 px-4 py-8 text-slate-950 sm:px-8 dark:bg-slate-950 dark:text-slate-100">
                <div className="mx-auto max-w-7xl space-y-6">
                    <header className="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <Link
                                className="text-sm text-blue-700 underline-offset-4 hover:underline dark:text-blue-300"
                                href={lms.teacher.grades.index.url()}
                            >
                                ← Semua kelas
                            </Link>
                            <h1 className="mt-3 text-3xl font-bold">
                                {assignment.subject_name}
                            </h1>
                            <p className="mt-1 text-slate-600 dark:text-slate-400">
                                {assignment.class_name} ·{' '}
                                {assignment.academic_year} · Semester{' '}
                                {assignment.semester}
                            </p>
                        </div>
                        <a
                            className="rounded-lg border border-blue-700 bg-white px-4 py-2.5 text-sm font-semibold text-blue-700 dark:bg-slate-900 dark:text-blue-300"
                            href={lms.teacher.grades.export.url(assignment.id)}
                        >
                            Ekspor Excel
                        </a>
                    </header>

                    <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <h2 className="text-lg font-bold">
                            Konfigurasi bobot nilai
                        </h2>
                        <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">
                            Jumlah seluruh bobot harus tepat 100%. Nilai tugas
                            dihitung dari tugas yang sudah dinilai.
                        </p>
                        <Form
                            {...lms.teacher.grades.weights.form(assignment.id)}
                            className="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5"
                        >
                            {({ errors, processing }) => (
                                <>
                                    {(
                                        [
                                            ['task_weight', 'Tugas harian'],
                                            ['midterm_weight', 'STS'],
                                            ['final_weight', 'SAS'],
                                            ['conduct_weight', 'Sikap'],
                                        ] as const
                                    ).map(([name, label]) => (
                                        <label
                                            className="grid gap-1 text-sm font-medium"
                                            key={name}
                                        >
                                            {label} (%)
                                            <input
                                                className={field}
                                                defaultValue={weights[name]}
                                                max={100}
                                                min={0}
                                                name={name}
                                                required
                                                type="number"
                                            />
                                        </label>
                                    ))}
                                    <div className="flex items-end">
                                        <button
                                            className="w-full rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-50"
                                            disabled={processing}
                                            type="submit"
                                        >
                                            Simpan bobot
                                        </button>
                                    </div>
                                    {errors.task_weight && (
                                        <p className="text-sm text-red-700 sm:col-span-2 lg:col-span-5">
                                            {errors.task_weight}
                                        </p>
                                    )}
                                </>
                            )}
                        </Form>
                    </section>

                    <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div className="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                            <h2 className="text-lg font-bold">
                                Rekap nilai dan sikap
                            </h2>
                            <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">
                                Nilai akhir dihitung otomatis sesuai bobot
                                kelas. Predikat sikap dipetakan ke nilai 90, 80,
                                70, atau 60.
                            </p>
                        </div>
                        {students.length === 0 ? (
                            <p className="p-8 text-center text-slate-600 dark:text-slate-400">
                                Belum ada siswa aktif pada kelas ini.
                            </p>
                        ) : (
                            <Form
                                {...lms.teacher.grades.update.form(
                                    assignment.id,
                                )}
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <div className="overflow-x-auto">
                                            <table className="w-full min-w-[78rem] text-left text-sm">
                                                <thead className="bg-slate-50 text-xs text-slate-600 uppercase dark:bg-slate-950 dark:text-slate-400">
                                                    <tr>
                                                        <th className="px-4 py-3">
                                                            Siswa
                                                        </th>
                                                        <th className="px-4 py-3">
                                                            Rata-rata tugas
                                                        </th>
                                                        <th className="px-4 py-3">
                                                            STS
                                                        </th>
                                                        <th className="px-4 py-3">
                                                            SAS
                                                        </th>
                                                        <th className="px-4 py-3">
                                                            Predikat sikap
                                                        </th>
                                                        <th className="px-4 py-3">
                                                            Catatan
                                                        </th>
                                                        <th className="px-4 py-3">
                                                            Nilai akhir
                                                        </th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    {students.map((student) => (
                                                        <tr
                                                            className="border-t border-slate-100 align-top dark:border-slate-800"
                                                            key={student.id}
                                                        >
                                                            <td className="px-4 py-3">
                                                                <p className="font-semibold">
                                                                    {
                                                                        student.name
                                                                    }
                                                                </p>
                                                                <p className="text-xs text-slate-500">
                                                                    {
                                                                        student.nis
                                                                    }
                                                                </p>
                                                            </td>
                                                            <td className="px-4 py-3">
                                                                {student.task_average ===
                                                                null
                                                                    ? '—'
                                                                    : `${student.task_average.toFixed(1)} (${student.graded_tasks} tugas)`}
                                                            </td>
                                                            <td className="px-4 py-3">
                                                                <input
                                                                    className={`${field} w-24`}
                                                                    max={100}
                                                                    min={0}
                                                                    name={`grades[${student.id}][midterm_score]`}
                                                                    step="0.01"
                                                                    type="number"
                                                                    defaultValue={
                                                                        student.midterm_score ??
                                                                        ''
                                                                    }
                                                                />
                                                            </td>
                                                            <td className="px-4 py-3">
                                                                <input
                                                                    className={`${field} w-24`}
                                                                    max={100}
                                                                    min={0}
                                                                    name={`grades[${student.id}][final_score]`}
                                                                    step="0.01"
                                                                    type="number"
                                                                    defaultValue={
                                                                        student.final_score ??
                                                                        ''
                                                                    }
                                                                />
                                                            </td>
                                                            <td className="px-4 py-3">
                                                                <select
                                                                    className={
                                                                        field
                                                                    }
                                                                    defaultValue={
                                                                        student.conduct_rating ??
                                                                        'Baik'
                                                                    }
                                                                    name={`grades[${student.id}][conduct_rating]`}
                                                                >
                                                                    {conductRatings.map(
                                                                        (
                                                                            rating,
                                                                        ) => (
                                                                            <option
                                                                                key={
                                                                                    rating
                                                                                }
                                                                            >
                                                                                {
                                                                                    rating
                                                                                }
                                                                            </option>
                                                                        ),
                                                                    )}
                                                                </select>
                                                            </td>
                                                            <td className="px-4 py-3">
                                                                <input
                                                                    className={`${field} min-w-56`}
                                                                    maxLength={
                                                                        255
                                                                    }
                                                                    name={`grades[${student.id}][conduct_notes]`}
                                                                    defaultValue={
                                                                        student.conduct_notes ??
                                                                        ''
                                                                    }
                                                                />
                                                            </td>
                                                            <td className="px-4 py-3">
                                                                <span className="font-bold">
                                                                    {student.final_score_weighted.toFixed(
                                                                        1,
                                                                    )}
                                                                </span>
                                                                {!student.complete && (
                                                                    <span className="mt-1 block text-xs text-amber-700 dark:text-amber-300">
                                                                        Belum
                                                                        lengkap
                                                                    </span>
                                                                )}
                                                            </td>
                                                        </tr>
                                                    ))}
                                                </tbody>
                                            </table>
                                        </div>
                                        {errors.grades && (
                                            <p className="px-5 pt-3 text-sm text-red-700">
                                                {errors.grades}
                                            </p>
                                        )}
                                        <div className="flex justify-end border-t border-slate-200 p-4 dark:border-slate-800">
                                            <button
                                                className="rounded-lg bg-blue-700 px-5 py-3 text-sm font-semibold text-white disabled:opacity-50"
                                                disabled={processing}
                                                type="submit"
                                            >
                                                Simpan nilai
                                            </button>
                                        </div>
                                    </>
                                )}
                            </Form>
                        )}
                    </section>

                    <section className="grid gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:grid-cols-2 dark:border-slate-800 dark:bg-slate-900">
                        <div>
                            <h2 className="text-lg font-bold">
                                Arsip modul ajar
                            </h2>
                            <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">
                                Dokumen privat untuk guru pengampu dan admin.
                                Siswa tidak dapat mengakses berkas ini.
                            </p>
                            <Form
                                {...lms.teacher.lessonPlans.store.form(
                                    assignment.id,
                                )}
                                className="mt-4 grid gap-3"
                                encType="multipart/form-data"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <label className="grid gap-1 text-sm font-medium">
                                            Judul modul
                                            <input
                                                className={field}
                                                maxLength={255}
                                                name="title"
                                                required
                                            />
                                        </label>
                                        <label className="grid gap-1 text-sm font-medium">
                                            Deskripsi (opsional)
                                            <textarea
                                                className={field}
                                                maxLength={5000}
                                                name="description"
                                                rows={2}
                                            />
                                        </label>
                                        <label className="grid gap-1 text-sm font-medium">
                                            Berkas (PDF, DOC, DOCX · maks. 20
                                            MB)
                                            <input
                                                accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                                                className={field}
                                                name="file"
                                                required
                                                type="file"
                                            />
                                        </label>
                                        {errors.file && (
                                            <p className="text-sm text-red-700">
                                                {errors.file}
                                            </p>
                                        )}
                                        <button
                                            className="rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-50"
                                            disabled={processing}
                                            type="submit"
                                        >
                                            Unggah modul ajar
                                        </button>
                                    </>
                                )}
                            </Form>
                        </div>
                        <div className="space-y-3">
                            <h3 className="font-semibold">
                                Dokumen tersimpan ({modules.length})
                            </h3>
                            {modules.length === 0 ? (
                                <p className="rounded-lg border border-dashed border-slate-300 p-5 text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">
                                    Belum ada modul ajar untuk kelas ini.
                                </p>
                            ) : (
                                modules.map((module) => (
                                    <article
                                        className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 p-4 dark:border-slate-700"
                                        key={module.id}
                                    >
                                        <div>
                                            <h4 className="font-semibold">
                                                {module.title}
                                            </h4>
                                            <p className="text-xs text-slate-500">
                                                {module.original_filename} ·{' '}
                                                {new Date(
                                                    module.created_at,
                                                ).toLocaleDateString('id-ID')}
                                            </p>
                                            {module.description && (
                                                <p className="mt-1 text-sm text-slate-600 dark:text-slate-400">
                                                    {module.description}
                                                </p>
                                            )}
                                        </div>
                                        <div className="flex gap-2">
                                            <a
                                                className="rounded-lg border border-blue-700 px-3 py-2 text-xs font-semibold text-blue-700 dark:text-blue-300"
                                                href={lms.teacher.lessonPlans.download.url(
                                                    module.id,
                                                )}
                                            >
                                                Unduh
                                            </a>
                                            <Form
                                                {...lms.teacher.lessonPlans.destroy.form(
                                                    module.id,
                                                )}
                                                onBefore={() =>
                                                    window.confirm(
                                                        `Hapus modul "${module.title}"?`,
                                                    )
                                                }
                                            >
                                                <button
                                                    className="rounded-lg border border-red-700 px-3 py-2 text-xs font-semibold text-red-700 dark:text-red-300"
                                                    type="submit"
                                                >
                                                    Hapus
                                                </button>
                                            </Form>
                                        </div>
                                    </article>
                                ))
                            )}
                        </div>
                    </section>
                </div>
            </main>
        </>
    );
}
