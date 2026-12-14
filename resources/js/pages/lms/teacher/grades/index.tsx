import { Link } from '@inertiajs/react';
import lms from '@/routes/lms';

type TeachingAssignment = {
    id: number;
    subject_name: string;
    class_name: string;
    academic_year: string;
    semester: string;
};

export default function TeacherGrades({
    assignments,
}: {
    assignments: TeachingAssignment[];
}) {
    return (
        <>
            <title>Nilai kelas saya</title>
            <main className="min-h-screen bg-slate-100 px-4 py-8 text-slate-950 sm:px-8 dark:bg-slate-950 dark:text-slate-100">
                <div className="mx-auto max-w-5xl space-y-6">
                    <header>
                        <p className="text-sm font-semibold text-blue-700 dark:text-blue-300">
                            Learning Management System
                        </p>
                        <h1 className="mt-1 text-3xl font-bold">
                            Rekap nilai kelas
                        </h1>
                        <p className="mt-2 text-slate-600 dark:text-slate-400">
                            Pilih kelas dan mata pelajaran yang Anda ampu untuk
                            mencatat nilai dan mengelola arsip modul ajar.
                        </p>
                    </header>
                    {assignments.length === 0 ? (
                        <p className="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                            Belum ada kelas atau mata pelajaran yang ditugaskan
                            kepada akun ini.
                        </p>
                    ) : (
                        <section className="grid gap-4 sm:grid-cols-2">
                            {assignments.map((assignment) => (
                                <Link
                                    className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:border-blue-500 hover:shadow-md dark:border-slate-800 dark:bg-slate-900"
                                    href={lms.teacher.grades.show.url(
                                        assignment.id,
                                    )}
                                    key={assignment.id}
                                >
                                    <h2 className="text-lg font-bold">
                                        {assignment.subject_name}
                                    </h2>
                                    <p className="mt-1 font-medium text-blue-700 dark:text-blue-300">
                                        {assignment.class_name}
                                    </p>
                                    <p className="mt-3 text-sm text-slate-500 dark:text-slate-400">
                                        {assignment.academic_year} · Semester{' '}
                                        {assignment.semester}
                                    </p>
                                    <span className="mt-5 inline-flex rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white">
                                        Buka rekap nilai
                                    </span>
                                </Link>
                            ))}
                        </section>
                    )}
                </div>
            </main>
        </>
    );
}
