import { Form } from '@inertiajs/react';
import { Head, Link } from '@inertiajs/react';
import pkl from '@/routes/pkl';

type Workplace = {
    id: number;
    name: string;
    address: string;
    industry: string | null;
    maximum_capacity: number | null;
};

type Supervisor = { id: number; name: string };

type Placement = {
    id: number;
    starts_at: string;
    ends_at: string;
    academic_year: string;
    status: string;
    notes: string | null;
    workplace: Pick<Workplace, 'name' | 'address' | 'industry'>;
    supervisor: Supervisor | null;
    approval_progress: {
        key: string;
        label: string;
        status: string;
        notes: string | null;
        at: string | null;
        approver: string | null;
    }[];
};

type Props = {
    student: {
        id: number;
        nis: string;
        name: string;
        class_name: string | null;
    };
    placements: Placement[];
    workplaces: Workplace[];
    supervisors: Supervisor[];
};

const input =
    'w-full rounded-lg border border-slate-300 bg-white p-3 dark:border-slate-700 dark:bg-slate-950';

const statuses: Record<string, string> = {
    draft: 'Draft',
    diajukan: 'Menunggu persetujuan',
    approved: 'Disetujui',
    rejected: 'Ditolak',
};

export default function ApplicationPage({
    student,
    placements,
    workplaces,
}: Props) {
    const hasActiveApplication = placements.some(
        (placement) => placement.status !== 'rejected',
    );

    return (
        <>
            <Head title="Pengajuan PKL" />
            <main className="min-h-screen bg-slate-100 px-4 py-8 text-slate-950 sm:px-8 dark:bg-slate-950 dark:text-slate-100">
                <div className="mx-auto max-w-4xl space-y-6">
                    <Link
                        className="text-sm font-medium text-blue-700 dark:text-blue-300"
                        href={pkl.entry()}
                    >
                        ← Portal PKL
                    </Link>
                    <header>
                        <h1 className="text-3xl font-bold">Pengajuan PKL</h1>
                        <p className="mt-2 text-slate-600 dark:text-slate-400">
                            {student.name} · NIS {student.nis}
                            {student.class_name && ` · ${student.class_name}`}
                        </p>
                    </header>

                    {placements.length > 0 && (
                        <section className="space-y-3">
                            <h2 className="text-xl font-semibold">
                                Riwayat pengajuan
                            </h2>
                            {placements.map((placement) => (
                                <article
                                    className="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900"
                                    key={placement.id}
                                >
                                    <div className="flex flex-wrap justify-between gap-2">
                                        <h3 className="font-semibold">
                                            {placement.workplace.name}
                                        </h3>
                                        <span className="rounded-full bg-blue-100 px-3 py-1 text-sm font-medium text-blue-900 dark:bg-blue-950 dark:text-blue-200">
                                            {statuses[placement.status] ??
                                                placement.status}
                                        </span>
                                    </div>
                                    <p className="mt-2 text-sm text-slate-600 dark:text-slate-400">
                                        {placement.academic_year} ·{' '}
                                        {placement.starts_at.slice(0, 10)} s.d.{' '}
                                        {placement.ends_at.slice(0, 10)}
                                    </p>
                                    {placement.notes && (
                                        <p className="mt-2 text-sm">
                                            {placement.notes}
                                        </p>
                                    )}
                                    {placement.status !== 'rejected' && (
                                        <ol className="mt-4 grid gap-2 border-t border-slate-200 pt-4 sm:grid-cols-2 dark:border-slate-700">
                                            {placement.approval_progress.map(
                                                (stage) => (
                                                    <li
                                                        className="rounded-lg bg-slate-50 p-3 text-sm dark:bg-slate-800"
                                                        key={stage.key}
                                                    >
                                                        <div className="flex justify-between gap-2">
                                                            <span className="font-medium">
                                                                {stage.label}
                                                            </span>
                                                            <span>
                                                                {stage.status ===
                                                                'approved'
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
                                                            </p>
                                                        )}
                                                        {stage.notes && (
                                                            <p className="mt-1 text-xs">
                                                                {stage.notes}
                                                            </p>
                                                        )}
                                                    </li>
                                                ),
                                            )}
                                        </ol>
                                    )}
                                </article>
                            ))}
                        </section>
                    )}

                    {!hasActiveApplication && (
                        <Form
                            {...pkl.applications.store.form()}
                            className="grid gap-4 rounded-2xl bg-white p-6 shadow-sm dark:bg-slate-900"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <h2 className="text-xl font-semibold">
                                        Ajukan tempat PKL
                                    </h2>
                                    <label className="grid gap-2 text-sm font-medium">
                                        Tempat PKL
                                        <select
                                            className={input}
                                            name="pkl_workplace_id"
                                            required
                                        >
                                            <option value="">
                                                Pilih tempat
                                            </option>
                                            {workplaces.map((workplace) => (
                                                <option
                                                    key={workplace.id}
                                                    value={workplace.id}
                                                >
                                                    {workplace.name}
                                                    {workplace.industry
                                                        ? ` — ${workplace.industry}`
                                                        : ''}
                                                    {workplace.maximum_capacity !==
                                                    null
                                                        ? ` (kuota ${workplace.maximum_capacity})`
                                                        : ''}
                                                </option>
                                            ))}
                                        </select>
                                        {errors.pkl_workplace_id && (
                                            <span className="text-red-700">
                                                {errors.pkl_workplace_id}
                                            </span>
                                        )}
                                    </label>
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <label className="grid gap-2 text-sm font-medium">
                                            Mulai
                                            <input
                                                className={input}
                                                min={new Date()
                                                    .toISOString()
                                                    .slice(0, 10)}
                                                name="starts_at"
                                                required
                                                type="date"
                                            />
                                            {errors.starts_at && (
                                                <span className="text-red-700">
                                                    {errors.starts_at}
                                                </span>
                                            )}
                                        </label>
                                        <label className="grid gap-2 text-sm font-medium">
                                            Selesai
                                            <input
                                                className={input}
                                                name="ends_at"
                                                required
                                                type="date"
                                            />
                                            {errors.ends_at && (
                                                <span className="text-red-700">
                                                    {errors.ends_at}
                                                </span>
                                            )}
                                        </label>
                                    </div>
                                    <label className="grid gap-2 text-sm font-medium">
                                        Tahun ajaran
                                        <input
                                            className={input}
                                            name="academic_year"
                                            placeholder="2026/2027"
                                            required
                                        />
                                        {errors.academic_year && (
                                            <span className="text-red-700">
                                                {errors.academic_year}
                                            </span>
                                        )}
                                    </label>
                                    <label className="grid gap-2 text-sm font-medium">
                                        Keterangan
                                        <textarea
                                            className={input}
                                            name="notes"
                                            rows={3}
                                        />
                                        {errors.notes && (
                                            <span className="text-red-700">
                                                {errors.notes}
                                            </span>
                                        )}
                                    </label>
                                    <button
                                        className="rounded-lg bg-blue-700 px-4 py-3 font-semibold text-white disabled:opacity-50"
                                        disabled={
                                            processing ||
                                            workplaces.length === 0
                                        }
                                        type="submit"
                                    >
                                        {processing
                                            ? 'Mengirim…'
                                            : 'Kirim pengajuan'}
                                    </button>
                                </>
                            )}
                        </Form>
                    )}

                    {!hasActiveApplication && workplaces.length === 0 && (
                        <p className="rounded-xl border border-dashed border-slate-300 bg-white p-5 text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                            Belum ada tempat PKL tersedia. Hubungi pengelola PKL
                            sekolah.
                        </p>
                    )}
                </div>
            </main>
        </>
    );
}
