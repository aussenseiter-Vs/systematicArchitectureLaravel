import { Head, Link, router } from '@inertiajs/react';
import lms from '@/routes/lms';

type AttendanceRecordRow = {
    id: number;
    attendance_date: string;
    status: 'present' | 'excused' | 'sick' | 'absent';
    source: 'qr' | 'manual';
    note: string | null;
    updated_at: string;
    teaching_assignment: {
        subject_name: string;
        class_name: string;
        teacher: { name: string } | null;
    };
};

type Props = {
    statistics: {
        total: number;
        present: number;
        excused: number;
        sick: number;
        absent: number;
        qr: number;
    };
    filters: { status: string | null; assignmentId: number | null };
    assignments: { id: number; subjectName: string }[];
    attendance: {
        data: AttendanceRecordRow[];
        current_page: number;
        last_page: number;
        total: number;
        links: { url: string | null; label: string; active: boolean }[];
    };
};

const statusNames: { [key: string]: string } = {
    present: 'Hadir',
    excused: 'Izin',
    sick: 'Sakit',
    absent: 'Alpa',
};

export default function AttendanceHistory({
    statistics,
    filters,
    assignments,
    attendance,
}: Props) {
    function filter(status: string | null, assignmentId: number | null) {
        router.get(
            lms.student.attendance.history.url(),
            {
                status: status ?? undefined,
                assignment_id: assignmentId ?? undefined,
            },
            { preserveState: true, preserveScroll: true },
        );
    }

    return (
        <>
            <Head title="Riwayat Presensi" />
            <main className="mx-auto min-h-screen max-w-7xl space-y-7 px-5 py-10 text-slate-950 dark:text-slate-100">
                <header>
                    <h1 className="text-3xl font-bold">Riwayat presensi</h1>
                    <p className="mt-2 text-slate-600 dark:text-slate-400">
                        Rekap kehadiran pribadi di semua mata pelajaran kelas.
                    </p>
                </header>

                <section
                    aria-label="Ringkasan presensi"
                    className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"
                >
                    {[
                        ['Persentase hadir', `${percentage(statistics)}%`],
                        ['Total tercatat', statistics.total],
                        [
                            'Rincian hadir / izin / sakit / alpa',
                            `${statistics.present} / ${statistics.excused} / ${statistics.sick} / ${statistics.absent}`,
                        ],
                        ['Tercatat melalui QR', statistics.qr],
                    ].map(([label, value]) => (
                        <article
                            key={label}
                            className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
                        >
                            <p className="text-xs text-slate-500">{label}</p>
                            <p className="mt-2 text-2xl font-bold">{value}</p>
                        </article>
                    ))}
                </section>

                <section className="flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                    <label htmlFor="assignment-filter" className="sr-only">
                        Filter mata pelajaran
                    </label>
                    <select
                        id="assignment-filter"
                        value={filters.assignmentId ?? ''}
                        onChange={(event) =>
                            filter(
                                filters.status,
                                event.target.value
                                    ? Number(event.target.value)
                                    : null,
                            )
                        }
                        className="rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800"
                    >
                        <option value="">Semua mata pelajaran</option>
                        {assignments.map((assignment) => (
                            <option key={assignment.id} value={assignment.id}>
                                {assignment.subjectName}
                            </option>
                        ))}
                    </select>
                    {[
                        ['Semua', null],
                        ...Object.entries(statusNames).map(([key, label]) => [
                            label,
                            key,
                        ]),
                    ].map(([label, status]) => (
                        <button
                            key={String(status ?? 'all')}
                            type="button"
                            aria-pressed={filters.status === status}
                            onClick={() =>
                                filter(
                                    status as string | null,
                                    filters.assignmentId,
                                )
                            }
                            className={`rounded-full px-3 py-1.5 text-xs font-semibold ${filters.status === status ? 'bg-blue-700 text-white' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200'}`}
                        >
                            {label}
                        </button>
                    ))}
                </section>

                <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                    {attendance.data.length ? (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[680px] text-left text-sm">
                                <thead className="bg-slate-50 text-xs tracking-wide text-slate-500 uppercase dark:bg-slate-800">
                                    <tr>
                                        <th className="px-5 py-3">Tanggal</th>
                                        <th className="px-5 py-3">
                                            Mata pelajaran
                                        </th>
                                        <th className="px-5 py-3">Guru</th>
                                        <th className="px-5 py-3">Status</th>
                                        <th className="px-5 py-3">Metode</th>
                                        <th className="px-5 py-3">Catatan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {attendance.data.map((record) => (
                                        <tr
                                            key={record.id}
                                            className="border-t border-slate-100 dark:border-slate-800"
                                        >
                                            <td className="px-5 py-3">
                                                {new Date(
                                                    `${record.attendance_date}T00:00:00`,
                                                ).toLocaleDateString('id-ID')}
                                                <p className="text-xs text-slate-500">
                                                    {new Date(
                                                        record.updated_at,
                                                    ).toLocaleTimeString(
                                                        'id-ID',
                                                        {
                                                            hour: '2-digit',
                                                            minute: '2-digit',
                                                        },
                                                    )}
                                                </p>
                                            </td>
                                            <td className="px-5 py-3 font-medium">
                                                {
                                                    record.teaching_assignment
                                                        .subject_name
                                                }
                                                <p className="text-xs text-slate-500">
                                                    {
                                                        record
                                                            .teaching_assignment
                                                            .class_name
                                                    }
                                                </p>
                                            </td>
                                            <td className="px-5 py-3">
                                                {record.teaching_assignment
                                                    .teacher?.name ?? '—'}
                                            </td>
                                            <td className="px-5 py-3">
                                                {statusNames[record.status]}
                                            </td>
                                            <td className="px-5 py-3">
                                                {record.source === 'qr'
                                                    ? 'QR'
                                                    : 'Dicatat guru'}
                                            </td>
                                            <td className="px-5 py-3 text-slate-500">
                                                {record.note || '—'}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <p className="px-5 py-12 text-center text-sm text-slate-500">
                            Belum ada presensi untuk pilihan filter ini.
                        </p>
                    )}
                    {attendance.last_page > 1 && (
                        <nav
                            aria-label="Halaman riwayat presensi"
                            className="flex flex-wrap justify-center gap-2 border-t border-slate-200 p-4 dark:border-slate-800"
                        >
                            {attendance.links.map((link) => (
                                <button
                                    key={link.label}
                                    type="button"
                                    disabled={!link.url}
                                    onClick={() =>
                                        link.url && router.visit(link.url)
                                    }
                                    className={`rounded-lg px-3 py-2 text-xs ${link.active ? 'bg-blue-700 text-white' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200'} disabled:opacity-40`}
                                    dangerouslySetInnerHTML={{
                                        __html: link.label,
                                    }}
                                />
                            ))}
                        </nav>
                    )}
                </section>
                <Link
                    href={lms.student.attendance.camera.url()}
                    className="inline-flex rounded-lg bg-blue-700 px-5 py-3 font-semibold text-white hover:bg-blue-800"
                >
                    Presensi sekarang
                </Link>
            </main>
        </>
    );
}

function percentage(statistics: Props['statistics']): string {
    return statistics.total === 0
        ? '0'
        : ((statistics.present / statistics.total) * 100).toFixed(1);
}
