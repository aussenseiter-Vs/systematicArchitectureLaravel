import { Head, Link, useForm } from '@inertiajs/react';
import lms from '@/routes/lms';

export default function Login() {
    const { data, setData, post, processing, errors } = useForm({
        login: '',
        password: '',
        remember: false,
    });

    return (
        <>
            <Head title="Masuk LMS" />
            <main className="flex min-h-screen items-center justify-center bg-gradient-to-br from-slate-950 via-blue-950 to-blue-800 px-5 py-12 text-slate-950">
                <div className="grid w-full max-w-5xl overflow-hidden rounded-3xl bg-white shadow-2xl md:grid-cols-2">
                    <section className="hidden flex-col justify-between bg-gradient-to-br from-blue-800 to-slate-950 p-10 text-white md:flex">
                        <div>
                            <p className="font-semibold tracking-wide">
                                SMK YADIKA SOREANG
                            </p>
                            <p className="mt-2 text-sm text-blue-200">
                                Portal Pembelajaran LMS
                            </p>
                            <h1 className="mt-16 text-3xl leading-tight font-bold">
                                Belajar, mengajar, dan bertumbuh dalam satu
                                portal.
                            </h1>
                            <p className="mt-4 leading-7 text-blue-100">
                                Akses kelas dan informasi pembelajaran dengan
                                akun sekolah Anda.
                            </p>
                            <ul className="mt-8 space-y-3 text-sm text-blue-100">
                                <li>Presensi dan jadwal pembelajaran</li>
                                <li>Materi dan tugas sekolah</li>
                                <li>Informasi kelas sesuai peran</li>
                            </ul>
                        </div>
                        <p className="text-xs text-blue-200">
                            © {new Date().getFullYear()} SMK Yadika Soreang
                        </p>
                    </section>

                    <section className="p-7 sm:p-10">
                        <Link
                            href={lms.entry.url()}
                            className="text-sm font-medium text-blue-700 hover:underline"
                        >
                            ← Kembali ke portal LMS
                        </Link>
                        <h2 className="mt-10 text-3xl font-bold">Masuk LMS</h2>
                        <p className="mt-2 text-slate-600">
                            Gunakan email atau NIS siswa dan kata sandi Anda.
                        </p>

                        {errors.login && (
                            <p
                                role="alert"
                                className="mt-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
                            >
                                {errors.login}
                            </p>
                        )}
                        {errors.password && (
                            <p
                                role="alert"
                                className="mt-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
                            >
                                {errors.password}
                            </p>
                        )}

                        <form
                            onSubmit={(event) => {
                                event.preventDefault();
                                post(lms.login.store.url());
                            }}
                            className="mt-8 space-y-5"
                        >
                            <label className="block">
                                <span className="text-sm font-semibold">
                                    Email atau NIS
                                </span>
                                <input
                                    autoComplete="username"
                                    autoFocus
                                    required
                                    value={data.login}
                                    onChange={(event) =>
                                        setData('login', event.target.value)
                                    }
                                    className="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-600 focus:ring-2 focus:ring-blue-100 focus:outline-none"
                                    placeholder="nama@sekolah.id atau NIS"
                                />
                                <span className="mt-1 block text-xs text-slate-500">
                                    Siswa dapat masuk dengan NIS.
                                </span>
                            </label>
                            <label className="block">
                                <span className="text-sm font-semibold">
                                    Kata sandi
                                </span>
                                <input
                                    type="password"
                                    autoComplete="current-password"
                                    required
                                    value={data.password}
                                    onChange={(event) =>
                                        setData('password', event.target.value)
                                    }
                                    className="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-600 focus:ring-2 focus:ring-blue-100 focus:outline-none"
                                    placeholder="Masukkan kata sandi"
                                />
                            </label>
                            <label className="flex items-center gap-2 text-sm text-slate-700">
                                <input
                                    type="checkbox"
                                    checked={data.remember}
                                    onChange={(event) =>
                                        setData(
                                            'remember',
                                            event.target.checked,
                                        )
                                    }
                                    className="size-4 rounded border-slate-300 text-blue-700 focus:ring-blue-600"
                                />
                                Ingat saya
                            </label>
                            <button
                                type="submit"
                                disabled={processing}
                                className="w-full rounded-xl bg-blue-700 px-5 py-3 font-semibold text-white transition hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 disabled:cursor-wait disabled:opacity-60"
                            >
                                {processing ? 'Memverifikasi…' : 'Masuk'}
                            </button>
                        </form>
                        <p className="mt-6 text-xs leading-5 text-slate-500">
                            Lupa kata sandi? Hubungi administrator sekolah.
                        </p>
                    </section>
                </div>
            </main>
        </>
    );
}
