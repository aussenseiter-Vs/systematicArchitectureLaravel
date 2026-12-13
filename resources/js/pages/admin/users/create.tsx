import { Link, useForm } from '@inertiajs/react';
import { type FormEvent } from 'react';
import AdminLayout from '@/components/admin-layout';
import admin from '@/routes/admin';

export default function CreateUser() {
    const form = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        is_super_admin: false,
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post(admin.users.store.url());
    }

    return (
        <AdminLayout title="Tambah Pengguna">
            <div className="mx-auto grid max-w-5xl gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(16rem,1fr)]">
                <form
                    className="grid gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 dark:border-slate-800 dark:bg-slate-900"
                    onSubmit={submit}
                >
                    <div>
                        <label
                            className="mb-2 block text-sm font-semibold"
                            htmlFor="name"
                        >
                            Nama
                        </label>
                        <input
                            autoComplete="name"
                            className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 dark:border-slate-700 dark:bg-slate-950"
                            id="name"
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                            required
                            value={form.data.name}
                        />
                        {form.errors.name && (
                            <p className="mt-1 text-sm text-red-700 dark:text-red-300">
                                {form.errors.name}
                            </p>
                        )}
                    </div>

                    <div>
                        <label
                            className="mb-2 block text-sm font-semibold"
                            htmlFor="email"
                        >
                            Email
                        </label>
                        <input
                            autoComplete="email"
                            className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 dark:border-slate-700 dark:bg-slate-950"
                            id="email"
                            onChange={(event) =>
                                form.setData('email', event.target.value)
                            }
                            required
                            type="email"
                            value={form.data.email}
                        />
                        {form.errors.email && (
                            <p className="mt-1 text-sm text-red-700 dark:text-red-300">
                                {form.errors.email}
                            </p>
                        )}
                    </div>

                    <div>
                        <label
                            className="mb-2 block text-sm font-semibold"
                            htmlFor="password"
                        >
                            Password (minimal 8 karakter)
                        </label>
                        <input
                            autoComplete="new-password"
                            className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 dark:border-slate-700 dark:bg-slate-950"
                            id="password"
                            onChange={(event) =>
                                form.setData('password', event.target.value)
                            }
                            required
                            type="password"
                            value={form.data.password}
                        />
                        {form.errors.password && (
                            <p className="mt-1 text-sm text-red-700 dark:text-red-300">
                                {form.errors.password}
                            </p>
                        )}
                    </div>

                    <div>
                        <label
                            className="mb-2 block text-sm font-semibold"
                            htmlFor="password_confirmation"
                        >
                            Konfirmasi password
                        </label>
                        <input
                            autoComplete="new-password"
                            className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 dark:border-slate-700 dark:bg-slate-950"
                            id="password_confirmation"
                            onChange={(event) =>
                                form.setData(
                                    'password_confirmation',
                                    event.target.value,
                                )
                            }
                            required
                            type="password"
                            value={form.data.password_confirmation}
                        />
                    </div>

                    <label className="flex items-start gap-3 rounded-xl border border-slate-200 p-4 dark:border-slate-800">
                        <input
                            checked={form.data.is_super_admin}
                            className="mt-1 size-4 accent-blue-700"
                            onChange={(event) =>
                                form.setData(
                                    'is_super_admin',
                                    event.target.checked,
                                )
                            }
                            type="checkbox"
                        />
                        <span>
                            <span className="block text-sm font-semibold">
                                Beri akses Super Admin
                            </span>
                            <span className="mt-1 block text-sm text-slate-600 dark:text-slate-400">
                                Super Admin dapat mengelola akun dan akses
                                lintas modul. Berikan hanya jika diperlukan.
                            </span>
                        </span>
                    </label>
                    {form.errors.is_super_admin && (
                        <p className="text-sm text-red-700 dark:text-red-300">
                            {form.errors.is_super_admin}
                        </p>
                    )}

                    <div className="flex flex-wrap gap-3">
                        <button
                            className="rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
                            disabled={form.processing}
                            type="submit"
                        >
                            {form.processing ? 'Menyimpan…' : 'Buat pengguna'}
                        </button>
                        <Link
                            className="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"
                            href={admin.users.index()}
                        >
                            Batal
                        </Link>
                    </div>
                </form>

                <aside className="h-fit rounded-2xl border border-blue-200 bg-blue-50 p-6 text-sm leading-6 text-blue-950 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-100">
                    <h2 className="font-bold">Setelah akun dibuat</h2>
                    <p className="mt-2">
                        Anda akan diarahkan untuk memilih role PKL, SPMB, dan
                        LMS. Email menjadi identitas login bersama, dan pengguna
                        diminta mengganti password saat pertama kali masuk.
                    </p>
                </aside>
            </div>
        </AdminLayout>
    );
}
