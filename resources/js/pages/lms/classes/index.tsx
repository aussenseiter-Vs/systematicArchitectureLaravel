import { Form, Head, Link } from '@inertiajs/react';
import { home } from '@/routes';
import lms from '@/routes/lms';

type Props = {
    audience: 'teacher' | 'student';
    className: string | null;
    filters: { academic_year: string; semester: string; search: string };
    assignments: {
        data: {
            id: number;
            className: string;
            subjectName: string;
            teacherName: string;
            studentCount: number | null;
        }[];
        total: number;
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
};

export default function Classes({
    audience,
    className,
    filters,
    assignments,
}: Props) {
    const isTeacher = audience === 'teacher';
    const title = isTeacher ? 'Kelas Saya' : 'Mata Pelajaran Saya';
    const index = isTeacher ? lms.guru.kelas.index : lms.siswa.kelas.index;

    return (
        <>
            <Head title={`${title} · LMS`} />
            <main className="min-h-screen bg-slate-100 px-5 py-8 text-slate-950 sm:px-8 dark:bg-slate-950 dark:text-slate-100">
                <div className="mx-auto max-w-7xl space-y-6">
                    <header className="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <p className="text-sm font-semibold text-blue-700 dark:text-blue-300">
                                Learning Management System
                            </p>
                            <h1 className="mt-1 text-3xl font-bold">{title}</h1>
                            <p className="mt-2 text-sm text-slate-600 dark:text-slate-300">
                                {isTeacher
                                    ? 'Kelas dan mata pelajaran sesuai penugasan mengajar Anda.'
                                    : `Mata pelajaran untuk kelas ${className || 'yang belum ditentukan'}.`}
                            </p>
                        </div>
                        <nav
                            aria-label="Navigasi LMS"
                            className="flex gap-4 text-sm text-blue-700 dark:text-blue-300"
                        >
                            <Link className="underline" href={home()}>
                                Portal utama
                            </Link>
                            <Link
                                className="underline"
                                href={lms.profile.edit()}
                            >
                                Profil
                            </Link>
                        </nav>
                    </header>
                    <Form
                        {...index.form()}
                        className="grid gap-4 rounded-2xl bg-white p-5 sm:grid-cols-2 xl:grid-cols-[1fr_1fr_2fr_auto] dark:bg-slate-900"
                    >
                        {({ errors, processing }) => (
                            <>
                                <label className="grid gap-1 text-sm font-medium">
                                    Tahun ajaran
                                    <input
                                        className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                                        name="academic_year"
                                        defaultValue={filters.academic_year}
                                        pattern="\d{4}/\d{4}"
                                        placeholder="2026/2027"
                                        required
                                        aria-invalid={Boolean(
                                            errors.academic_year,
                                        )}
                                        aria-describedby={
                                            errors.academic_year
                                                ? 'year-error'
                                                : undefined
                                        }
                                    />
                                    {errors.academic_year && (
                                        <span
                                            id="year-error"
                                            role="alert"
                                            className="text-red-700 dark:text-red-300"
                                        >
                                            {errors.academic_year}
                                        </span>
                                    )}
                                </label>
                                <label className="grid gap-1 text-sm font-medium">
                                    Semester
                                    <select
                                        className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                                        name="semester"
                                        defaultValue={filters.semester}
                                        aria-invalid={Boolean(errors.semester)}
                                    >
                                        <option>Ganjil</option>
                                        <option>Genap</option>
                                    </select>
                                    {errors.semester && (
                                        <span
                                            role="alert"
                                            className="text-red-700 dark:text-red-300"
                                        >
                                            {errors.semester}
                                        </span>
                                    )}
                                </label>
                                <label className="grid gap-1 text-sm font-medium">
                                    Cari kelas atau mata pelajaran
                                    <input
                                        className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                                        name="search"
                                        type="search"
                                        maxLength={100}
                                        defaultValue={filters.search}
                                        aria-invalid={Boolean(errors.search)}
                                    />
                                    {errors.search && (
                                        <span
                                            role="alert"
                                            className="text-red-700 dark:text-red-300"
                                        >
                                            {errors.search}
                                        </span>
                                    )}
                                </label>
                                <button
                                    className="self-start rounded-lg bg-blue-700 px-5 py-3 font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 disabled:opacity-50 xl:mt-6"
                                    disabled={processing}
                                    type="submit"
                                >
                                    {processing ? 'Memuat…' : 'Tampilkan'}
                                </button>
                            </>
                        )}
                    </Form>
                    <p className="text-sm text-slate-600 dark:text-slate-300">
                        {filters.academic_year} · {filters.semester} ·{' '}
                        {assignments.total} penugasan
                    </p>
                    <section
                        aria-label={title}
                        className="grid gap-5 md:grid-cols-2 xl:grid-cols-3"
                    >
                        {assignments.data.map((assignment) => (
                            <article
                                className="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900"
                                key={assignment.id}
                            >
                                <p className="text-sm font-semibold text-blue-700 dark:text-blue-300">
                                    {assignment.className}
                                </p>
                                <h2 className="mt-2 text-xl font-bold">
                                    {assignment.subjectName}
                                </h2>
                                <p className="mt-3 text-sm text-slate-600 dark:text-slate-300">
                                    Guru: {assignment.teacherName}
                                </p>
                                {assignment.studentCount !== null && (
                                    <p className="mt-2 text-sm">
                                        {assignment.studentCount} siswa aktif
                                    </p>
                                )}
                                <nav
                                    aria-label={`Pembelajaran ${assignment.subjectName} ${assignment.className}`}
                                    className="mt-5 flex flex-wrap gap-4 border-t border-slate-200 pt-4 text-sm text-blue-700 dark:border-slate-700 dark:text-blue-300"
                                >
                                    <Link
                                        className="underline"
                                        href={
                                            isTeacher
                                                ? lms.guru.materi.index(
                                                      assignment.id,
                                                  )
                                                : lms.siswa.materi.index(
                                                      assignment.id,
                                                  )
                                        }
                                    >
                                        Materi
                                    </Link>
                                    <Link
                                        className="underline"
                                        href={
                                            isTeacher
                                                ? lms.guru.tugas.index(
                                                      assignment.id,
                                                  )
                                                : lms.siswa.tugas.index(
                                                      assignment.id,
                                                  )
                                        }
                                    >
                                        Tugas
                                    </Link>
                                </nav>
                            </article>
                        ))}
                        {assignments.data.length === 0 && (
                            <p
                                role="status"
                                className="rounded-2xl border border-dashed border-slate-300 p-8 text-center md:col-span-2 xl:col-span-3 dark:border-slate-700"
                            >
                                {!isTeacher && !className
                                    ? 'Anda belum ditempatkan di kelas. Hubungi administrator.'
                                    : 'Belum ada penugasan yang sesuai dengan kelas, periode, atau pencarian ini.'}
                            </p>
                        )}
                    </section>
                    <nav
                        aria-label="Halaman daftar kelas"
                        className="flex flex-wrap items-center justify-between gap-3 text-sm"
                    >
                        {assignments.prev_page_url ? (
                            <Link
                                className="rounded-lg border px-4 py-2 text-blue-700 dark:text-blue-300"
                                href={assignments.prev_page_url}
                            >
                                Sebelumnya
                            </Link>
                        ) : (
                            <span />
                        )}
                        <p>
                            Halaman {assignments.current_page} dari{' '}
                            {assignments.last_page}
                        </p>
                        {assignments.next_page_url ? (
                            <Link
                                className="rounded-lg border px-4 py-2 text-blue-700 dark:text-blue-300"
                                href={assignments.next_page_url}
                            >
                                Berikutnya
                            </Link>
                        ) : (
                            <span />
                        )}
                    </nav>
                </div>
            </main>
        </>
    );
}
