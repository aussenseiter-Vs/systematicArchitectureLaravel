import { Link, usePoll } from '@inertiajs/react';
import AttendanceLayout, { type Filters } from './filters';
import admin from '@/routes/admin';

type Schedule = {
    id: number;
    teacher: string;
    subject: string;
    class_name: string;
    starts_at: string;
    ends_at: string;
    room: string | null;
    status: string;
    recorded: number;
    total: number;
};

export default function Monitoring({
    filters,
    classes,
    schedules,
    summary,
}: {
    filters: Filters;
    classes: string[];
    schedules: Schedule[];
    summary: Record<string, number>;
}) {
    usePoll(30_000, { only: ['schedules', 'summary'] });

    return (
        <AttendanceLayout filters={filters} classes={classes}>
            <p className="mb-4 text-sm text-slate-600 dark:text-slate-300">
                Data diperbarui otomatis setiap 30 detik. Waktu mengikuti zona
                waktu sekolah.
            </p>
            <div
                className="mb-6 flex flex-wrap gap-3"
                aria-label="Ringkasan presensi"
            >
                {[
                    'Belum buka',
                    'Terlewat',
                    'Aktif',
                    'Sudah dibuka',
                    'Belum waktunya',
                ].map((status) => (
                    <p className="rounded border p-3" key={status}>
                        {status}: <strong>{summary[status] ?? 0}</strong>
                    </p>
                ))}
            </div>
            <div className="overflow-x-auto rounded-xl bg-white p-4 dark:bg-slate-900">
                <table className="w-full text-left text-sm">
                    <caption className="mb-4 text-left text-lg font-bold">
                        Jadwal dan presensi {filters.date}
                    </caption>
                    <thead>
                        <tr>
                            {[
                                'Jam',
                                'Guru',
                                'Mapel · Kelas',
                                'Ruangan',
                                'Status',
                                'Tercatat / siswa aktif',
                                'Rekap',
                            ].map((heading) => (
                                <th scope="col" className="p-3" key={heading}>
                                    {heading}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {schedules.map((schedule) => (
                            <tr className="border-t" key={schedule.id}>
                                <td className="p-3 whitespace-nowrap">
                                    {schedule.starts_at}–{schedule.ends_at}
                                </td>
                                <td className="p-3">{schedule.teacher}</td>
                                <td className="p-3">
                                    {schedule.subject} · {schedule.class_name}
                                </td>
                                <td className="p-3">{schedule.room ?? '—'}</td>
                                <td className="p-3 font-semibold">
                                    {schedule.status}
                                </td>
                                <td className="p-3">
                                    {schedule.recorded} / {schedule.total}
                                </td>
                                <td className="p-3">
                                    <Link
                                        className="text-blue-700 underline dark:text-blue-300"
                                        href={admin.attendance.recap({
                                            query: {
                                                ...filters,
                                                month: filters.date.slice(0, 7),
                                                class_name: schedule.class_name,
                                            },
                                        })}
                                    >
                                        Detail siswa
                                    </Link>
                                </td>
                            </tr>
                        ))}
                        {schedules.length === 0 && (
                            <tr>
                                <td className="p-6 text-center" colSpan={7}>
                                    Tidak ada jadwal untuk tanggal dan periode
                                    ini.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>
        </AttendanceLayout>
    );
}
