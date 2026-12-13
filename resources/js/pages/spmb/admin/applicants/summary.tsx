import { Link } from '@inertiajs/react';
import SpmbAdminLayout from '@/components/spmb-admin-layout';
import spmb from '@/routes/spmb';

type SummaryRow = {
    program: string;
    total: number;
    accepted: number;
    pending: number;
    rejected: number;
};

export default function ApplicantSummary({
    summary,
    totalApplicants,
    totalAccepted,
    issuedAt,
}: {
    summary: SummaryRow[];
    totalApplicants: number;
    totalAccepted: number;
    issuedAt: string;
}) {
    return (
        <SpmbAdminLayout
            title="Rekap pendaftar SPMB"
            description={`Ringkasan pendaftaran per program · ${issuedAt}`}
        >
            <div className="flex gap-3 print:hidden">
                <button
                    className="rounded-lg bg-blue-700 px-4 py-3 font-semibold text-white"
                    onClick={() => window.print()}
                    type="button"
                >
                    Cetak / simpan PDF
                </button>
                <Link
                    className="rounded-lg border border-slate-300 bg-white px-4 py-3 dark:border-slate-700 dark:bg-slate-900"
                    href={spmb.admin.applicants.index.url()}
                >
                    Kembali
                </Link>
            </div>
            <div className="grid gap-4 sm:grid-cols-2">
                <article className="rounded-2xl bg-white p-6 dark:bg-slate-900">
                    <p className="text-sm text-slate-500">Total pendaftar</p>
                    <p className="mt-2 text-3xl font-bold">{totalApplicants}</p>
                </article>
                <article className="rounded-2xl bg-white p-6 dark:bg-slate-900">
                    <p className="text-sm text-slate-500">Total diterima</p>
                    <p className="mt-2 text-3xl font-bold">{totalAccepted}</p>
                </article>
            </div>
            {summary.length === 0 ? (
                <p className="rounded-2xl bg-white p-8 text-center dark:bg-slate-900">
                    Belum ada data pendaftar untuk direkap.
                </p>
            ) : (
                <div className="overflow-x-auto rounded-2xl bg-white p-4 dark:bg-slate-900">
                    <table className="w-full min-w-[42rem] border-collapse text-left text-sm">
                        <thead>
                            <tr className="border-b border-slate-200 dark:border-slate-700">
                                <th className="p-3">Program</th>
                                <th className="p-3">Jumlah</th>
                                <th className="p-3">Diterima</th>
                                <th className="p-3">Menunggu</th>
                                <th className="p-3">Ditolak</th>
                            </tr>
                        </thead>
                        <tbody>
                            {summary.map((row) => (
                                <tr
                                    className="border-b border-slate-100 dark:border-slate-800"
                                    key={row.program}
                                >
                                    <td className="p-3">{row.program}</td>
                                    <td className="p-3">{row.total}</td>
                                    <td className="p-3">{row.accepted}</td>
                                    <td className="p-3">{row.pending}</td>
                                    <td className="p-3">{row.rejected}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
            <p className="text-sm text-slate-500">
                Gunakan fungsi cetak browser untuk menyimpan rekap ini sebagai
                PDF.
            </p>
        </SpmbAdminLayout>
    );
}
