import { Head, Link } from '@inertiajs/react';
import pkl from '@/routes/pkl';

type Placement = {
    id: number;
    starts_at: string;
    ends_at: string;
    academic_year: string;
    student: {
        name: string;
        nis: string;
        class_name: string | null;
    };
    workplace: { name: string; address: string };
    supervisor: { name: string } | null;
};

export default function Recommendation({
    placement,
    letterNumber,
    issuedAt,
}: {
    placement: Placement;
    letterNumber: string;
    issuedAt: string;
}) {
    return (
        <>
            <Head title={`Surat Rekomendasi PKL ${placement.student.name}`} />
            <main className="min-h-screen bg-slate-100 px-4 py-8 text-slate-950 dark:bg-slate-950 dark:text-slate-100 print:bg-white print:p-0 print:dark:text-black">
                <div className="mx-auto mb-5 flex max-w-4xl justify-between print:hidden">
                    <Link
                        className="text-sm font-medium text-blue-700 dark:text-blue-300"
                        href={pkl.admin.placements.index.url()}
                    >
                        ← Kembali ke penempatan
                    </Link>
                    <button
                        className="rounded-lg bg-blue-700 px-4 py-2 font-semibold text-white"
                        onClick={() => window.print()}
                        type="button"
                    >
                        Cetak / Simpan PDF
                    </button>
                </div>
                <article className="mx-auto max-w-4xl bg-white p-10 text-black shadow-sm sm:p-16 print:max-w-none print:p-12 print:shadow-none">
                    <header className="border-b-4 border-double border-black pb-4 text-center">
                        <h1 className="text-2xl font-bold">
                            SMK YADIKA SOREANG
                        </h1>
                        <p className="font-semibold">
                            Program Keahlian Pengembangan Perangkat Lunak dan
                            Gim (PPLG)
                        </p>
                        <p className="text-sm">
                            Soreang, Kabupaten Bandung, Jawa Barat
                        </p>
                    </header>
                    <h2 className="mt-8 text-center text-lg font-bold underline">
                        SURAT REKOMENDASI PRAKTIK KERJA LAPANGAN (PKL)
                    </h2>
                    <p className="mt-1 text-center">Nomor: {letterNumber}</p>
                    <p className="mt-8 leading-relaxed">
                        Yang bertanda tangan di bawah ini, Kepala Program
                        Keahlian PPLG SMK Yadika Soreang, dengan ini
                        merekomendasikan siswa berikut untuk melaksanakan
                        Praktik Kerja Lapangan (PKL):
                    </p>
                    <table className="my-6 w-full border-separate border-spacing-y-2">
                        <tbody>
                            <tr>
                                <td className="w-52">Nama Siswa</td>
                                <td>: {placement.student.name}</td>
                            </tr>
                            <tr>
                                <td>NIS</td>
                                <td>: {placement.student.nis}</td>
                            </tr>
                            <tr>
                                <td>Kelas</td>
                                <td>: {placement.student.class_name ?? '—'}</td>
                            </tr>
                            <tr>
                                <td>Tempat PKL</td>
                                <td>: {placement.workplace.name}</td>
                            </tr>
                            <tr>
                                <td>Alamat</td>
                                <td>: {placement.workplace.address}</td>
                            </tr>
                            <tr>
                                <td>Guru Pembimbing</td>
                                <td>: {placement.supervisor?.name ?? '—'}</td>
                            </tr>
                            <tr>
                                <td>Periode</td>
                                <td>
                                    : {placement.starts_at.slice(0, 10)} s.d.{' '}
                                    {placement.ends_at.slice(0, 10)}
                                </td>
                            </tr>
                            <tr>
                                <td>Tahun Ajaran</td>
                                <td>: {placement.academic_year}</td>
                            </tr>
                        </tbody>
                    </table>
                    <p className="leading-relaxed">
                        Surat ini diterbitkan setelah penempatan disetujui untuk
                        dipergunakan sebagaimana mestinya.
                    </p>
                    <div className="mt-16 text-right">
                        <p>Soreang, {issuedAt}</p>
                        <p>Kepala Program Keahlian PPLG</p>
                        <p className="mt-20 font-bold underline">
                            ____________________________
                        </p>
                    </div>
                </article>
            </main>
        </>
    );
}
