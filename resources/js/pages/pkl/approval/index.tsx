import { Form, Link } from '@inertiajs/react';
import PklAdminLayout from '@/components/pkl-admin-layout';
import pkl from '@/routes/pkl';

type Stage = {
    key: string;
    label: string;
    status: string;
    notes: string | null;
    at: string | null;
    approver: string | null;
};

type Placement = {
    id: number;
    starts_at: string;
    ends_at: string;
    academic_year: string;
    active_stage: string;
    approval_progress: Stage[];
    student: { name: string; nis: string; class_name: string | null };
    workplace: { name: string };
    supervisor: { name: string } | null;
};

type Props = {
    placements: {
        data: Placement[];
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    filters: { search: string };
    approverRoles: string[];
};

const input =
    'rounded-lg border border-slate-300 bg-white p-3 dark:border-slate-700 dark:bg-slate-950';

export default function ApprovalQueue({
    placements,
    filters,
    approverRoles,
}: Props) {
    const roleNames: Record<string, string> = {
        wali_kelas: 'Wali Kelas',
        guru_bk: 'Guru BK',
        kesiswaan: 'Kesiswaan',
        kepala_jurusan: 'Kepala Jurusan',
    };

    return (
        <PklAdminLayout
            title="Persetujuan penempatan"
            description={`Antrean persetujuan Anda: ${approverRoles.map((role) => roleNames[role]).join(', ') || 'belum ada peran approver'}.`}
        >
            <Form
                action={pkl.approval.index.url()}
                className="flex flex-wrap gap-3 rounded-2xl bg-white p-5 dark:bg-slate-900"
                method="get"
            >
                <label className="grid min-w-60 flex-1 gap-1 text-sm">
                    Cari nama atau NIS siswa
                    <input
                        className={input}
                        defaultValue={filters.search}
                        name="search"
                    />
                </label>
                <button
                    className="self-end rounded-lg bg-blue-700 px-4 py-3 font-semibold text-white"
                    type="submit"
                >
                    Cari
                </button>
            </Form>

            {placements.data.length === 0 ? (
                <p className="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                    Tidak ada penempatan yang menunggu persetujuan Anda.
                </p>
            ) : (
                <section className="space-y-4">
                    {placements.data.map((placement) => (
                        <article
                            className="space-y-4 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900"
                            key={placement.id}
                        >
                            <header className="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h2 className="font-semibold">
                                        {placement.student.name}{' '}
                                        <span className="font-normal text-slate-500">
                                            · {placement.student.nis}
                                        </span>
                                    </h2>
                                    <p className="mt-1 text-sm text-slate-600 dark:text-slate-400">
                                        {placement.student.class_name ??
                                            'Kelas —'}{' '}
                                        · {placement.workplace.name} ·{' '}
                                        {placement.academic_year}
                                    </p>
                                    <p className="text-sm text-slate-500">
                                        {placement.starts_at.slice(0, 10)} s.d.{' '}
                                        {placement.ends_at.slice(0, 10)} ·
                                        Pembimbing:{' '}
                                        {placement.supervisor?.name ??
                                            'Belum ditentukan'}
                                    </p>
                                </div>
                                <span className="rounded-full bg-amber-100 px-3 py-1 text-sm font-medium text-amber-900 dark:bg-amber-950 dark:text-amber-200">
                                    Menunggu{' '}
                                    {roleNames[placement.active_stage] ??
                                        placement.active_stage}
                                </span>
                            </header>

                            <ol className="grid gap-2 border-y border-slate-200 py-4 sm:grid-cols-2 dark:border-slate-700">
                                {placement.approval_progress.map((stage) => (
                                    <li
                                        className="rounded-lg bg-slate-50 p-3 text-sm dark:bg-slate-800"
                                        key={stage.key}
                                    >
                                        <div className="flex justify-between gap-2">
                                            <span className="font-medium">
                                                {stage.label}
                                            </span>
                                            <span>
                                                {stage.status === 'approved'
                                                    ? 'Disetujui'
                                                    : stage.status ===
                                                        'rejected'
                                                      ? 'Ditolak'
                                                      : 'Menunggu'}
                                            </span>
                                        </div>
                                        {stage.approver && (
                                            <p className="mt-1 text-xs text-slate-500">
                                                {stage.approver}
                                                {stage.at &&
                                                    ` · ${new Date(stage.at).toLocaleDateString('id-ID')}`}
                                            </p>
                                        )}
                                        {stage.notes && (
                                            <p className="mt-1 text-xs">
                                                Catatan: {stage.notes}
                                            </p>
                                        )}
                                    </li>
                                ))}
                            </ol>

                            <div className="grid gap-4 lg:grid-cols-2">
                                <Form
                                    {...pkl.approval.approve.form(placement.id)}
                                    className="space-y-2"
                                >
                                    {({ errors, processing }) => (
                                        <>
                                            <label className="grid gap-1 text-sm">
                                                Catatan persetujuan (opsional)
                                                <textarea
                                                    className={input}
                                                    name="notes"
                                                    rows={2}
                                                />
                                            </label>
                                            {errors.notes && (
                                                <p className="text-sm text-red-700">
                                                    {errors.notes}
                                                </p>
                                            )}
                                            <button
                                                className="rounded-lg bg-emerald-700 px-4 py-2 font-semibold text-white disabled:opacity-50"
                                                disabled={processing}
                                                type="submit"
                                            >
                                                Setujui tahap
                                            </button>
                                        </>
                                    )}
                                </Form>
                                <Form
                                    {...pkl.approval.reject.form(placement.id)}
                                    className="space-y-2"
                                >
                                    {({ errors, processing }) => (
                                        <>
                                            <label className="grid gap-1 text-sm">
                                                Alasan penolakan (wajib)
                                                <textarea
                                                    className={input}
                                                    name="notes"
                                                    required
                                                    rows={2}
                                                />
                                            </label>
                                            {errors.notes && (
                                                <p className="text-sm text-red-700">
                                                    {errors.notes}
                                                </p>
                                            )}
                                            {errors.placement && (
                                                <p className="text-sm text-red-700">
                                                    {errors.placement}
                                                </p>
                                            )}
                                            <button
                                                className="rounded-lg bg-red-700 px-4 py-2 font-semibold text-white disabled:opacity-50"
                                                disabled={processing}
                                                type="submit"
                                            >
                                                Tolak penempatan
                                            </button>
                                        </>
                                    )}
                                </Form>
                            </div>
                            <Link
                                className="inline-flex text-sm font-medium text-blue-700 hover:underline dark:text-blue-300"
                                href={pkl.admin.placements.index.url()}
                            >
                                Lihat daftar penempatan
                            </Link>
                        </article>
                    ))}
                </section>
            )}

            <div className="flex items-center justify-between rounded-xl bg-white p-4 text-sm dark:bg-slate-900">
                {placements.prev_page_url ? (
                    <Link href={placements.prev_page_url}>Sebelumnya</Link>
                ) : (
                    <span className="text-slate-400">Sebelumnya</span>
                )}
                <span>
                    Halaman {placements.current_page} dari{' '}
                    {placements.last_page}
                </span>
                {placements.next_page_url ? (
                    <Link href={placements.next_page_url}>Berikutnya</Link>
                ) : (
                    <span className="text-slate-400">Berikutnya</span>
                )}
            </div>
        </PklAdminLayout>
    );
}
