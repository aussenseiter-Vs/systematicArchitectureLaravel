import { Form, Link } from '@inertiajs/react';
import PklAdminLayout from '@/components/pkl-admin-layout';
import pkl from '@/routes/pkl';

type Placement = {
    id: number;
    starts_at: string;
    ends_at: string;
    academic_year: string;
    status: string;
    student: {
        id: number;
        nis: string;
        name: string;
        class_name: string | null;
    };
    workplace: { id: number; name: string };
    supervisor: { id: number; name: string } | null;
};

type Props = {
    placements: {
        data: Placement[];
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    filters: { search: string; status: string };
};

const input =
    'rounded-lg border border-slate-300 bg-white p-3 dark:border-slate-700 dark:bg-slate-950';

const statuses: Record<string, string> = {
    draft: 'Draft',
    diajukan: 'Diajukan',
    approved: 'Disetujui',
    rejected: 'Ditolak',
};

export default function Placements({ placements, filters }: Props) {
    return (
        <PklAdminLayout
            title="Penempatan PKL"
            description="Pantau pengajuan siswa dan cetak surat rekomendasi untuk penempatan yang disetujui."
        >
            <Form
                action={pkl.admin.placements.index.url()}
                className="grid gap-3 rounded-2xl bg-white p-5 sm:grid-cols-[2fr_1fr_auto] dark:bg-slate-900"
                method="get"
            >
                <label className="grid gap-1 text-sm">
                    Cari nama atau NIS siswa
                    <input
                        className={input}
                        defaultValue={filters.search}
                        name="search"
                    />
                </label>
                <label className="grid gap-1 text-sm">
                    Status
                    <select
                        className={input}
                        defaultValue={filters.status}
                        name="status"
                    >
                        <option value="">Semua status</option>
                        <option value="diajukan">Diajukan</option>
                        <option value="approved">Disetujui</option>
                        <option value="rejected">Ditolak</option>
                        <option value="draft">Draft</option>
                    </select>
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
                    Belum ada pengajuan penempatan yang cocok dengan filter.
                </p>
            ) : (
                <section className="space-y-3">
                    {placements.data.map((placement) => (
                        <article
                            className="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900"
                            key={placement.id}
                        >
                            <div>
                                <h2 className="font-semibold">
                                    {placement.student.name}{' '}
                                    <span className="font-normal text-slate-500">
                                        · {placement.student.nis}
                                    </span>
                                </h2>
                                <p className="mt-1 text-sm text-slate-600 dark:text-slate-400">
                                    {placement.student.class_name ?? 'Kelas —'}{' '}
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
                            <div className="flex items-center gap-3">
                                <span className="rounded-full bg-slate-100 px-3 py-1 text-sm dark:bg-slate-800">
                                    {statuses[placement.status] ??
                                        placement.status}
                                </span>
                                {placement.status === 'approved' && (
                                    <Link
                                        className="rounded-lg border border-blue-700 px-3 py-2 text-sm font-semibold text-blue-700 dark:text-blue-300"
                                        href={pkl.admin.placements.recommendation.url(
                                            placement.id,
                                        )}
                                    >
                                        Surat rekomendasi
                                    </Link>
                                )}
                            </div>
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
