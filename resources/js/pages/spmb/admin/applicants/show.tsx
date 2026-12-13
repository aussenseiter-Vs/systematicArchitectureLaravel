import { Form, Link } from '@inertiajs/react';
import SpmbAdminLayout from '@/components/spmb-admin-layout';
import spmb from '@/routes/spmb';

type Applicant = {
    id: number;
    application_number: string;
    applicant_name: string;
    gender: string;
    religion: string;
    address: string;
    parent_name: string;
    previous_school: string;
    phone: string;
    intended_program: string;
    status: 'pending' | 'accepted' | 'rejected';
    status_label: string;
    payment_amount: string;
    is_paid: boolean;
    admin_notes: string | null;
    processed_at: string | null;
    paid_at: string | null;
    creator: { name: string } | null;
    processor: { name: string } | null;
    payment_recorder: { name: string } | null;
};

const input =
    'rounded-lg border border-slate-300 bg-white p-3 dark:border-slate-700 dark:bg-slate-950';

function rupiah(amount: string): string {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(amount));
}

export default function ShowApplicant({
    applicant,
    minimumAcceptancePayment,
}: {
    applicant: Applicant;
    minimumAcceptancePayment: number;
}) {
    const fields = [
        ['Nomor pendaftaran', applicant.application_number],
        ['Nama lengkap', applicant.applicant_name],
        ['Jenis kelamin', applicant.gender === 'L' ? 'Laki-laki' : 'Perempuan'],
        ['Agama', applicant.religion],
        ['Alamat', applicant.address],
        ['Orang tua/wali', applicant.parent_name],
        ['Asal sekolah', applicant.previous_school],
        ['Nomor HP', applicant.phone],
        ['Program pilihan', applicant.intended_program],
        ['Nominal pembayaran', rupiah(applicant.payment_amount)],
        ['Pembayaran', applicant.is_paid ? 'Lunas' : 'Belum lunas'],
        ['Status', applicant.status_label],
        ['Catatan admin', applicant.admin_notes || '—'],
        ['Dibuat oleh', applicant.creator?.name || 'Pendaftar publik'],
        ['Status diproses oleh', applicant.processor?.name || 'Belum diproses'],
        [
            'Pembayaran dicatat oleh',
            applicant.payment_recorder?.name || 'Belum lunas',
        ],
    ];

    return (
        <SpmbAdminLayout
            title={applicant.applicant_name}
            description={`Rincian pendaftar ${applicant.application_number}`}
        >
            <div className="flex flex-wrap gap-3">
                <Link
                    className="rounded-lg bg-blue-700 px-4 py-3 font-semibold text-white"
                    href={spmb.admin.applicants.edit.url(applicant.id)}
                >
                    Ubah data
                </Link>
                <Link
                    className="rounded-lg border border-slate-300 bg-white px-4 py-3 dark:border-slate-700 dark:bg-slate-900"
                    href={spmb.admin.applicants.index.url()}
                >
                    Kembali ke daftar
                </Link>
                <Form
                    {...spmb.admin.applicants.destroy.form(applicant.id)}
                    onBefore={() =>
                        window.confirm(
                            `Hapus data ${applicant.applicant_name}? Tindakan ini tidak dapat dibatalkan.`,
                        )
                    }
                >
                    <button
                        className="rounded-lg border border-red-700 px-4 py-3 font-semibold text-red-700 dark:text-red-300"
                        type="submit"
                    >
                        Hapus
                    </button>
                </Form>
            </div>

            <dl className="grid gap-4 rounded-2xl bg-white p-6 sm:grid-cols-2 dark:bg-slate-900">
                {fields.map(([label, value]) => (
                    <div className="space-y-1" key={label}>
                        <dt className="text-sm text-slate-500">{label}</dt>
                        <dd className="font-medium">{value}</dd>
                    </div>
                ))}
            </dl>

            <section className="grid gap-6 rounded-2xl bg-white p-6 lg:grid-cols-2 dark:bg-slate-900">
                <Form
                    {...spmb.admin.applicants.status.form(applicant.id)}
                    className="space-y-3"
                >
                    {({ errors, processing }) => (
                        <>
                            <h2 className="text-lg font-semibold">
                                Status penerimaan
                            </h2>
                            <label className="grid gap-1 text-sm">
                                Keputusan
                                <select
                                    className={input}
                                    defaultValue={applicant.status}
                                    name="status"
                                >
                                    <option value="pending">Menunggu</option>
                                    <option value="accepted">Diterima</option>
                                    <option value="rejected">Ditolak</option>
                                </select>
                            </label>
                            <label className="grid gap-1 text-sm">
                                Catatan untuk pendaftar
                                <textarea
                                    className={input}
                                    defaultValue={applicant.admin_notes || ''}
                                    maxLength={5000}
                                    name="admin_notes"
                                    rows={3}
                                />
                            </label>
                            {errors.status && (
                                <p className="text-sm text-red-700">
                                    {errors.status}
                                </p>
                            )}
                            <p className="text-sm text-slate-500">
                                Pembayaran minimal Rp{' '}
                                {new Intl.NumberFormat('id-ID').format(
                                    minimumAcceptancePayment,
                                )}{' '}
                                akan otomatis menerima pendaftar.
                            </p>
                            <button
                                className="rounded-lg bg-blue-700 px-4 py-3 font-semibold text-white disabled:opacity-50"
                                disabled={processing}
                                type="submit"
                            >
                                Simpan status
                            </button>
                        </>
                    )}
                </Form>
                <div className="space-y-3 border-t border-slate-200 pt-5 lg:border-t-0 lg:border-l lg:pt-0 lg:pl-6 dark:border-slate-700">
                    <h2 className="text-lg font-semibold">
                        Riwayat pembayaran
                    </h2>
                    <p>
                        Nominal: {rupiah(applicant.payment_amount)}
                        {applicant.is_paid
                            ? ` · lunas ${applicant.paid_at ? `pada ${applicant.paid_at}` : ''}`
                            : ' · belum lunas'}
                    </p>
                    {applicant.payment_recorder && (
                        <p className="text-sm text-slate-500">
                            Dicatat oleh {applicant.payment_recorder.name}
                        </p>
                    )}
                    <p className="text-sm text-slate-500">
                        {applicant.processed_at
                            ? `Status terakhir diproses pada ${applicant.processed_at}`
                            : 'Belum ada keputusan admin.'}
                    </p>
                    <Link
                        className="inline-flex rounded-lg border border-blue-700 px-4 py-3 font-semibold text-blue-700 dark:text-blue-300"
                        href={spmb.admin.applicants.index.url()}
                    >
                        Kelola pembayaran di daftar
                    </Link>
                </div>
            </section>
        </SpmbAdminLayout>
    );
}
