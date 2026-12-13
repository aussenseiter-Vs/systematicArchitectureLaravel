import { Form, Head, Link } from '@inertiajs/react';
import admin from '@/routes/admin';

type Assignment = {
    id: number;
    subject_name: string;
    class_name: string;
    academic_year: string;
    semester: string;
};
type Homeroom = {
    id: number;
    class_name: string;
    academic_year: string;
    semester: string;
};
type Teacher = {
    id: number;
    name: string;
    email: string;
    is_active: boolean;
    teaching_assignments: Assignment[];
    homeroom_assignments: Homeroom[];
};

export default function Teachers({ teachers }: { teachers: Teacher[] }) {
    return (
        <>
            <Head title="Data Guru" />
            <main className="min-h-screen bg-slate-100 px-5 py-8 text-slate-950 sm:px-8 dark:bg-slate-950 dark:text-slate-100">
                <div className="mx-auto max-w-7xl space-y-8">
                    <header>
                        <Link
                            className="text-sm text-blue-700 dark:text-blue-300"
                            href={admin.dashboard.url()}
                        >
                            ← Dashboard
                        </Link>
                        <h1 className="mt-2 text-3xl font-bold">
                            Guru dan penugasan
                        </h1>
                        <p className="mt-2 text-slate-600 dark:text-slate-400">
                            Kelola akun guru, mapel, kelas, dan wali kelas.
                        </p>
                    </header>
                    <Form
                        {...admin.teachers.store.form()}
                        className="grid gap-3 rounded-2xl bg-white p-6 shadow-sm sm:grid-cols-[1fr_1fr_auto] dark:bg-slate-900"
                    >
                        <input
                            className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                            name="name"
                            placeholder="Nama guru"
                            required
                        />
                        <input
                            className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                            name="email"
                            placeholder="Email (opsional)"
                            type="email"
                        />
                        <button
                            className="rounded-lg bg-blue-700 px-5 py-3 font-semibold text-white"
                            type="submit"
                        >
                            Tambah guru
                        </button>
                    </Form>
                    <section className="grid gap-6 md:grid-cols-2">
                        {teachers.map((teacher) => (
                            <article
                                className="rounded-2xl bg-white p-6 shadow-sm dark:bg-slate-900"
                                key={teacher.id}
                            >
                                <div className="flex items-start justify-between gap-4">
                                    <div>
                                        <h2 className="font-bold">
                                            {teacher.name}
                                        </h2>
                                        <p className="text-sm text-slate-500">
                                            {teacher.email}
                                        </p>
                                    </div>
                                    <Form
                                        {...admin.teachers.destroy.form(
                                            teacher.id,
                                        )}
                                    >
                                        <button
                                            className="text-sm text-red-700 hover:underline"
                                            type="submit"
                                        >
                                            Hapus
                                        </button>
                                    </Form>
                                </div>
                                <h3 className="mt-5 text-sm font-semibold">
                                    Penugasan mengajar
                                </h3>
                                <ul className="mt-2 grid gap-2 text-sm">
                                    {teacher.teaching_assignments.map(
                                        (assignment) => (
                                            <li
                                                className="flex justify-between gap-2 rounded-lg bg-slate-50 p-2 dark:bg-slate-950"
                                                key={assignment.id}
                                            >
                                                {assignment.subject_name} ·{' '}
                                                {assignment.class_name} (
                                                {assignment.semester})
                                                <Form
                                                    {...admin.teachingAssignments.destroy.form(
                                                        assignment.id,
                                                    )}
                                                >
                                                    <button type="submit">
                                                        ×
                                                    </button>
                                                </Form>
                                            </li>
                                        ),
                                    )}
                                </ul>
                                <Form
                                    {...admin.teachers.assign.form(teacher.id)}
                                    className="mt-3 grid gap-2 sm:grid-cols-2"
                                >
                                    <input
                                        className="rounded border p-2 dark:border-slate-700 dark:bg-slate-950"
                                        name="subject_name"
                                        placeholder="Mata pelajaran"
                                        required
                                    />
                                    <input
                                        className="rounded border p-2 dark:border-slate-700 dark:bg-slate-950"
                                        name="class_name"
                                        placeholder="Kelas"
                                        required
                                    />
                                    <input
                                        className="rounded border p-2 dark:border-slate-700 dark:bg-slate-950"
                                        name="academic_year"
                                        placeholder="2026/2027"
                                        required
                                    />
                                    <select
                                        className="rounded border p-2 dark:border-slate-700 dark:bg-slate-950"
                                        name="semester"
                                        defaultValue="Ganjil"
                                    >
                                        <option>Ganjil</option>
                                        <option>Genap</option>
                                    </select>
                                    <button
                                        className="rounded border border-blue-700 p-2 text-sm font-semibold text-blue-700 sm:col-span-2"
                                        type="submit"
                                    >
                                        Tambah penugasan
                                    </button>
                                </Form>
                                <Form
                                    {...admin.teachers.homeroom.form(
                                        teacher.id,
                                    )}
                                    className="mt-4 grid gap-2 sm:grid-cols-3"
                                >
                                    <input
                                        className="rounded border p-2 dark:border-slate-700 dark:bg-slate-950"
                                        name="class_name"
                                        placeholder="Kelas wali"
                                        required
                                    />
                                    <input
                                        className="rounded border p-2 dark:border-slate-700 dark:bg-slate-950"
                                        name="academic_year"
                                        placeholder="2026/2027"
                                        required
                                    />
                                    <button
                                        className="rounded bg-emerald-700 p-2 text-sm font-semibold text-white"
                                        type="submit"
                                    >
                                        Atur wali kelas
                                    </button>
                                </Form>
                            </article>
                        ))}
                    </section>
                    {teachers.length === 0 && (
                        <p className="rounded-2xl bg-white p-6 text-slate-600 dark:bg-slate-900 dark:text-slate-400">
                            Belum ada guru.
                        </p>
                    )}
                </div>
            </main>
        </>
    );
}
