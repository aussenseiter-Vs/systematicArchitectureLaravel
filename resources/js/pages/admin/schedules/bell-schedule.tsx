import { Form, Head, Link } from '@inertiajs/react';
import admin from '@/routes/admin';

type Period = {
    period: number | null;
    starts_at: string;
    ends_at: string;
    is_break: boolean;
};
type Settings = {
    school_starts_at: string;
    minutes_per_period: number;
    break_minutes: number;
    periods_per_day: number;
};

export default function BellSchedule({
    settings,
    grid,
}: {
    settings: Settings;
    grid: Period[];
}) {
    return (
        <>
            <Head title="Pengaturan Jam Pelajaran" />
            <main className="min-h-screen bg-slate-100 px-5 py-8 text-slate-950 sm:px-8 dark:bg-slate-950 dark:text-slate-100">
                <div className="mx-auto grid max-w-5xl gap-6 lg:grid-cols-2">
                    <section className="h-fit rounded-2xl bg-white p-6 shadow-sm dark:bg-slate-900">
                        <Link
                            className="text-sm text-blue-700 dark:text-blue-300"
                            href={admin.schedules.index.url()}
                        >
                            ← Kembali ke jadwal
                        </Link>
                        <h1 className="mt-3 text-2xl font-bold">
                            Pengaturan jam pelajaran
                        </h1>
                        <Form
                            {...admin.bellSchedule.update.form()}
                            className="mt-6 grid gap-4"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <label className="grid gap-2 text-sm font-medium">
                                        Jam masuk sekolah
                                        <input
                                            className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                                            type="time"
                                            name="school_starts_at"
                                            defaultValue={settings.school_starts_at.slice(
                                                0,
                                                5,
                                            )}
                                            required
                                        />
                                        {errors.school_starts_at && (
                                            <span className="text-red-700">
                                                {errors.school_starts_at}
                                            </span>
                                        )}
                                    </label>
                                    <label className="grid gap-2 text-sm font-medium">
                                        Menit per jam pelajaran
                                        <input
                                            className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                                            type="number"
                                            min="10"
                                            max="120"
                                            name="minutes_per_period"
                                            defaultValue={
                                                settings.minutes_per_period
                                            }
                                            required
                                        />
                                        {errors.minutes_per_period && (
                                            <span className="text-red-700">
                                                {errors.minutes_per_period}
                                            </span>
                                        )}
                                    </label>
                                    <label className="grid gap-2 text-sm font-medium">
                                        Menit istirahat
                                        <input
                                            className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                                            type="number"
                                            min="0"
                                            max="120"
                                            name="break_minutes"
                                            defaultValue={
                                                settings.break_minutes
                                            }
                                            required
                                        />
                                        {errors.break_minutes && (
                                            <span className="text-red-700">
                                                {errors.break_minutes}
                                            </span>
                                        )}
                                    </label>
                                    <label className="grid gap-2 text-sm font-medium">
                                        Jumlah JP per hari
                                        <input
                                            className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                                            type="number"
                                            min="1"
                                            max="16"
                                            name="periods_per_day"
                                            defaultValue={
                                                settings.periods_per_day
                                            }
                                            required
                                        />
                                        {errors.periods_per_day && (
                                            <span className="text-red-700">
                                                {errors.periods_per_day}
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
                                            : 'Simpan pengaturan'}
                                    </button>
                                </>
                            )}
                        </Form>
                        <p className="mt-4 text-sm text-slate-500 dark:text-slate-400">
                            Mengubah pengaturan tidak otomatis menggeser jadwal
                            yang sudah tersimpan. Edit atau impor ulang jadwal
                            untuk menerapkan durasi baru.
                        </p>
                    </section>
                    <section className="rounded-2xl bg-white p-6 shadow-sm dark:bg-slate-900">
                        <h2 className="font-bold">Pratinjau jam</h2>
                        <ul className="mt-4 grid gap-2 text-sm">
                            {grid.map((period, index) => (
                                <li
                                    className={`flex justify-between rounded-lg p-3 ${period.is_break ? 'bg-amber-50 text-amber-900 dark:bg-amber-950/30 dark:text-amber-100' : 'bg-slate-50 dark:bg-slate-950'}`}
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
