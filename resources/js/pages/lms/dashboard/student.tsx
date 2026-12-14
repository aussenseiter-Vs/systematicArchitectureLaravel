import { Form, Head, Link } from '@inertiajs/react';
import lms from '@/routes/lms';

type Assignment = {
    id: number;
    subject_name: string;
    class_name: string;
    academic_year: string;
    semester: string;
    teacher: { name: string } | null;
};

type Props = {
    student: { name: string; nis: string; className: string | null } | null;
    statistics: { subjects: number };
    assignments: Assignment[];
};

export default function StudentDashboard({
    student,
    statistics,
    assignments,
}: Props) {
    return (
        <>
            <Head title="Dashboard Siswa LMS" />
            <main className="mx-auto min-h-screen max-w-7xl space-y-8 px-5 py-10 text-slate-950 dark:text-slate-100">
                <header className="flex flex-wrap items-center justify-between gap-4 rounded-3xl bg-gradient-to-r from-slate-900 to-blue-800 p-7 text-white">
                    <div>
                        <p className="text-sm text-blue-200">Portal Siswa</p>
                        <h1 className="mt-2 text-3xl font-bold">
                            Halo, {student?.name ?? 'Siswa'}
                        </h1>
                        <p className="mt-2 text-blue-100">
                            Informasi kelas dan mata pelajaran Anda.
                        </p>
                    </div>
                    <div className="flex gap-3">
                        <Link
                            href={lms.profile.edit.url()}
                            className="rounded-lg bg-white/15 px-4 py-2 text-sm font-semibold hover:bg-white/25"
                        >
                            Profil
                        </Link>
                        <Form action={lms.logout.url()} method="post">
                            <button className="rounded-lg bg-white px-4 py-2 text-sm font-semibold text-blue-900">
                                Keluar
                            </button>
                        </Form>
                    </div>
                    {student && (
                        <div className="w-full border-t border-white/20 pt-4 text-sm text-blue-100">
                            NIS: {student.nis}
                            {student.className &&
                                ` · Kelas ${student.className}`}
                        </div>
                    )}
                </header>

                <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <p className="text-sm text-slate-500">
                        Mata pelajaran aktif
                    </p>
                    <p className="mt-2 text-3xl font-bold">
                        {statistics.subjects}
                    </p>
                </section>

                <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                    <h2 className="border-b border-slate-200 px-5 py-4 font-semibold dark:border-slate-800">
                        Mata pelajaran kelas Anda
                    </h2>
                    {assignments.length ? (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[540px] text-left text-sm">
                                <thead className="bg-slate-50 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                    <tr>
                                        <th className="px-5 py-3">
                                            Mata pelajaran
                                        </th>
                                        <th className="px-5 py-3">Guru</th>
                                        <th className="px-5 py-3">
                                            Tahun ajaran
                                        </th>
                                        <th className="px-5 py-3">Semester</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {assignments.map((assignment) => (
                                        <tr
                                            key={assignment.id}
                                            className="border-t border-slate-100 dark:border-slate-800"
                                        >
                                            <td className="px-5 py-3">
                                                {assignment.subject_name}
                                            </td>
                                            <td className="px-5 py-3">
                                                {assignment.teacher?.name ??
                                                    '—'}
                                            </td>
                                            <td className="px-5 py-3">
                                                {assignment.academic_year}
                                            </td>
                                            <td className="px-5 py-3">
                                                {assignment.semester}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <p className="px-5 py-10 text-center text-sm text-slate-500">
                            {student
                                ? 'Belum ada mata pelajaran yang tercatat untuk kelas Anda.'
                                : 'Akun ini belum terhubung dengan data siswa. Hubungi administrator LMS.'}
                        </p>
                    )}
                </section>
            </main>
        </>
    );
}
