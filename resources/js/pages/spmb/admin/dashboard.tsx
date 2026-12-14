import { Form, Head, Link } from '@inertiajs/react';
import spmb from '@/routes/spmb';

type Statistics = {
    totalApplicants: number;
    acceptedApplicants: number;
    pendingApplicants: number;
    rejectedApplicants: number;
};

type ProgramSummary = {
    program: string;
    applicants: number;
    accepted: number;
    pending: number;
};

export default function SpmbDashboard({
    statistics,
    programSummary,
}: {
    statistics: Statistics;
    programSummary: ProgramSummary[];
}) {
    const cards = [
        { label: 'Total pendaftar', value: statistics.totalApplicants },
        {
            label: 'Diterima',
            value: statistics.acceptedApplicants,
            tone: 'text-emerald-700 dark:text-emerald-300',
        },
        {
            label: 'Menunggu',
            value: statistics.pendingApplicants,
            tone: 'text-amber-700 dark:text-amber-300',
        },
        {
            label: 'Ditolak',
            value: statistics.rejectedApplicants,
            tone: 'text-red-700 dark:text-red-300',
        },
    ];

    return (
        <>
            <Head title="Dashboard SPMB" />
            <div className="min-h-screen bg-slate-100 text-slate-950 dark:bg-slate-950 dark:text-slate-100">
                <header className="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                    <div className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-5 py-5 sm:px-8">
                        <div>
                            <p className="text-sm font-semibold tracking-wide text-blue-700 uppercase dark:text-blue-300">
                                Portal SPMB
                            </p>
                            <h1 className="mt-1 text-2xl font-bold sm:text-3xl">
                                Dashboard Admin
                            </h1>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Link
                                className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"
                                href={spmb.profile.edit.url()}
                            >
                                Profil akun
                            </Link>
                            <Form action={spmb.logout.url()} method="post">
                                <button
                                    className="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700 dark:bg-slate-100 dark:text-slate-950"
                                    type="submit"
                                >
                                    Keluar
                                </button>
                            </Form>
                        </div>
                    </div>
                </header>

                <main className="mx-auto max-w-7xl space-y-8 px-5 py-8 sm:px-8">
                    <section aria-label="Statistik pendaftar">
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            {cards.map((card) => (
                                <article
                                    className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900"
                                    key={card.label}
                                >
                                    <p className="text-sm text-slate-500 dark:text-slate-400">
                                        {card.label}
                                    </p>
                                    <p
                                        className={`mt-3 text-3xl font-bold ${card.tone ?? ''}`}
                                    >
                                        {card.value}
                                    </p>
                                </article>
                            ))}
                        </div>
                    </section>

                    <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div className="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                            <h2 className="text-lg font-bold">
                                Rekap per program pilihan
                            </h2>
                            <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">
                                Ringkasan status pendaftaran calon siswa.
                            </p>
                        </div>
                        {programSummary.length === 0 ? (
                            <p className="p-8 text-center text-slate-600 dark:text-slate-400">
                                Belum ada pendaftar. Data akan muncul setelah
                                calon siswa mengirim formulir SPMB.
                            </p>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[36rem] text-left text-sm">
                                    <thead className="bg-slate-50 text-slate-600 dark:bg-slate-950 dark:text-slate-400">
                                        <tr>
                                            <th className="px-5 py-3">
                                                Program
                                            </th>
                                            <th className="px-5 py-3">
                                                Pendaftar
                                            </th>
                                            <th className="px-5 py-3">
                                                Diterima
                                            </th>
                                            <th className="px-5 py-3">
                                                Menunggu
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {programSummary.map((program) => (
                                            <tr
                                                className="border-t border-slate-100 dark:border-slate-800"
                                                key={program.program}
                                            >
                                                <td className="px-5 py-4 font-medium">
                                                    {program.program}
                                                </td>
                                                <td className="px-5 py-4">
                                                    {program.applicants}
                                                </td>
                                                <td className="px-5 py-4">
                                                    {program.accepted}
                                                </td>
                                                <td className="px-5 py-4">
                                                    {program.pending}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </section>
                </main>
            </div>
        </>
    );
}
