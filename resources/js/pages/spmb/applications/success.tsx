import { Head, Link } from '@inertiajs/react';
import spmb from '@/routes/spmb';

type Props = {
    application: {
        application_number: string;
        intended_program: string;
        status: string;
    };
};
export default function Success({ application }: Props) {
    return (
        <>
            <Head title="Pendaftaran berhasil" />
            <main className="mx-auto max-w-xl px-5 py-20 text-center">
                <h1 className="text-3xl font-bold">Pendaftaran berhasil</h1>
                <p className="mt-3 text-slate-600">
                    Simpan nomor pendaftaran untuk memeriksa status Anda.
                </p>
                <p className="mt-6 rounded-xl bg-slate-100 p-5 text-2xl font-bold">
                    {application.application_number}
                </p>
                <p className="mt-4">
                    {application.intended_program} · Menunggu verifikasi
                </p>
                <Link
                    href={spmb.entry.url({
                        query: {
                            application_number: application.application_number,
                        },
                    })}
                    className="mt-8 inline-block text-blue-700 underline"
                >
                    Cek status pendaftaran
                </Link>
            </main>
        </>
    );
}
