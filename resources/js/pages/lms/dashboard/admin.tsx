import { Form, Head, Link } from '@inertiajs/react';
import lms from '@/routes/lms';

type Assignment = {
    id: number;
    teacher: { name: string } | null;
    subject_name: string;
    class_name: string;
    academic_year: string;
    semester: string;
};

type Props = {
    statistics: {
        students: number;
        teachers: number;
        subjects: number;
        classes: number;
        teachingAssignments: number;
        scheduledClasses: number;
    };
    recentAssignments: Assignment[];
};

const labels: Record<keyof Props['statistics'], string> = {
    students: 'Siswa aktif',
    teachers: 'Guru aktif',
    subjects: 'Mata pelajaran',
    classes: 'Kelas',
    teachingAssignments: 'Penugasan mengajar',
    scheduledClasses: 'Jadwal terpasang',
};

export default function AdminDashboard({
    statistics,
    recentAssignments,
}: Props) {
    return (
        <>
            <Head title="Dashboard Admin LMS" />
            <main className="mx-auto min-h-screen max-w-7xl space-y-8 px-5 py-10 text-slate-950 dark:text-slate-100">
                <header className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p className="text-sm font-semibold text-blue-700 dark:text-blue-300">
                            Learning Management System
                        </p>
                        <h1 className="mt-1 text-3xl font-bold">
                            Dashboard Admin LMS
                        </h1>
                        <p className="mt-2 text-slate-600 dark:text-slate-400">
                            Ringkasan data pembelajaran dan jadwal yang
                            tersedia.
                        </p>
                    </div>
                    <div className="flex gap-3">
                        <Link
                            href={lms.profile.edit.url()}
                            className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"
                        >
                            Profil
                        </Link>
                        <Form action={lms.logout.url()} method="post">
                            <button className="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white dark:bg-slate-700">
                                Keluar
                            </button>
                        </Form>
                    </div>
                </header>

                <section
                    aria-label="Statistik LMS"
                    className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
                >
                    {Object.entries(statistics).map(([key, value]) => (
                        <article
                            key={key}
                            className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
                        >
                            <p className="text-sm text-slate-600 dark:text-slate-400">
                                {labels[key as keyof Props['statistics']]}
                            </p>
                            <p className="mt-2 text-3xl font-bold">{value}</p>
                        </article>
                    ))}
                </section>

                <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div className="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                        <h2 className="font-semibold">Penugasan terbaru</h2>
                    </div>
                    {recentAssignments.length ? (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[620px] text-left text-sm">
                                <thead className="bg-slate-50 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                    <tr>
                                        <th className="px-5 py-3">Guru</th>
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
                                    {recentAssignments.map((assignment) => (
                                        <tr
                                            key={assignment.id}
                                            className="border-t border-slate-100 dark:border-slate-800"
                                        >
                                            <td className="px-5 py-3">
                                                {assignment.teacher?.name ??
                                                    '—'}
                                            </td>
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
                            Belum ada penugasan mengajar.
                        </p>
                    )}
                </section>
            </main>
        </>
    );
}
