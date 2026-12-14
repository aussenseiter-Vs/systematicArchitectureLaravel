import { Form, Head, Link } from '@inertiajs/react';
import { home } from '@/routes';
import spmb from '@/routes/spmb';

export default function SpmbAdminLogin() {
    return (
        <>
            <Head title="Login Admin SPMB" />
            <main className="flex min-h-screen items-center justify-center bg-gradient-to-br from-slate-950 via-blue-950 to-blue-800 px-4 py-10 text-slate-950">
                <section className="w-full max-w-md rounded-3xl bg-white p-7 shadow-2xl sm:p-9 dark:bg-slate-900 dark:text-slate-100">
                    <Link
                        className="text-sm font-medium text-blue-700 dark:text-blue-300"
                        href={home()}
                    >
                        ← Portal utama
                    </Link>
                    <div className="mt-8">
                        <p className="text-sm font-semibold tracking-wide text-blue-700 uppercase dark:text-blue-300">
                            SMK Yadika Soreang
                        </p>
                        <h1 className="mt-2 text-3xl font-bold">
                            Login Admin SPMB
                        </h1>
                        <p className="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-400">
                            Masuk dengan akun administrator penerimaan murid.
                        </p>
                    </div>

                    <Form
                        action={spmb.login.store.url()}
                        className="mt-8 grid gap-5"
                    >
                        {({ errors, processing }) => (
                            <>
                                {errors.email && (
                                    <p
                                        className="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-900 dark:border-red-900 dark:bg-red-950 dark:text-red-200"
                                        role="alert"
                                    >
                                        {errors.email}
                                    </p>
                                )}
                                <label className="grid gap-2 text-sm font-semibold">
                                    Email
                                    <input
                                        autoComplete="username"
                                        autoFocus
                                        className="rounded-lg border border-slate-300 bg-white px-3 py-3 font-normal focus-visible:outline-2 focus-visible:outline-blue-700 dark:border-slate-700 dark:bg-slate-950"
                                        name="email"
                                        required
                                        type="email"
                                    />
                                </label>
                                {errors.password && (
                                    <p className="text-sm text-red-700">
                                        {errors.password}
                                    </p>
                                )}
                                <label className="grid gap-2 text-sm font-semibold">
                                    Password
                                    <input
                                        autoComplete="current-password"
                                        className="rounded-lg border border-slate-300 bg-white px-3 py-3 font-normal focus-visible:outline-2 focus-visible:outline-blue-700 dark:border-slate-700 dark:bg-slate-950"
                                        name="password"
                                        required
                                        type="password"
                                    />
                                </label>
                                <label className="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                                    <input
                                        className="size-4 accent-blue-700"
                                        name="remember"
                                        type="checkbox"
                                        value="1"
                                    />
                                    Ingat saya
                                </label>
                                <button
                                    className="rounded-lg bg-blue-700 px-4 py-3 font-semibold text-white hover:bg-blue-800 disabled:cursor-wait disabled:opacity-60"
                                    disabled={processing}
                                    type="submit"
                                >
                                    {processing ? 'Memproses…' : 'Masuk'}
                                </button>
                            </>
                        )}
                    </Form>

                    <Link
                        className="mt-6 inline-block text-sm text-slate-600 underline-offset-4 hover:underline dark:text-slate-400"
                        href={spmb.entry()}
                    >
                        Kembali ke halaman SPMB
                    </Link>
                </section>
            </main>
        </>
    );
}
