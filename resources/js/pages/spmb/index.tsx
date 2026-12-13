import { Head, Link, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import spmb from '@/routes/spmb';

type Props = {
    filters: { application_number: string };
    result: {
        application_number: string;
        intended_program: string;
        status: string;
    } | null;
};

export default function SpmbIndex({ filters, result }: Props) {
    const [number, setNumber] = useState(filters.application_number);
    const statusLabels: Record<string, string> = {
        accepted: 'Diterima',
        rejected: 'Tidak diterima',
        pending: 'Menunggu verifikasi',
    };
    function submit(event: FormEvent) {
        event.preventDefault();
        router.get(
            spmb.entry.url(),
            { application_number: number },
            { preserveState: true },
        );
    }
    return (
        <>
            <Head title="SPMB - SMK Yadika Soreang" />
            <main className="mx-auto max-w-3xl px-5 py-16">
                <h1 className="text-3xl font-bold">Penerimaan Murid Baru</h1>
                <p className="mt-3 text-slate-600">
                    Ajukan pendaftaran secara daring atau periksa status
                    pengajuan.
                </p>
                <Link
                    href={spmb.applications.create.url()}
                    className="mt-6 inline-block rounded-lg bg-blue-700 px-5 py-3 font-semibold text-white"
                >
                    Daftar sekarang
                </Link>
                <section className="mt-12 rounded-2xl border p-6">
                    <h2 className="text-xl font-semibold">
                        Cek status pendaftaran
                    </h2>
                    <form onSubmit={submit} className="mt-4 flex gap-3">
                        <input
                            aria-label="Nomor pendaftaran"
                            value={number}
                            onChange={(e) => setNumber(e.target.value)}
                            className="min-w-0 flex-1 rounded border px-3 py-2"
                            placeholder="SPMB-XXXXXXXXXXXX"
                        />
                        <button className="rounded bg-slate-900 px-4 text-white">
                            Periksa
                        </button>
                    </form>
                    {filters.application_number && (
                        <p className="mt-4">
                            {result ? (
                                <>
                                    Nomor <b>{result.application_number}</b> —{' '}
                                    {result.intended_program} — Status:{' '}
                                    <b>
                                        {statusLabels[result.status] ??
                                            'Menunggu verifikasi'}
                                    </b>
                                </>
                            ) : (
                                'Nomor pendaftaran tidak ditemukan.'
                            )}
                        </p>
                    )}
                </section>
            </main>
        </>
    );
}
