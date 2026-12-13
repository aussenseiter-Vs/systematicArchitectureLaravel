import { Form, Link } from '@inertiajs/react';
import PklAdminLayout from '@/components/pkl-admin-layout';
import pkl from '@/routes/pkl';

type Student = {
    id: number;
    nis: string;
    name: string;
    email: string | null;
    class_name: string;
    gender: 'L' | 'P';
    phone: string | null;
    address: string | null;
    is_active: boolean;
};

type Page<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

type Props = {
    students: Page<Student>;
    classes: string[];
    filters: { search: string; class_name: string; active: string };
};

const fieldClass =
    'rounded-lg border border-slate-300 bg-white p-3 dark:border-slate-700 dark:bg-slate-950';

function StudentFields({ student }: { student?: Student }) {
    return (
        <>
            <label className="grid gap-1 text-sm">
                NIS
                <input
                    className={fieldClass}
                    defaultValue={student?.nis}
                    name="nis"
                    required
                />
            </label>
            <label className="grid gap-1 text-sm">
                Nama lengkap
                <input
                    className={fieldClass}
                    defaultValue={student?.name}
                    name="name"
                    required
                />
            </label>
            <label className="grid gap-1 text-sm">
                Email
                <input
                    className={fieldClass}
                    defaultValue={student?.email ?? ''}
                    name="email"
                    type="email"
                />
            </label>
            <label className="grid gap-1 text-sm">
                Kelas
                <input
                    className={fieldClass}
                    defaultValue={student?.class_name}
                    name="class_name"
                    required
                />
            </label>
            <label className="grid gap-1 text-sm">
                Jenis kelamin
                <select
                    className={fieldClass}
                    defaultValue={student?.gender ?? 'L'}
                    name="gender"
                    required
                >
                    <option value="L">Laki-laki</option>
                    <option value="P">Perempuan</option>
                </select>
            </label>
            <label className="grid gap-1 text-sm">
                Nomor telepon
                <input
                    className={fieldClass}
                    defaultValue={student?.phone ?? ''}
                    name="phone"
                />
            </label>
            <label className="grid gap-1 text-sm sm:col-span-2">
                Alamat
                <textarea
                    className={fieldClass}
                    defaultValue={student?.address ?? ''}
                    name="address"
                    rows={2}
                />
            </label>
            <label className="flex items-center gap-2 text-sm sm:col-span-2">
                <input name="is_active" type="hidden" value="0" />
                <input
                    defaultChecked={student?.is_active ?? true}
                    name="is_active"
                    type="checkbox"
                    value="1"
                />
                Aktif
            </label>
        </>
    );
}

export default function Students({ students, classes, filters }: Props) {
    return (
        <PklAdminLayout
            title="Data siswa PKL"
            description="Kelola data roster siswa yang digunakan bersama oleh modul sekolah."
        >
            <Form
                action={pkl.admin.students.index.url()}
                className="grid gap-3 rounded-2xl bg-white p-5 shadow-sm sm:grid-cols-[2fr_1fr_1fr_auto] dark:bg-slate-900"
                method="get"
            >
                <label className="grid gap-1 text-sm">
                    Cari nama atau NIS
                    <input
                        className={fieldClass}
                        defaultValue={filters.search}
                        name="search"
                    />
                </label>
                <label className="grid gap-1 text-sm">
                    Kelas
                    <select
                        className={fieldClass}
                        defaultValue={filters.class_name}
                        name="class_name"
                    >
                        <option value="">Semua kelas</option>
                        {classes.map((className) => (
                            <option key={className}>{className}</option>
                        ))}
                    </select>
                </label>
                <label className="grid gap-1 text-sm">
                    Status
                    <select
                        className={fieldClass}
                        defaultValue={filters.active}
                        name="active"
                    >
                        <option value="">Semua</option>
                        <option value="yes">Aktif</option>
                        <option value="no">Nonaktif</option>
                    </select>
                </label>
                <button
                    className="self-end rounded-lg bg-blue-700 px-4 py-3 font-semibold text-white"
                    type="submit"
                >
                    Cari
                </button>
            </Form>

            <Form
                {...pkl.admin.students.store.form()}
                className="grid gap-4 rounded-2xl bg-white p-5 shadow-sm sm:grid-cols-2 dark:bg-slate-900"
                resetOnSuccess
            >
                {({ errors, processing }) => (
                    <>
                        <h2 className="text-lg font-bold sm:col-span-2">
                            Tambah siswa
                        </h2>
                        <StudentFields />
                        {Object.entries(errors).map(([field, message]) => (
                            <p
                                className="text-sm text-red-700 sm:col-span-2"
                                key={field}
                            >
                                {message}
                            </p>
                        ))}
                        <button
                            className="rounded-lg bg-blue-700 px-4 py-3 font-semibold text-white disabled:opacity-50 sm:col-span-2"
                            disabled={processing}
                            type="submit"
                        >
                            {processing ? 'Menyimpan…' : 'Simpan siswa'}
                        </button>
                    </>
                )}
            </Form>

            <section className="space-y-4">
                {students.data.length === 0 ? (
                    <p className="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                        Belum ada siswa yang cocok dengan filter ini.
                    </p>
                ) : (
                    students.data.map((student) => (
                        <article
                            className="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900"
                            key={student.id}
                        >
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h2 className="font-semibold">
                                        {student.name}
                                    </h2>
                                    <p className="text-sm text-slate-500">
                                        NIS {student.nis} · {student.class_name}{' '}
                                        ·{' '}
                                        {student.is_active
                                            ? 'Aktif'
                                            : 'Nonaktif'}
                                    </p>
                                </div>
                                <Form
                                    {...pkl.admin.students.destroy.form(
                                        student.id,
                                    )}
                                    onBefore={() =>
                                        window.confirm(
                                            `Hapus data ${student.name}?`,
                                        )
                                    }
                                >
                                    <button
                                        className="text-sm text-red-700 hover:underline dark:text-red-300"
                                        type="submit"
                                    >
                                        Hapus
                                    </button>
                                </Form>
                            </div>
                            <details className="mt-4">
                                <summary className="cursor-pointer text-sm font-semibold text-blue-700 dark:text-blue-300">
                                    Ubah data
                                </summary>
                                <Form
                                    {...pkl.admin.students.update.form(
                                        student.id,
                                    )}
                                    className="mt-4 grid gap-3 sm:grid-cols-2"
                                >
                                    {({ errors, processing }) => (
                                        <>
                                            <StudentFields student={student} />
                                            {Object.entries(errors).map(
                                                ([field, message]) => (
                                                    <p
                                                        className="text-sm text-red-700 sm:col-span-2"
                                                        key={field}
                                                    >
                                                        {message}
                                                    </p>
                                                ),
                                            )}
                                            <button
                                                className="rounded-lg border border-blue-700 px-4 py-3 font-semibold text-blue-700 disabled:opacity-50 sm:col-span-2 dark:text-blue-300"
                                                disabled={processing}
                                                type="submit"
                                            >
                                                Simpan perubahan
                                            </button>
                                        </>
                                    )}
                                </Form>
                            </details>
                        </article>
                    ))
                )}
                <div className="flex items-center justify-between rounded-xl bg-white p-4 text-sm dark:bg-slate-900">
                    {students.prev_page_url ? (
                        <Link
                            className="font-semibold text-blue-700 dark:text-blue-300"
                            href={students.prev_page_url}
                        >
                            Sebelumnya
                        </Link>
                    ) : (
                        <span className="text-slate-400">Sebelumnya</span>
                    )}
                    <span>
                        Halaman {students.current_page} dari{' '}
                        {students.last_page}
                    </span>
                    {students.next_page_url ? (
                        <Link
                            className="font-semibold text-blue-700 dark:text-blue-300"
                            href={students.next_page_url}
                        >
                            Berikutnya
                        </Link>
                    ) : (
                        <span className="text-slate-400">Berikutnya</span>
                    )}
                </div>
            </section>
        </PklAdminLayout>
    );
}
