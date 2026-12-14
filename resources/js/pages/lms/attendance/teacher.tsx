import { Head, Link, router, useForm } from '@inertiajs/react';
import QRCode from 'qrcode';
import { useEffect, useMemo, useState, type FormEvent } from 'react';
import lms from '@/routes/lms';

type AttendanceStatus = 'present' | 'excused' | 'sick' | 'absent';
type StudentRow = {
    id: number;
    nis: string;
    name: string;
    status: AttendanceStatus;
    source: 'qr' | 'manual' | null;
    note: string;
};
type Props = {
    assignment: {
        id: number;
        subject_name: string;
        class_name: string;
        academic_year: string;
        semester: string;
    };
    date: string;
    isToday: boolean;
    session: {
        isOpen: boolean;
        closesAt: string | null;
        qrUrl: string | null;
    } | null;
    students: StudentRow[];
    statusMessage: string | null;
};

const statuses: { value: AttendanceStatus; label: string }[] = [
    { value: 'present', label: 'Hadir' },
    { value: 'excused', label: 'Izin' },
    { value: 'sick', label: 'Sakit' },
    { value: 'absent', label: 'Alpa' },
];

export default function TeacherAttendance({
    assignment,
    date,
    isToday,
    session,
    students,
    statusMessage,
}: Props) {
    const [search, setSearch] = useState('');
    const [qrImage, setQrImage] = useState<string | null>(null);
    const [qrError, setQrError] = useState<string | null>(null);
    const { data, setData, post, processing, errors } = useForm({
        date,
        status: Object.fromEntries(
            students.map((student) => [student.id, student.status]),
        ) as Record<number, AttendanceStatus>,
        notes: Object.fromEntries(
            students.map((student) => [student.id, student.note]),
        ) as Record<number, string>,
    });
    const totals = useMemo(
        () =>
            statuses.reduce(
                (counts, status) => {
                    counts[status.value] = Object.values(data.status).filter(
                        (value) => value === status.value,
                    ).length;
                    return counts;
                },
                {} as Record<AttendanceStatus, number>,
            ),
        [data.status],
    );
    useEffect(() => {
        if (!isToday || !session?.isOpen) {
            setQrImage(null);
            return;
        }

        let cancelled = false;
        const refreshQr = async () => {
            try {
                const response = await fetch(
                    lms.teacher.attendance.qr.url(assignment.id),
                    {
                        headers: { Accept: 'application/json' },
                        cache: 'no-store',
                        credentials: 'same-origin',
                    },
                );
                if (!response.ok) {
                    throw new Error('Tidak dapat memuat kode QR.');
                }

                const result: { active: boolean; url?: string } =
                    await response.json();
                if (!result.active || !result.url) {
                    return;
                }

                const image = await QRCode.toDataURL(result.url, {
                    width: 256,
                    margin: 2,
                    errorCorrectionLevel: 'M',
                });
                if (!cancelled) {
                    setQrImage(image);
                    setQrError(null);
                }
            } catch {
                if (!cancelled) {
                    setQrError('Kode QR gagal dimuat. Coba segarkan halaman.');
                }
            }
        };

        void refreshQr();
        const interval = window.setInterval(refreshQr, 25_000);
        return () => {
            cancelled = true;
            window.clearInterval(interval);
        };
    }, [assignment.id, isToday, session?.isOpen]);

    const visibleStudents = students.filter((student) =>
        `${student.name} ${student.nis}`
            .toLowerCase()
            .includes(search.toLowerCase()),
    );

    function updateStatus(studentId: number, status: AttendanceStatus) {
        setData('status', { ...data.status, [studentId]: status });
    }

    function updateNote(studentId: number, note: string) {
        setData('notes', { ...data.notes, [studentId]: note });
    }

    function saveAttendance(event: FormEvent) {
        event.preventDefault();
        post(lms.teacher.attendance.manual.url(assignment.id), {
            preserveScroll: true,
        });
    }

    return (
        <>
            <Head title={`Presensi ${assignment.subject_name}`} />
            <main className="mx-auto min-h-screen max-w-7xl space-y-7 px-5 py-9 text-slate-950 dark:text-slate-100">
                <header className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <Link
                            href={lms.entry.url()}
                            className="text-sm font-medium text-blue-700 hover:underline dark:text-blue-300"
                        >
                            ← Dashboard LMS
                        </Link>
                        <h1 className="mt-3 text-3xl font-bold">
                            Presensi siswa
                        </h1>
                        <p className="mt-2 text-slate-600 dark:text-slate-400">
                            {assignment.subject_name} · {assignment.class_name}{' '}
                            · {assignment.academic_year} · {assignment.semester}
                        </p>
                    </div>
                </header>

                {statusMessage && (
                    <p
                        role="status"
                        className="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
                    >
                        {statusMessage}
                    </p>
                )}

                <section className="grid gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(18rem,1fr)]">
                    <article className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 className="text-lg font-semibold">
                                    {isToday
                                        ? 'Sesi presensi hari ini'
                                        : 'Melihat tanggal sebelumnya'}
                                </h2>
                                <p className="mt-1 text-sm text-slate-500">
                                    {isToday
                                        ? session?.isOpen
                                            ? 'QR dinamis aktif, siswa dapat memindai.'
                                            : 'Buka sesi agar siswa dapat memindai QR.'
                                        : 'QR hanya tersedia untuk tanggal hari ini.'}
                                </p>
                            </div>
                            {isToday && (
                                <div className="flex gap-2">
                                    {!session?.isOpen ? (
                                        <button
                                            type="button"
                                            disabled={processing}
                                            onClick={() =>
                                                router.post(
                                                    lms.teacher.attendance.open.url(
                                                        assignment.id,
                                                    ),
                                                    {},
                                                    { preserveScroll: true },
                                                )
                                            }
                                            className="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 disabled:opacity-60"
                                        >
                                            Buka sesi
                                        </button>
                                    ) : (
                                        <button
                                            type="button"
                                            disabled={processing}
                                            onClick={() =>
                                                router.post(
                                                    lms.teacher.attendance.close.url(
                                                        assignment.id,
                                                    ),
                                                    {},
                                                    { preserveScroll: true },
                                                )
                                            }
                                            className="rounded-lg bg-rose-700 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-800 disabled:opacity-60"
                                        >
                                            Tutup sesi
                                        </button>
                                    )}
                                </div>
                            )}
                        </div>
                        {isToday && session?.isOpen && (
                            <div className="mt-5 flex flex-col items-center rounded-xl bg-slate-50 p-5 dark:bg-slate-800">
                                {qrImage ? (
                                    <img
                                        src={qrImage}
                                        alt={`QR presensi ${assignment.subject_name} kelas ${assignment.class_name}`}
                                        className="size-64 rounded-lg bg-white p-2"
                                    />
                                ) : (
                                    <p
                                        role={qrError ? 'alert' : 'status'}
                                        className="flex size-64 items-center justify-center text-center text-sm text-slate-500"
                                    >
                                        {qrError ?? 'Membuat QR dinamis…'}
                                    </p>
                                )}
                                <p className="mt-3 max-w-md text-center text-xs text-slate-600 dark:text-slate-300">
                                    Kode berubah berkala. Minta siswa memindai
                                    dari akun LMS dan jangan membagikan
                                    tangkapan layar.
                                </p>
                            </div>
                        )}
                    </article>

                    <article className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <h2 className="font-semibold">Ringkasan</h2>
                        <p className="mt-1 text-sm text-slate-500">
                            {students.length} siswa · {date}
                        </p>
                        <div className="mt-4 grid grid-cols-2 gap-3">
                            {statuses.map((status) => (
                                <div
                                    key={status.value}
                                    className="rounded-xl bg-slate-50 p-3 dark:bg-slate-800"
                                >
                                    <p className="text-xs text-slate-500">
                                        {status.label}
                                    </p>
                                    <p className="mt-1 text-2xl font-bold">
                                        {totals[status.value]}
                                    </p>
                                </div>
                            ))}
                        </div>
                    </article>
                </section>

                <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <form onSubmit={saveAttendance}>
                        <div className="flex flex-col gap-4 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800">
                            <div>
                                <h2 className="text-lg font-semibold">
                                    Presensi manual
                                </h2>
                                <p className="mt-1 text-sm text-slate-500">
                                    Pilih status siswa, tambahkan catatan jika
                                    diperlukan, lalu simpan.
                                </p>
                            </div>
                            <input
                                type="date"
                                aria-label="Tanggal presensi"
                                max={new Date().toISOString().slice(0, 10)}
                                value={data.date}
                                onChange={(event) => {
                                    const nextDate = event.target.value;
                                    setData('date', nextDate);
                                    router.get(
                                        lms.teacher.attendance.index.url(
                                            assignment.id,
                                        ),
                                        { date: nextDate },
                                    );
                                }}
                                className="rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800"
                            />
                        </div>
                        {errors.status && (
                            <p
                                role="alert"
                                className="px-5 pt-4 text-sm text-rose-700"
                            >
                                {errors.status}
                            </p>
                        )}
                        <div className="flex items-center gap-3 px-5 pt-4">
                            <label htmlFor="student-search" className="sr-only">
                                Cari siswa
                            </label>
                            <input
                                id="student-search"
                                type="search"
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Cari nama atau NIS"
                                className="w-full max-w-sm rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800"
                            />
                        </div>
                        <div className="mt-4 overflow-x-auto">
                            <table className="w-full min-w-[760px] text-left text-sm">
                                <thead className="bg-slate-50 text-xs tracking-wide text-slate-500 uppercase dark:bg-slate-800">
                                    <tr>
                                        <th className="px-5 py-3">Siswa</th>
                                        <th className="px-5 py-3">Status</th>
                                        <th className="px-5 py-3">Catatan</th>
                                        <th className="px-5 py-3">Sumber</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {visibleStudents.map((student) => (
                                        <tr
                                            key={student.id}
                                            className="border-t border-slate-100 dark:border-slate-800"
                                        >
                                            <td className="px-5 py-3">
                                                <p className="font-semibold">
                                                    {student.name}
                                                </p>
                                                <p className="text-xs text-slate-500">
                                                    NIS {student.nis}
                                                </p>
                                            </td>
                                            <td className="px-5 py-3">
                                                <label
                                                    className="sr-only"
                                                    htmlFor={`status-${student.id}`}
                                                >
                                                    Status {student.name}
                                                </label>
                                                <select
                                                    id={`status-${student.id}`}
                                                    value={
                                                        data.status[student.id]
                                                    }
                                                    onChange={(event) =>
                                                        updateStatus(
                                                            student.id,
                                                            event.target
                                                                .value as AttendanceStatus,
                                                        )
                                                    }
                                                    className="rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-slate-800"
                                                >
                                                    {statuses.map((status) => (
                                                        <option
                                                            key={status.value}
                                                            value={status.value}
                                                        >
                                                            {status.label}
                                                        </option>
                                                    ))}
                                                </select>
                                            </td>
                                            <td className="px-5 py-3">
                                                <label
                                                    className="sr-only"
                                                    htmlFor={`note-${student.id}`}
                                                >
                                                    Catatan {student.name}
                                                </label>
                                                <input
                                                    id={`note-${student.id}`}
                                                    maxLength={500}
                                                    value={
                                                        data.notes[student.id]
                                                    }
                                                    onChange={(event) =>
                                                        updateNote(
                                                            student.id,
                                                            event.target.value,
                                                        )
                                                    }
                                                    placeholder="Opsional"
                                                    className="w-full rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-slate-800"
                                                />
                                            </td>
                                            <td className="px-5 py-3 text-xs text-slate-500">
                                                {student.source === 'qr'
                                                    ? 'QR'
                                                    : student.source ===
                                                        'manual'
                                                      ? 'Manual'
                                                      : 'Belum dicatat'}
                                            </td>
                                        </tr>
                                    ))}
                                    {visibleStudents.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan={4}
                                                className="px-5 py-12 text-center text-slate-500"
                                            >
                                                {students.length
                                                    ? 'Tidak ada siswa yang cocok.'
                                                    : 'Belum ada siswa aktif di kelas ini.'}
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                        <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 p-5 dark:border-slate-800">
                            <p className="text-xs text-slate-500">
                                Siswa tanpa catatan baru ditandai Alpa saat
                                perubahan disimpan.
                            </p>
                            <button
                                type="submit"
                                disabled={processing || students.length === 0}
                                className="rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-800 disabled:opacity-50"
                            >
                                {processing ? 'Menyimpan…' : 'Simpan presensi'}
                            </button>
                        </div>
                    </form>
                </section>
            </main>
        </>
    );
}
