import { Form, Head, Link } from '@inertiajs/react';
import admin from '@/routes/admin';

type Assignment = {
    id: number;
    subject_name: string;
    class_name: string;
    teacher: { name: string; email: string };
};
type Schedule = {
    id: number;
    teaching_assignment_id: number;
    weekday: number;
    period_start: number;
    period_count: number;
    room: string | null;
};
type Filters = { academic_year: string; semester: string };
type Period = {
    period: number | null;
    starts_at: string;
    ends_at: string;
    is_break: boolean;
};

export default function ScheduleForm({
    schedule,
    assignments,
    filters,
    weekdays,
    periods,
}: {
    schedule: Schedule | null;
    assignments: Assignment[];
    filters: Filters;
    weekdays: Record<number, string>;
    periods: Period[];
}) {
    const query = {
        academic_year: filters.academic_year,
        semester: filters.semester,
    };
    const action = schedule
        ? admin.schedules.update.url(schedule.id, { query })
        : admin.schedules.store.url({ query });
    const method = schedule ? 'put' : 'post';

    return (
        <>
            <Head title={schedule ? 'Edit Jadwal' : 'Tambah Jadwal'} />
            <main className="min-h-screen bg-slate-100 px-5 py-8 text-slate-950 sm:px-8 dark:bg-slate-950 dark:text-slate-100">
                <div className="mx-auto grid max-w-6xl gap-6 lg:grid-cols-[1fr_0.8fr]">
                    <section className="rounded-2xl bg-white p-6 shadow-sm dark:bg-slate-900">
                        <Link
                            className="text-sm text-blue-700 dark:text-blue-300"
                            href={admin.schedules.index.url({ query })}
                        >
                            ← Kembali ke jadwal
                        </Link>
                        <h1 className="mt-3 text-2xl font-bold">
                            {schedule ? 'Edit jadwal' : 'Tambah jadwal'}
                        </h1>
                        <p className="mt-1 text-sm text-slate-500">
                            {filters.academic_year} · {filters.semester}
                        </p>
                        {assignments.length > 0 ? (
                            <Form
                                action={action}
                                method={method}
                                className="mt-6 grid gap-4"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <label className="grid gap-2 text-sm font-medium">
                                            Guru · mata pelajaran · kelas
                                            <select
                                                className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                                                name="teaching_assignment_id"
                                                defaultValue={
                                                    schedule?.teaching_assignment_id ??
                                                    ''
                                                }
                                                required
                                            >
                                                <option value="" disabled>
                                                    Pilih penugasan aktif
                                                </option>
                                                {assignments.map(
                                                    (assignment) => (
                                                        <option
                                                            key={assignment.id}
                                                            value={
                                                                assignment.id
                                                            }
                                                        >
                                                            {
                                                                assignment
                                                                    .teacher
                                                                    .name
                                                            }{' '}
                                                            ·{' '}
                                                            {
                                                                assignment.subject_name
                                                            }{' '}
                                                            ·{' '}
                                                            {
                                                                assignment.class_name
                                                            }
                                                        </option>
                                                    ),
                                                )}
                                            </select>
                                            {errors.teaching_assignment_id && (
                                                <span className="text-red-700">
                                                    {
                                                        errors.teaching_assignment_id
                                                    }
                                                </span>
                                            )}
                                        </label>
                                        <label className="grid gap-2 text-sm font-medium">
                                            Hari
                                            <select
                                                className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                                                name="weekday"
                                                defaultValue={
                                                    schedule?.weekday ?? ''
                                                }
                                                required
                                            >
                                                <option value="" disabled>
                                                    Pilih hari
                                                </option>
                                                {Object.entries(weekdays).map(
                                                    ([day, label]) => (
                                                        <option
                                                            key={day}
                                                            value={day}
                                                        >
                                                            {label}
                                                        </option>
                                                    ),
                                                )}
                                            </select>
                                            {errors.weekday && (
                                                <span className="text-red-700">
                                                    {errors.weekday}
                                                </span>
                                            )}
                                        </label>
                                        <div className="grid gap-4 sm:grid-cols-2">
                                            <label className="grid gap-2 text-sm font-medium">
                                                JP mulai
                                                <select
                                                    className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                                                    name="period_start"
                                                    defaultValue={
                                                        schedule?.period_start ??
                                                        ''
                                                    }
                                                    required
                                                >
                                                    <option value="" disabled>
                                                        Pilih JP
                                                    </option>
                                                    {periods
                                                        .filter(
                                                            (period) =>
                                                                !period.is_break,
                                                        )
                                                        .map((period) => (
                                                            <option
                                                                key={
                                                                    period.period ??
                                                                    ''
                                                                }
                                                                value={
                                                                    period.period ??
                                                                    ''
                                                                }
                                                            >
                                                                JP{' '}
                                                                {period.period}{' '}
                                                                ·{' '}
                                                                {
                                                                    period.starts_at
                                                                }
                                                            </option>
                                                        ))}
                                                </select>
                                                {errors.period_start && (
                                                    <span className="text-red-700">
                                                        {errors.period_start}
                                                    </span>
                                                )}
                                            </label>
                                            <label className="grid gap-2 text-sm font-medium">
                                                Jumlah JP
                                                <input
                                                    className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                                                    type="number"
                                                    min="1"
                                                    max={
                                                        periods.filter(
                                                            (period) =>
                                                                !period.is_break,
                                                        ).length
                                                    }
                                                    name="period_count"
                                                    defaultValue={
                                                        schedule?.period_count ??
                                                        1
                                                    }
                                                    required
                                                />
                                                {errors.period_count && (
                                                    <span className="text-red-700">
                                                        {errors.period_count}
                                                    </span>
                                                )}
                                            </label>
                                        </div>
                                        <label className="grid gap-2 text-sm font-medium">
                                            Ruangan (opsional)
                                            <input
                                                className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                                                name="room"
                                                maxLength={50}
                                                defaultValue={
                                                    schedule?.room ?? ''
                                                }
                                                placeholder="Contoh: Lab RPL 1"
                                            />
                                            {errors.room && (
                                                <span className="text-red-700">
                                                    {errors.room}
                                                </span>
                                            )}
                                        </label>
                                        <button
                                            className="rounded-lg bg-blue-700 px-5 py-3 font-semibold text-white disabled:opacity-50"
                                            disabled={processing}
                                            type="submit"
                                        >
                                            {processing
                                                ? 'Menyimpan...'
                                                : 'Simpan jadwal'}
                                        </button>
                                    </>
                                )}
                            </Form>
                        ) : (
                            <p className="mt-6 rounded-lg bg-amber-50 p-4 text-sm text-amber-900 dark:bg-amber-950/40 dark:text-amber-100">
                                Belum ada penugasan mengajar untuk periode ini.
                                Tambahkan penugasan guru terlebih dahulu.
                            </p>
                        )}
                    </section>
                    <section className="h-fit rounded-2xl bg-white p-6 shadow-sm dark:bg-slate-900">
                        <h2 className="font-bold">Jadwal jam pelajaran</h2>
                        <ul className="mt-4 grid gap-2 text-sm">
                            {periods.map((period, index) => (
                                <li
                                    className={`flex justify-between rounded-lg p-2 ${period.is_break ? 'bg-amber-50 text-amber-900 dark:bg-amber-950/30 dark:text-amber-100' : 'bg-slate-50 dark:bg-slate-950'}`}
                                    key={`${period.period}-${index}`}
                                >
                                    <span>
                                        {period.is_break
                                            ? 'Istirahat'
                                            : `JP ${period.period}`}
                                    </span>
                                    <span>
                                        {period.starts_at}–{period.ends_at}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </section>
                </div>
            </main>
        </>
    );
}
