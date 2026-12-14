import { Form, Link } from '@inertiajs/react';
import PklAdminLayout from '@/components/pkl-admin-layout';
import pkl from '@/routes/pkl';

type Supervisor = {
    id: number;
    employee_number: string | null;
    name: string;
    phone: string | null;
    email: string | null;
};

type Props = {
    supervisors: {
        data: Supervisor[];
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    search: string;
};

const input =
    'rounded-lg border border-slate-300 bg-white p-3 dark:border-slate-700 dark:bg-slate-950';

function SupervisorFields({ supervisor }: { supervisor?: Supervisor }) {
    return (
        <>
            <label className="grid gap-1 text-sm">
                NIP (opsional)
                <input
                    className={input}
                    defaultValue={supervisor?.employee_number ?? ''}
                    name="employee_number"
                />
            </label>
            <label className="grid gap-1 text-sm">
                Nama lengkap
                <input
                    className={input}
                    defaultValue={supervisor?.name}
                    name="name"
                    required
                />
            </label>
            <label className="grid gap-1 text-sm">
                Email
                <input
                    className={input}
                    defaultValue={supervisor?.email ?? ''}
                    name="email"
                    type="email"
                />
            </label>
            <label className="grid gap-1 text-sm">
                Nomor telepon
                <input
                    className={input}
                    defaultValue={supervisor?.phone ?? ''}
                    name="phone"
                />
            </label>
        </>
    );
}

export default function Supervisors({ supervisors, search }: Props) {
    return (
        <PklAdminLayout
            title="Guru pembimbing"
            description="Kelola data guru pembimbing PKL."
        >
            <Form
                action={pkl.admin.supervisors.index.url()}
                className="flex flex-wrap gap-3 rounded-2xl bg-white p-5 dark:bg-slate-900"
                method="get"
            >
                <label className="grid min-w-60 flex-1 gap-1 text-sm">
                    Cari nama atau NIP
                    <input
                        className={input}
                        defaultValue={search}
                        name="search"
                    />
                </label>
                <button
                    className="self-end rounded-lg border border-blue-700 px-4 py-3 font-semibold text-blue-700 dark:text-blue-300"
                    type="submit"
                >
                    Cari
                </button>
            </Form>
            <Form
                {...pkl.admin.supervisors.store.form()}
                className="grid gap-3 rounded-2xl bg-white p-5 sm:grid-cols-2 dark:bg-slate-900"
                resetOnSuccess
            >
                {({ errors, processing }) => (
                    <>
                        <h2 className="text-lg font-bold sm:col-span-2">
                            Tambah pembimbing
                        </h2>
                        <SupervisorFields />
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
                            Simpan pembimbing
                        </button>
                    </>
                )}
            </Form>
            {supervisors.data.length === 0 ? (
                <p className="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                    Belum ada pembimbing yang cocok dengan pencarian ini.
                </p>
            ) : (
                <section className="grid gap-4 lg:grid-cols-2">
                    {supervisors.data.map((supervisor) => (
                        <article
                            className="space-y-4 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900"
                            key={supervisor.id}
                        >
                            <div className="flex justify-between gap-3">
                                <div>
                                    <h2 className="font-semibold">
                                        {supervisor.name}
                                    </h2>
                                    <p className="text-sm text-slate-500">
                                        {supervisor.employee_number ??
                                            'NIP belum diisi'}{' '}
                                        ·{' '}
                                        {supervisor.email ??
                                            'Email belum diisi'}
                                    </p>
                                </div>
                                <Form
                                    {...pkl.admin.supervisors.destroy.form(
                                        supervisor.id,
                                    )}
                                    onBefore={() =>
                                        window.confirm(
                                            `Hapus data ${supervisor.name}?`,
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
                            <details>
                                <summary className="cursor-pointer text-sm font-semibold text-blue-700 dark:text-blue-300">
                                    Ubah data
                                </summary>
                                <Form
                                    {...pkl.admin.supervisors.update.form(
                                        supervisor.id,
                                    )}
                                    className="mt-3 grid gap-3"
                                >
                                    {({ errors, processing }) => (
                                        <>
                                            <SupervisorFields
                                                supervisor={supervisor}
                                            />
                                            {Object.entries(errors).map(
                                                ([field, message]) => (
                                                    <p
                                                        className="text-sm text-red-700"
                                                        key={field}
                                                    >
                                                        {message}
                                                    </p>
                                                ),
                                            )}
                                            <button
                                                className="rounded-lg border border-blue-700 px-4 py-3 font-semibold text-blue-700 disabled:opacity-50 dark:text-blue-300"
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
                    ))}
                </section>
            )}
            <div className="flex items-center justify-between rounded-xl bg-white p-4 text-sm dark:bg-slate-900">
                {supervisors.prev_page_url ? (
                    <Link href={supervisors.prev_page_url}>Sebelumnya</Link>
                ) : (
                    <span className="text-slate-400">Sebelumnya</span>
                )}
                <span>
                    Halaman {supervisors.current_page} dari{' '}
                    {supervisors.last_page}
                </span>
                {supervisors.next_page_url ? (
                    <Link href={supervisors.next_page_url}>Berikutnya</Link>
                ) : (
                    <span className="text-slate-400">Berikutnya</span>
                )}
            </div>
        </PklAdminLayout>
    );
}
