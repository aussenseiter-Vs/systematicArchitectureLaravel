import { Head, Link } from '@inertiajs/react';
import lms from '@/routes/lms';

type Assignment = {
    id: number;
    class_name: string;
    academic_year: string;
    semester: string;
};

type StudentSummary = {
    id: number;
    name: string;
    nis: string;
    counts: Record<'Hadir' | 'Izin' | 'Sakit' | 'Alpa', number>;
    totalDays: number;
    attendanceRate: number | null;
};

type DailyStatus = {
    status: 'Hadir' | 'Izin' | 'Sakit' | 'Alpa' | null;
    subjects: { name: string; status: string }[];
};

type Props = {
    errors?: Record<string, string>;
    assignments: Assignment[];
    selectedAssignment: Assignment;
    months: string[];
    selectedMonth: string | null;
    summaries: StudentSummary[];
    totalDays: number;
    classAttendanceRate: number | null;
    dates: string[];
    dailyAttendance: Record<string, DailyStatus>;
};

export default function HomeroomAttendance({
    assignments,
    selectedAssignment,
    months,
    selectedMonth,
    summaries,
    totalDays,
    classAttendanceRate,
    dates,
    dailyAttendance,
    errors = {},
}: Props) {
    return (
        <>
            <Head title="Rekap Absensi Wali Kelas" />
            <main className="min-h-screen bg-slate-100 px-4 py-8 text-slate-950 sm:px-8 dark:bg-slate-950 dark:text-slate-100">
                <div className="mx-auto max-w-6xl space-y-6">
                    <header>
                        <Link
                            className="text-sm text-blue-700 dark:text-blue-300"
                            href={lms.entry()}
                        >
                            ← LMS
                        </Link>
                        <h1 className="mt-3 text-3xl font-bold">
                            Rekap absensi wali kelas
                        </h1>
                        <p className="mt-2 text-slate-600 dark:text-slate-400">
                            {selectedAssignment.class_name} · Semester{' '}
                            {selectedAssignment.semester}{' '}
                            {selectedAssignment.academic_year}
                        </p>
                    </header>

                    <form
                        action={lms.waliKelas.absensi.url()}
                        className="grid gap-4 rounded-2xl bg-white p-5 shadow-sm sm:grid-cols-2 dark:bg-slate-900"
                        method="get"
                    >
                        <label className="grid gap-2 text-sm font-medium">
                            Kelas dan periode
                            <select
                                className="rounded-lg border border-slate-300 bg-white p-3 dark:border-slate-700 dark:bg-slate-950"
                                defaultValue={selectedAssignment.id}
                                name="assignment_id"
                                onChange={(event) =>
                                    event.currentTarget.form?.requestSubmit()
                                }
                            >
                                {assignments.map((assignment) => (
                                    <option
                                        key={assignment.id}
                                        value={assignment.id}
                                    >
                                        {assignment.class_name} ·{' '}
                                        {assignment.semester}{' '}
                                        {assignment.academic_year}
                                    </option>
                                ))}
                            </select>
                        </label>
                        <label className="grid gap-2 text-sm font-medium">
                            Bulan
                            <select
                                className="rounded-lg border border-slate-300 bg-white p-3 disabled:opacity-60 dark:border-slate-700 dark:bg-slate-950"
                                defaultValue={selectedMonth ?? ''}
                                disabled={months.length === 0}
                                name="month"
                                onChange={(event) =>
                                    event.currentTarget.form?.requestSubmit()
                                }
                            >
                                {months.length === 0 ? (
                                    <option value="">Belum ada data</option>
                                ) : (
                                    months.map((month) => (
                                        <option key={month} value={month}>
                                            {new Intl.DateTimeFormat('id-ID', {
                                                month: 'long',
                                                year: 'numeric',
                                                timeZone: 'UTC',
                                            }).format(
                                                new Date(
                                                    `${month}-01T00:00:00Z`,
                                                ),
                                            )}
                                        </option>
                                    ))
                                )}
                            </select>
                        </label>
                    </form>

                    {Object.keys(errors).length > 0 && (
                        <p
                            role="alert"
                            className="text-sm text-red-700 dark:text-red-300"
                        >
                            {Object.values(errors).join(' ')}
                        </p>
                    )}
                    <section className="grid gap-4 sm:grid-cols-2">
                        <article className="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                            <p className="text-sm text-slate-500">
                                Rata-rata kehadiran kelas
                            </p>
                            <p className="mt-2 text-3xl font-bold">
                                {classAttendanceRate === null
                                    ? '—'
                                    : `${classAttendanceRate}%`}
                            </p>
                        </article>
                        <article className="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                            <p className="text-sm text-slate-500">
                                Hari dengan presensi
                            </p>
                            <p className="mt-2 text-3xl font-bold">
                                {totalDays}
                            </p>
                        </article>
                    </section>

                    <section className="overflow-hidden rounded-2xl bg-white shadow-sm dark:bg-slate-900">
                        <div className="border-b border-slate-200 p-5 dark:border-slate-800">
                            <h2 className="font-semibold">Rekap per siswa</h2>
                            <p className="mt-1 text-sm text-slate-500">
                                Status per hari dirangkum dari semua mata
                                pelajaran kelas.
                            </p>
                        </div>
                        {summaries.length === 0 ? (
                            <p className="p-6 text-sm text-slate-500">
                                Belum ada siswa aktif di kelas ini.
                            </p>
                        ) : totalDays === 0 ? (
                            <p className="p-6 text-sm text-slate-500">
                                Belum ada data presensi untuk periode ini.
                            </p>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[640px] text-left text-sm">
                                    <thead className="bg-slate-50 text-xs text-slate-500 uppercase dark:bg-slate-950">
                                        <tr>
                                            <th className="px-5 py-3">Siswa</th>
                                            <th className="px-3 py-3">Hadir</th>
                                            <th className="px-3 py-3">Izin</th>
                                            <th className="px-3 py-3">Sakit</th>
                                            <th className="px-3 py-3">Alpa</th>
                                            <th className="px-5 py-3">
                                                Kehadiran
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                                        {summaries.map((student) => (
                                            <tr key={student.id}>
                                                <th className="px-5 py-4 font-medium">
                                                    {student.name}
                                                    <span className="mt-1 block text-xs font-normal text-slate-500">
                                                        NIS {student.nis}
                                                    </span>
                                                </th>
                                                <td className="px-3 py-4">
                                                    {student.counts.Hadir}
                                                </td>
                                                <td className="px-3 py-4">
                                                    {student.counts.Izin}
                                                </td>
                                                <td className="px-3 py-4">
                                                    {student.counts.Sakit}
                                                </td>
                                                <td className="px-3 py-4">
                                                    {student.counts.Alpa}
                                                </td>
                                                <td className="px-5 py-4">
                                                    {student.attendanceRate ===
                                                    null
                                                        ? '—'
                                                        : `${student.attendanceRate}%`}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </section>

                    {totalDays > 0 && (
                        <section className="overflow-hidden rounded-2xl bg-white shadow-sm dark:bg-slate-900">
                            <div className="border-b border-slate-200 p-5 dark:border-slate-800">
                                <h2 className="font-semibold">Detail harian</h2>
                                <p className="mt-1 text-sm text-slate-500">
                                    Jika status berbeda antar mata pelajaran,
                                    Hadir menjadi status harian; jika tidak,
                                    Alpa, Sakit, lalu Izin menjadi prioritas.
                                </p>
                            </div>
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[640px] text-center text-sm">
                                    <thead className="bg-slate-50 text-xs text-slate-500 dark:bg-slate-950">
                                        <tr>
                                            <th className="sticky left-0 bg-slate-50 px-5 py-3 text-left dark:bg-slate-950">
                                                Siswa
                                            </th>
                                            {dates.map((date) => (
                                                <th
                                                    className="px-2 py-3"
                                                    key={date}
                                                    title={date}
                                                >
                                                    {new Date(
                                                        `${date}T00:00:00Z`,
                                                    ).getUTCDate()}
                                                </th>
                                            ))}
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                                        {summaries.map((student) => (
                                            <tr key={student.id}>
                                                <th className="sticky left-0 bg-white px-5 py-3 text-left font-medium dark:bg-slate-900">
                                                    {student.name}
                                                </th>
                                                {dates.map((date) => {
                                                    const entry =
                                                        dailyAttendance[
                                                            `${student.id}|${date}`
                                                        ];

                                                    return (
                                                        <td
                                                            className="px-2 py-3"
                                                            key={date}
                                                            title={entry?.subjects
                                                                .map(
                                                                    (subject) =>
                                                                        `${subject.name}: ${subject.status}`,
                                                                )
                                                                .join('; ')}
                                                        >
                                                            {entry
                                                                ?.status?.[0] ??
                                                                '—'}
                                                        </td>
                                                    );
                                                })}
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                            <p className="p-4 text-xs text-slate-500">
                                H Hadir · I Izin · S Sakit · A Alpa · — Tidak
                                ada catatan. Rincian mata pelajaran tersedia
                                saat sel memiliki status.
                            </p>
                        </section>
                    )}
                </div>
            </main>
        </>
    );
}
