import { Form, Head, Link } from '@inertiajs/react';
import { home } from '@/routes';
import pkl from '@/routes/pkl';

type DashboardProps = {
    account: { name: string; mustChangePassword: boolean };
    roles: { code: string; name: string }[];
    canManage: boolean;
    canApprove: boolean;
    statistics: { activeAccounts: number; approvers: number } | null;
};

export default function Dashboard({
    account,
    roles,
    canManage,
    canApprove,
    statistics,
}: DashboardProps) {
    return (
        <>
            <Head title="Dashboard PKL" />
            <div className="min-h-screen bg-slate-100 text-slate-950 dark:bg-slate-950 dark:text-slate-100">
                <header className="border-b border-slate-200 bg-white px-5 py-6 dark:border-slate-800 dark:bg-slate-900">
                    <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4">
                        <div>
                            <p className="text-sm font-semibold text-blue-700 dark:text-blue-300">
                                Praktik Kerja Lapangan
                            </p>
                            <h1 className="mt-1 text-3xl font-bold">
                                Dashboard PKL
                            </h1>
                        </div>
                        <nav
                            aria-label="Navigasi PKL"
                            className="flex flex-wrap items-center gap-4 text-sm"
                        >
                            <Link
                                className="text-blue-700 underline dark:text-blue-300"
                                href={home()}
                            >
                                Portal utama
                            </Link>
                            <Link
                                className="text-blue-700 underline dark:text-blue-300"
                                href={pkl.profile.edit()}
                            >
                                Profil dan sandi
                            </Link>
                            <Form {...pkl.logout.form()}>
                                {({ processing }) => (
                                    <button
                                        type="submit"
                                        className="rounded-lg border px-4 py-2 font-semibold focus-visible:outline-2 focus-visible:outline-blue-700 disabled:opacity-50"
                                        disabled={processing}
                                    >
                                        Keluar PKL
                                    </button>
                                )}
                            </Form>
                        </nav>
                    </div>
                </header>
                <main className="mx-auto max-w-6xl space-y-6 px-5 py-8">
                    <section
                        aria-labelledby="greeting"
                        className="rounded-2xl bg-white p-6 dark:bg-slate-900"
                    >
                        <h2 id="greeting" className="text-xl font-bold">
                            Selamat datang, {account.name}
                        </h2>
                        <ul
                            aria-label="Peran PKL Anda"
                            className="mt-4 flex flex-wrap gap-2"
                        >
                            {roles.map((role) => (
                                <li
                                    key={role.code}
                                    className="rounded-full bg-blue-50 px-3 py-1 text-sm font-medium text-blue-800 dark:bg-blue-950 dark:text-blue-200"
                                >
                                    {role.name}
                                </li>
                            ))}
                        </ul>
                        {account.mustChangePassword && (
                            <p
                                role="status"
                                className="mt-4 rounded-lg border border-amber-500 p-3"
                            >
                                Sandi Anda telah direset administrator.{' '}
                                <Link
                                    className="underline"
                                    href={pkl.profile.edit()}
                                >
                                    Segera ubah sandi melalui profil.
                                </Link>
                            </p>
                        )}
                    </section>
                    {statistics && (
                        <section
                            className="grid gap-4 sm:grid-cols-2"
                            aria-label="Ringkasan akun PKL"
                        >
                            {[
                                ['Akun PKL aktif', statistics.activeAccounts],
                                [
                                    'Akun pemberi persetujuan',
                                    statistics.approvers,
                                ],
                            ].map(([label, value]) => (
                                <article
                                    className="rounded-2xl bg-white p-6 dark:bg-slate-900"
                                    key={label}
                                >
                                    <h2 className="text-sm font-medium text-slate-600 dark:text-slate-300">
                                        {label}
                                    </h2>
                                    <p className="mt-2 text-3xl font-bold">
                                        {value}
                                    </p>
                                </article>
                            ))}
                        </section>
                    )}
                    <section
                        className="grid gap-4 md:grid-cols-2"
                        aria-label="Ruang kerja sesuai peran"
                    >
                        {canManage && (
                            <article className="rounded-2xl border border-slate-300 p-6 dark:border-slate-700">
                                <h2 className="text-lg font-bold">
                                    Pengelolaan PKL
                                </h2>
                                <p className="mt-2 text-sm leading-6">
                                    Anda memiliki peran Admin PKL. Pengelolaan
                                    siswa, pembimbing, tempat, dan MoU
                                    dikembangkan pada tiket #16; data penempatan
                                    pada tiket #17.
                                </p>
                            </article>
                        )}
                        {canApprove && (
                            <article className="rounded-2xl border border-slate-300 p-6 dark:border-slate-700">
                                <h2 className="text-lg font-bold">
                                    Persetujuan penempatan
                                </h2>
                                <p className="mt-2 text-sm leading-6">
                                    Anda memiliki peran pemberi persetujuan PKL.
                                    Daftar pengajuan dan alur persetujuan
                                    berjenjang dikembangkan pada tiket #18.
                                </p>
                            </article>
                        )}
                    </section>
                    <section
                        className="rounded-2xl bg-white p-6 dark:bg-slate-900"
                        aria-labelledby="placements-heading"
                    >
                        <h2
                            id="placements-heading"
                            className="text-lg font-bold"
                        >
                            Penempatan PKL
                        </h2>
                        <p className="mt-2 text-sm text-slate-600 dark:text-slate-300">
                            Data penempatan belum tersedia pada tahap migrasi
                            ini. Tidak ada data siswa atau pengajuan pribadi
                            yang ditampilkan sebelum alur dan izin aksesnya
                            tersedia.
                        </p>
                    </section>
                </main>
            </div>
        </>
    );
}
