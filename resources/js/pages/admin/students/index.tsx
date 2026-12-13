import { Form, Head, Link } from '@inertiajs/react';
import admin from '@/routes/admin';

type Student = {
    id: number;
    nis: string;
    name: string;
    email: string | null;
    class_name: string | null;
    is_active: boolean;
};

type StudentPage = {
    data: Student[];
    current_page: number;
    last_page: number;
};

type Props = {
    students: StudentPage;
};

export default function Students({ students }: Props) {
    return (
        <>
            <Head title="Data Siswa" />
            <main className="min-h-screen bg-slate-100 px-5 py-8 text-slate-950 sm:px-8 dark:bg-slate-950 dark:text-slate-100">
                <div className="mx-auto max-w-7xl space-y-8">
                    <header className="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <Link
                                className="text-sm text-blue-700 dark:text-blue-300"
                                href={admin.dashboard.url()}
                            >
                                ← Dashboard
                            </Link>
                            <h1 className="mt-2 text-3xl font-bold">
                                Data siswa
                            </h1>
                            <p className="mt-2 text-slate-600 dark:text-slate-400">
                                Kelola data, akun, dan impor siswa secara
                                terpusat.
                            </p>
                        </div>
                        <a
                            className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold hover:bg-white dark:border-slate-700 dark:hover:bg-slate-900"
                            href={admin.students.template.url()}
                        >
                            Unduh template CSV
                        </a>
                    </header>

                    <section className="grid gap-6 lg:grid-cols-[1fr_1fr]">
                        <Form
                            {...admin.students.store.form()}
                            className="grid gap-4 rounded-2xl bg-white p-6 shadow-sm dark:bg-slate-900"
                            resetOnSuccess
                        >
                            {({ processing, errors }) => (
                                <>
                                    <h2 className="text-lg font-bold">
                                        Tambah siswa
                                    </h2>
                                    <input
                                        className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                                        name="nis"
                                        placeholder="NIS"
                                        required
                                    />
                                    <input
                                        className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                                        name="name"
                                        placeholder="Nama lengkap"
                                        required
                                    />
                                    <input
                                        className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                                        name="email"
                                        placeholder="Email (opsional)"
                                        type="email"
                                    />
                                    <input
                                        className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                                        name="class_name"
                                        placeholder="Kelas"
                                    />
                                    {errors.nis && (
                                        <p className="text-sm text-red-600">
                                            {errors.nis}
                                        </p>
                                    )}
                                    <button
                                        className="rounded-lg bg-blue-700 px-4 py-3 font-semibold text-white disabled:opacity-50"
                                        disabled={processing}
                                        type="submit"
                                    >
                                        {processing
                                            ? 'Menyimpan...'
                                            : 'Simpan siswa'}
                                    </button>
                                </>
                            )}
                        </Form>

                        <Form
                            {...admin.students.import.form()}
                            className="grid content-start gap-4 rounded-2xl bg-white p-6 shadow-sm dark:bg-slate-900"
                        >
                            <h2 className="text-lg font-bold">Impor CSV</h2>
                            <p className="text-sm text-slate-600 dark:text-slate-400">
                                Gunakan kolom `nis`, `name`, `email`,
                                `class_name`, dan `is_active`.
                            </p>
                            <input
                                className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                                name="file"
                                type="file"
                                accept=".csv,.txt"
                                required
                            />
                            <button
                                className="rounded-lg border border-blue-700 px-4 py-3 font-semibold text-blue-700 hover:bg-blue-50 dark:text-blue-300"
                                type="submit"
                            >
                                Impor data
                            </button>
                        </Form>
                    </section>

                    <section className="overflow-x-auto rounded-2xl bg-white shadow-sm dark:bg-slate-900">
                        <table className="w-full min-w-[700px] text-left text-sm">
                            <caption className="p-6 text-left text-lg font-bold">
                                Daftar siswa
                            </caption>
                            <thead className="border-y bg-slate-50 dark:border-slate-800 dark:bg-slate-950">
                                <tr>
                                    <th className="px-6 py-3">NIS</th>
                                    <th className="px-6 py-3">Nama</th>
                                    <th className="px-6 py-3">Kelas</th>
                                    <th className="px-6 py-3">Status</th>
                                    <th className="px-6 py-3">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y dark:divide-slate-800">
                                {students.data.map((student) => (
                                    <tr key={student.id}>
                                        <td className="px-6 py-4">
                                            {student.nis}
                                        </td>
                                        <td className="px-6 py-4">
                                            <p className="font-semibold">
                                                {student.name}
                                            </p>
                                            <p className="text-slate-500">
                                                {student.email ?? '—'}
                                            </p>
                                        </td>
                                        <td className="px-6 py-4">
                                            {student.class_name ?? '—'}
                                        </td>
                                        <td className="px-6 py-4">
                                            {student.is_active
                                                ? 'Aktif'
                                                : 'Nonaktif'}
                                        </td>
                                        <td className="flex gap-3 px-6 py-4">
                                            <Form
                                                {...admin.students.resetPassword.form(
                                                    student.id,
                                                )}
                                            >
                                                <button
                                                    className="text-blue-700 hover:underline dark:text-blue-300"
                                                    type="submit"
                                                >
                                                    Reset sandi
                                                </button>
                                            </Form>
                                            <Form
                                                {...admin.students.destroy.form(
                                                    student.id,
                                                )}
                                            >
                                                <button
                                                    className="text-red-700 hover:underline dark:text-red-300"
                                                    type="submit"
                                                >
                                                    Hapus
                                                </button>
                                            </Form>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                        {students.data.length === 0 && (
                            <p className="p-6 text-slate-600 dark:text-slate-400">
                                Belum ada data siswa.
                            </p>
                        )}
                    </section>
                </div>
            </main>
        </>
    );
}
