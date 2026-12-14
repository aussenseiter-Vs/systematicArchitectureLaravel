import { Head, Link } from '@inertiajs/react';
import lms from '@/routes/lms';

type Props = {
    result: {
        success: boolean;
        message: string;
        recordedAt?: string;
    } | null;
};

export default function AttendanceResult({ result }: Props) {
    return (
        <>
            <Head title="Hasil Presensi" />
            <main className="mx-auto flex min-h-screen max-w-xl items-center px-5 py-12">
                <section className="w-full rounded-3xl border border-slate-200 bg-white p-8 text-center shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <span className="text-5xl" aria-hidden="true">
                        {result?.success ? '✓' : '×'}
                    </span>
                    <h1 className="mt-4 text-2xl font-bold">
                        {result?.success
                            ? 'Presensi berhasil'
                            : 'Presensi belum tercatat'}
                    </h1>
                    <p className="mt-3 text-slate-600 dark:text-slate-400">
                        {result?.message ??
                            'Belum ada hasil pemindaian. Pindai QR yang sedang aktif.'}
                    </p>
                    {result?.recordedAt && (
                        <p className="mt-2 text-sm text-slate-500">
                            Tercatat{' '}
                            {new Date(result.recordedAt).toLocaleTimeString(
                                'id-ID',
                                { hour: '2-digit', minute: '2-digit' },
                            )}
                        </p>
                    )}
                    <div className="mt-7 flex flex-wrap justify-center gap-3">
                        <Link
                            href={lms.student.attendance.camera.url()}
                            className="rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800"
                        >
                            Presensi lagi
                        </Link>
                        <Link
                            href={lms.student.attendance.history.url()}
                            className="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"
                        >
                            Riwayat
                        </Link>
                    </div>
                </section>
            </main>
        </>
    );
}
