import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { home } from '@/routes';
import pkl from '@/routes/pkl';

export default function Login() {
    const form = useForm({ email: '', password: '' });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post(pkl.login.process.url(), {
            onFinish: () => form.reset('password'),
        });
    }

    return (
        <>
            <Head title="Masuk PKL" />
            <main className="flex min-h-screen items-center justify-center bg-slate-100 px-5 py-12 text-slate-950 dark:bg-slate-950 dark:text-slate-100">
                <section className="w-full max-w-md rounded-2xl bg-white p-6 shadow-sm sm:p-8 dark:bg-slate-900">
                    <p className="text-sm font-semibold text-blue-700 dark:text-blue-300">
                        Praktik Kerja Lapangan
                    </p>
                    <h1 className="mt-2 text-3xl font-bold">Masuk PKL</h1>
                    <p className="mt-3 text-sm text-slate-600 dark:text-slate-300">
                        Gunakan akun aktif yang telah diberi akses PKL oleh
                        administrator.
                    </p>
                    <form className="mt-6 space-y-5" onSubmit={submit}>
                        <div>
                            <label
                                className="mb-2 block font-medium"
                                htmlFor="email"
                            >
                                Email
                            </label>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                autoComplete="username"
                                maxLength={255}
                                autoFocus
                                required
                                value={form.data.email}
                                onChange={(event) =>
                                    form.setData('email', event.target.value)
                                }
                                aria-invalid={Boolean(form.errors.email)}
                                aria-describedby={
                                    form.errors.email
                                        ? 'email-error'
                                        : undefined
                                }
                                className="w-full rounded-lg border p-3 focus-visible:outline-2 focus-visible:outline-blue-700 dark:border-slate-700 dark:bg-slate-950"
                            />
                            {form.errors.email && (
                                <p
                                    id="email-error"
                                    role="alert"
                                    className="mt-2 text-sm text-red-700 dark:text-red-300"
                                >
                                    {form.errors.email}
                                </p>
                            )}
                        </div>
                        <div>
                            <label
                                className="mb-2 block font-medium"
                                htmlFor="password"
                            >
                                Sandi
                            </label>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                autoComplete="current-password"
                                maxLength={1024}
                                required
                                value={form.data.password}
                                onChange={(event) =>
                                    form.setData('password', event.target.value)
                                }
                                aria-invalid={Boolean(form.errors.password)}
                                aria-describedby={
                                    form.errors.password
                                        ? 'password-error'
                                        : undefined
                                }
                                className="w-full rounded-lg border p-3 focus-visible:outline-2 focus-visible:outline-blue-700 dark:border-slate-700 dark:bg-slate-950"
                            />
                            {form.errors.password && (
                                <p
                                    id="password-error"
                                    role="alert"
                                    className="mt-2 text-sm text-red-700 dark:text-red-300"
                                >
                                    {form.errors.password}
                                </p>
                            )}
                        </div>
                        <button
                            className="w-full rounded-lg bg-blue-700 px-5 py-3 font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 disabled:opacity-50"
                            disabled={form.processing}
                            type="submit"
                        >
                            {form.processing ? 'Memeriksa akun…' : 'Masuk'}
                        </button>
                    </form>
                    <Link
                        className="mt-6 inline-block text-sm text-blue-700 underline dark:text-blue-300"
                        href={home()}
                    >
                        Kembali ke portal
                    </Link>
                </section>
            </main>
        </>
    );
}
