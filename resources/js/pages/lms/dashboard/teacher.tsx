import { Form, Head, Link } from '@inertiajs/react';
import lms from '@/routes/lms';

type Assignment = {
    id: number;
    subject_name: string;
    class_name: string;
    academic_year: string;
    semester: string;
};

type Props = {
    teacher: { name: string };
    statistics: { classes: number; students: number; subjects: number };
    assignments: Assignment[];
};

export default function TeacherDashboard({
    teacher,
    statistics,
    assignments,
}: Props) {
    return (
        <>
            <Head title="Dashboard Guru LMS" />
            <main className="mx-auto min-h-screen max-w-7xl space-y-8 px-5 py-10 text-slate-950 dark:text-slate-100">
                <header className="flex flex-wrap items-center justify-between gap-4 rounded-3xl bg-gradient-to-r from-blue-800 to-slate-950 p-7 text-white">
                    <div>
                        <p className="text-sm text-blue-200">
                            Portal Pembelajaran
                        </p>
                        <h1 className="mt-2 text-3xl font-bold">
                            Halo, {teacher.name}
                        </h1>
                        <p className="mt-2 text-blue-100">
                            Berikut ringkasan kelas dan mata pelajaran yang Anda
                            ampu.
                        </p>
                    </div>
                    <ProfileActions />
                </header>

                <section className="grid gap-4 sm:grid-cols-3">
                    {[
                        ['Kelas diampu', statistics.classes],
                        ['Siswa di kelas', statistics.students],
                        ['Mata pelajaran', statistics.subjects],
                    ].map(([label, value]) => (
                        <article
                            key={label}
                            className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
                        >
                            <p className="text-sm text-slate-500">{label}</p>
                            <p className="mt-2 text-3xl font-bold">{value}</p>
                        </article>
                    ))}
                </section>

                <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                    <h2 className="border-b border-slate-200 px-5 py-4 font-semibold dark:border-slate-800">
                        Kelas dan mata pelajaran yang diampu
                    </h2>
                    {assignments.length ? (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[540px] text-left text-sm">
                                <thead className="bg-slate-50 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                    <tr>
                                        <th className="px-5 py-3">
                                            Mata pelajaran
                                        </th>
                                        <th className="px-5 py-3">Kelas</th>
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
                                                {assignment.class_name}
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
                            Belum ada kelas yang ditugaskan kepada Anda.
                        </p>
                    )}
                </section>
            </main>
        </>
    );
}

function ProfileActions() {
    return (
        <div className="flex gap-3">
            <Link
                href={lms.profile.edit.url()}
                className="rounded-lg bg-white/15 px-4 py-2 text-sm font-semibold hover:bg-white/25"
            >
                Profil
            </Link>
            <Link
                href={lms.teacher.grades.index.url()}
                className="rounded-lg bg-white/15 px-4 py-2 text-sm font-semibold hover:bg-white/25"
            >
                Rekap nilai
            </Link>
            <Form action={lms.logout.url()} method="post">
                <button className="rounded-lg bg-white px-4 py-2 text-sm font-semibold text-blue-900">
                    Keluar
                </button>
            </Form>
        </div>
    );
}
