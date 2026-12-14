import { Head, Link, router } from '@inertiajs/react';
import { useEffect, useRef, useState, type FormEvent } from 'react';
import lms from '@/routes/lms';

type Props = { student: { name: string; className: string | null } };
type DetectedCode = { rawValue: string };
type Detector = {
    detect: (source: HTMLVideoElement) => Promise<DetectedCode[]>;
};
type DetectorConstructor = new (options: { formats: string[] }) => Detector;

export default function AttendanceCamera({ student }: Props) {
    const videoRef = useRef<HTMLVideoElement>(null);
    const submittingRef = useRef(false);
    const [message, setMessage] = useState(
        'Izinkan akses kamera, lalu arahkan ke QR guru.',
    );
    const [tokenInput, setTokenInput] = useState('');
    const [isSubmitting, setIsSubmitting] = useState(false);

    useEffect(() => {
        let stopped = false;
        let stream: MediaStream | null = null;
        let frame = 0;
        let detecting = false;
        const DetectorApi = (
            window as Window & { BarcodeDetector?: DetectorConstructor }
        ).BarcodeDetector;

        if (!DetectorApi || !navigator.mediaDevices?.getUserMedia) {
            setMessage(
                'Pemindai kamera belum didukung browser ini. Tempel tautan QR pada kolom di bawah.',
            );
            return;
        }

        const detector = new DetectorApi({ formats: ['qr_code'] });
        async function readFrame() {
            if (
                stopped ||
                detecting ||
                !videoRef.current ||
                videoRef.current.readyState < HTMLMediaElement.HAVE_CURRENT_DATA
            ) {
                if (!stopped) frame = requestAnimationFrame(readFrame);
                return;
            }

            detecting = true;
            try {
                const codes = await detector.detect(videoRef.current);
                if (codes[0]?.rawValue) {
                    setTokenInput(codes[0].rawValue);
                    await submitToken(codes[0].rawValue);
                    return;
                }
            } catch {
                // Continue scanning while the camera is active.
            } finally {
                detecting = false;
            }

            if (!stopped) frame = requestAnimationFrame(readFrame);
        }

        void navigator.mediaDevices
            .getUserMedia({
                video: { facingMode: 'environment' },
                audio: false,
            })
            .then(async (cameraStream) => {
                if (stopped) {
                    cameraStream.getTracks().forEach((track) => track.stop());
                    return;
                }
                stream = cameraStream;
                if (videoRef.current) {
                    videoRef.current.srcObject = cameraStream;
                    await videoRef.current.play();
                    setMessage('Kamera aktif. Arahkan ke QR dinamis guru.');
                    frame = requestAnimationFrame(readFrame);
                }
            })
            .catch(() => {
                setMessage(
                    'Kamera tidak dapat dibuka. Izinkan akses kamera atau tempel tautan QR di bawah.',
                );
            });

        return () => {
            stopped = true;
            cancelAnimationFrame(frame);
            stream?.getTracks().forEach((track) => track.stop());
        };
    }, []);

    async function submitToken(value: string) {
        if (submittingRef.current) return;
        const scanToken = tokenFromValue(value);
        if (!scanToken) {
            setMessage(
                'Tautan QR tidak valid. Gunakan tautan yang tampil di layar guru.',
            );
            return;
        }

        submittingRef.current = true;
        setIsSubmitting(true);
        setMessage('QR dikenali. Sedang menyimpan presensi…');
        router.post(
            lms.student.attendance.scan.url(scanToken),
            {},
            {
                onError: () =>
                    setMessage('Presensi gagal diproses. Coba pindai lagi.'),
                onFinish: () => {
                    submittingRef.current = false;
                    setIsSubmitting(false);
                },
            },
        );
    }

    function submitManual(event: FormEvent) {
        event.preventDefault();
        void submitToken(tokenInput);
    }

    return (
        <>
            <Head title="Presensi Sekarang" />
            <main className="mx-auto min-h-screen max-w-3xl space-y-7 px-5 py-10 text-slate-950 dark:text-slate-100">
                <header>
                    <Link
                        href={lms.student.attendance.history.url()}
                        className="text-sm font-medium text-blue-700 hover:underline dark:text-blue-300"
                    >
                        ← Riwayat presensi
                    </Link>
                    <h1 className="mt-3 text-3xl font-bold">
                        Presensi sekarang
                    </h1>
                    <p className="mt-2 text-slate-600 dark:text-slate-400">
                        {student.name}
                        {student.className
                            ? ` · Kelas ${student.className}`
                            : ''}
                    </p>
                </header>

                <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div className="overflow-hidden rounded-xl bg-slate-950">
                        <video
                            ref={videoRef}
                            muted
                            playsInline
                            aria-label="Kamera pemindai QR presensi"
                            className="aspect-square w-full object-cover"
                        />
                    </div>
                    <p
                        role="status"
                        className="text-sm text-slate-600 dark:text-slate-300"
                    >
                        {message}
                    </p>
                    <form onSubmit={submitManual} className="space-y-2">
                        <label
                            htmlFor="attendance-qr-value"
                            className="text-sm font-semibold"
                        >
                            Atau tempel tautan QR
                        </label>
                        <div className="flex flex-col gap-2 sm:flex-row">
                            <input
                                id="attendance-qr-value"
                                value={tokenInput}
                                onChange={(event) =>
                                    setTokenInput(event.target.value)
                                }
                                className="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-slate-800"
                                placeholder="https://…/lms/student/attendance/scan/…"
                            />
                            <button
                                type="submit"
                                disabled={isSubmitting || !tokenInput}
                                className="rounded-lg bg-blue-700 px-4 py-2 font-semibold text-white disabled:opacity-50"
                            >
                                {isSubmitting ? 'Memproses…' : 'Kirim presensi'}
                            </button>
                        </div>
                    </form>
                </section>

                <aside className="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm leading-6 text-blue-950">
                    Pastikan izin kamera aktif dan pindai QR yang sedang
                    ditampilkan guru. Kode QR diperbarui berkala dan tidak bisa
                    digunakan dari tangkapan layar lama.
                </aside>
            </main>
        </>
    );
}

function tokenFromValue(value: string): string | null {
    try {
        const url = new URL(value, window.location.origin);
        const match = url.pathname.match(
            /^\/lms\/student\/attendance\/scan\/([^/]+)$/,
        );

        return match ? decodeURIComponent(match[1]) : null;
    } catch {
        return null;
    }
}
