import { Form, Link } from '@inertiajs/react';
import SpmbAdminLayout from '@/components/spmb-admin-layout';
import spmb from '@/routes/spmb';

type Applicant = {
    id: number;
    application_number: string;
    applicant_name: string;
    intended_program: string;
    payment_amount: string;
    status: 'pending' | 'accepted' | 'rejected';
    is_paid: boolean;
};

type Props = {
    applicants: {
        data: Applicant[];
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    programs: string[];
    filters: {
        search: string;
        status: string;
        paid: string;
        program: string;
    };
};

const input =
    'rounded-lg border border-slate-300 bg-white p-3 dark:border-slate-700 dark:bg-slate-950';

const statusNames: Record<Applicant['status'], string> = {
    pending: 'Menunggu',
    accepted: 'Diterima',
    rejected: 'Ditolak',
};

function rupiah(amount: string): string {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(amount));
}

export default function Applicants({ applicants, programs, filters }: Props) {
    return (
        <SpmbAdminLayout
            title="Pendaftar SPMB"
            description="Kelola data calon siswa, status penerimaan, dan pembayaran administrasi."
        >
            <div className="flex flex-wrap gap-3">
                <Link
                    className="rounded-lg bg-blue-700 px-4 py-3 font-semibold text-white"
                    href={spmb.admin.applicants.create.url()}
                >
                    Tambah pendaftar
                </Link>
                <a
                    className="rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm font-semibold dark:border-slate-700 dark:bg-slate-900"
                    href={spmb.admin.applicants.export.excel.url()}
                >
                    Ekspor Excel
                </a>
                <Link
                    className="rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm font-semibold dark:border-slate-700 dark:bg-slate-900"
                    href={spmb.admin.applicants.export.pdf.url()}
                >
                    Rekap PDF
                </Link>
            </div>

            <Form
                action={spmb.admin.applicants.index.url()}
                className="grid gap-3 rounded-2xl bg-white p-5 sm:grid-cols-2 lg:grid-cols-5 dark:bg-slate-900"
                method="get"
            >
                <label className="grid gap-1 text-sm lg:col-span-2">
                    Cari nama, nomor pendaftaran, atau HP
                    <input
                        className={input}
                        defaultValue={filters.search}
                        name="search"
                    />
                </label>
                <label className="grid gap-1 text-sm">
                    Program
                    <select
                        className={input}
                        defaultValue={filters.program}
                        name="program"
                    >
                        <option value="">Semua program</option>
                        {programs.map((program) => (
                            <option key={program}>{program}</option>
                        ))}
                    </select>
                </label>
                <label className="grid gap-1 text-sm">
                    Status
                    <select
                        className={input}
                        defaultValue={filters.status}
                        name="status"
                    >
                        <option value="">Semua</option>
                        <option value="pending">Menunggu</option>
                        <option value="accepted">Diterima</option>
                        <option value="rejected">Ditolak</option>
                    </select>
                </label>
                <label className="grid gap-1 text-sm">
                    Pembayaran
                    <select
                        className={input}
                        defaultValue={filters.paid}
                        name="paid"
                    >
                        <option value="">Semua</option>
                        <option value="yes">Lunas</option>
                        <option value="no">Belum lunas</option>
                    </select>
                </label>
                <button
                    className="rounded-lg border border-blue-700 px-4 py-3 font-semibold text-blue-700 lg:col-start-5 dark:text-blue-300"
                    type="submit"
                >
                    Terapkan filter
                </button>
            </Form>

            {applicants.data.length === 0 ? (
                <p className="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                    Belum ada pendaftar yang cocok dengan filter ini.
                </p>
            ) : (
                <section className="space-y-3">
                    {applicants.data.map((applicant) => (
                        <article
                            className="space-y-4 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900"
                            key={applicant.id}
                        >
                            <header className="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <Link
                                        className="font-semibold text-blue-700 hover:underline dark:text-blue-300"
                                        href={spmb.admin.applicants.show.url(
                                            applicant.id,
                                        )}
                                    >
                                        {applicant.applicant_name}
                                    </Link>
                                    <p className="text-sm text-slate-500">
                                        {applicant.application_number} ·{' '}
                                        {applicant.intended_program}
                                    </p>
                                    <p className="mt-1 text-sm">
                                        {rupiah(applicant.payment_amount)} ·{' '}
                                        {applicant.is_paid
                                            ? 'Lunas'
                                            : 'Belum lunas'}
                                    </p>
                                </div>
                                <div className="flex items-center gap-2">
                                    <span
                                        className={`rounded-full px-3 py-1 text-sm font-medium ${
                                            applicant.status === 'accepted'
                                                ? 'bg-emerald-100 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200'
                                                : applicant.status ===
                                                    'rejected'
                                                  ? 'bg-red-100 text-red-900 dark:bg-red-950 dark:text-red-200'
                                                  : 'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200'
                                        }`}
                                    >
                                        {statusNames[applicant.status]}
                                    </span>
                                    <Link
                                        className="text-sm font-medium text-slate-700 hover:underline dark:text-slate-300"
                                        href={spmb.admin.applicants.edit.url(
                                            applicant.id,
                                        )}
                                    >
                                        Ubah
                                    </Link>
                                </div>
                            </header>

                            <details className="border-t border-slate-200 pt-3 dark:border-slate-700">
                                <summary className="cursor-pointer text-sm font-semibold">
                                    Kelola pembayaran
                                </summary>
                                <div className="mt-3 grid gap-4 sm:grid-cols-2">
                                    <Form
                                        {...spmb.admin.applicants.payment.form(
                                            applicant.id,
                                        )}
                                        className="space-y-2"
                                    >
                                        {({ errors, processing }) => (
                                            <>
                                                <label className="grid gap-1 text-sm">
                                                    Nominal pembayaran (Rp)
                                                    <input
                                                        className={input}
                                                        defaultValue={Number(
                                                            applicant.payment_amount,
                                                        )}
                                                        min="0"
                                                        name="payment_amount"
                                                        step="1000"
                                                        type="number"
                                                    />
                                                </label>
                                                {errors.payment_amount && (
                                                    <p className="text-sm text-red-700">
                                                        {errors.payment_amount}
                                                    </p>
                                                )}
                                                <button
                                                    className="rounded-lg border border-blue-700 px-3 py-2 text-sm font-semibold text-blue-700 disabled:opacity-50 dark:text-blue-300"
                                                    disabled={
                                                        processing ||
                                                        applicant.is_paid
                                                    }
                                                    type="submit"
                                                >
                                                    Simpan nominal
                                                </button>
                                            </>
                                        )}
                                    </Form>
                                    {applicant.is_paid ? (
                                        <Form
                                            {...spmb.admin.applicants.unpaid.form(
                                                applicant.id,
                                            )}
                                        >
                                            <button
                                                className="rounded-lg border border-amber-700 px-3 py-2 text-sm font-semibold text-amber-800 dark:text-amber-300"
                                                type="submit"
                                            >
                                                Batalkan lunas
                                            </button>
                                        </Form>
                                    ) : (
                                        <Form
                                            {...spmb.admin.applicants.paid.form(
                                                applicant.id,
                                            )}
                                            onBefore={() =>
                                                window.confirm(
                                                    'Tandai pembayaran sebagai lunas? Nominal akan terkunci.',
                                                )
                                            }
                                        >
                                            <button
                                                className="rounded-lg border border-emerald-700 px-3 py-2 text-sm font-semibold text-emerald-800 dark:text-emerald-300"
                                                type="submit"
                                            >
                                                Tandai lunas
                                            </button>
                                        </Form>
                                    )}
                                </div>
                            </details>
                        </article>
                    ))}
                </section>
            )}

            <div className="flex items-center justify-between rounded-xl bg-white p-4 text-sm dark:bg-slate-900">
                {applicants.prev_page_url ? (
                    <Link href={applicants.prev_page_url}>Sebelumnya</Link>
                ) : (
                    <span className="text-slate-400">Sebelumnya</span>
                )}
                <span>
                    Halaman {applicants.current_page} dari{' '}
                    {applicants.last_page}
                </span>
                {applicants.next_page_url ? (
                    <Link href={applicants.next_page_url}>Berikutnya</Link>
                ) : (
                    <span className="text-slate-400">Berikutnya</span>
                )}
            </div>
        </SpmbAdminLayout>
    );
}
