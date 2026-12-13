import { Form, Head } from '@inertiajs/react';
import AdminLayout from '@/components/admin-layout';
import admin from '@/routes/admin';

type Department = { id: number; nama: string; kode: string };
type Row = {
    id: number;
    nama_kelas: string;
    tingkat: string;
    jurusan: Department;
};
type Props = { kelas: { data: Row[]; total: number }; jurusans: Department[] };
const input =
    'rounded-lg border border-slate-300 bg-white px-3 py-2 dark:border-slate-700 dark:bg-slate-950';

export default function Classes({ kelas, jurusans }: Props) {
    return (
        <AdminLayout title="Kelola Kelas">
            <Head title="Kelola Kelas" />
            <div className="grid gap-6 lg:grid-cols-[minmax(260px,1fr)_2fr]">
                <Form
                    {...admin.kelas.store.form()}
                    resetOnSuccess
                    className="grid content-start gap-3 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900"
                >
                    {({ processing, errors }) => (
                        <>
                            <h2 className="text-lg font-bold">Tambah kelas</h2>
                            <input
                                className={input}
                                name="nama_kelas"
                                placeholder="mis. XI PPLG 1"
                                required
                            />
                            <select
                                className={input}
                                name="tingkat"
                                required
                                defaultValue=""
                            >
                                <option value="" disabled>
                                    Pilih tingkat
                                </option>
                                {['X', 'XI', 'XII'].map((value) => (
                                    <option key={value}>{value}</option>
                                ))}
                            </select>
                            <select
                                className={input}
                                name="jurusan_id"
                                required
                                defaultValue=""
                            >
                                <option value="" disabled>
                                    Pilih jurusan
                                </option>
                                {jurusans.map((d) => (
                                    <option key={d.id} value={d.id}>
                                        {d.kode} — {d.nama}
                                    </option>
                                ))}
                            </select>
                            {Object.values(errors).map((error) => (
                                <p className="text-sm text-red-600" key={error}>
                                    {error}
                                </p>
                            ))}
                            <button
                                disabled={processing}
                                className="rounded-lg bg-blue-700 px-4 py-2 font-semibold text-white"
                            >
                                Simpan kelas
                            </button>
                        </>
                    )}
                </Form>
                <section className="overflow-x-auto rounded-2xl bg-white shadow-sm dark:bg-slate-900">
                    <h2 className="p-5 text-lg font-bold">
                        {kelas.total} kelas
                    </h2>
                    {kelas.data.length ? (
                        <table className="w-full text-left text-sm">
                            <thead>
                                <tr className="bg-slate-50 dark:bg-slate-800">
                                    <th className="p-3">Kelas</th>
                                    <th className="p-3">Jurusan</th>
                                    <th className="p-3">Ubah</th>
                                </tr>
                            </thead>
                            <tbody>
                                {kelas.data.map((row) => (
                                    <tr
                                        className="border-t dark:border-slate-800"
                                        key={row.id}
                                    >
                                        <td className="p-3">
                                            {row.nama_kelas}
                                        </td>
                                        <td className="p-3">
                                            {row.jurusan?.nama}
                                        </td>
                                        <td className="p-3">
                                            <div className="flex flex-wrap gap-2">
                                                <Form
                                                    {...admin.kelas.update.form(
                                                        row.id,
                                                    )}
                                                    className="flex gap-2"
                                                >
                                                    {() => (
                                                        <>
                                                            <input
                                                                className={`${input} w-28`}
                                                                name="nama_kelas"
                                                                defaultValue={
                                                                    row.nama_kelas
                                                                }
                                                                required
                                                            />
                                                            <select
                                                                className={
                                                                    input
                                                                }
                                                                name="tingkat"
                                                                defaultValue={
                                                                    row.tingkat
                                                                }
                                                            >
                                                                {[
                                                                    'X',
                                                                    'XI',
                                                                    'XII',
                                                                ].map((v) => (
                                                                    <option
                                                                        key={v}
                                                                    >
                                                                        {v}
                                                                    </option>
                                                                ))}
                                                            </select>
                                                            <select
                                                                className={
                                                                    input
                                                                }
                                                                name="jurusan_id"
                                                                defaultValue={
                                                                    row.jurusan
                                                                        .id
                                                                }
                                                            >
                                                                {jurusans.map(
                                                                    (d) => (
                                                                        <option
                                                                            key={
                                                                                d.id
                                                                            }
                                                                            value={
                                                                                d.id
                                                                            }
                                                                        >
                                                                            {
                                                                                d.kode
                                                                            }
                                                                        </option>
                                                                    ),
                                                                )}
                                                            </select>
                                                            <button className="text-blue-700">
                                                                Simpan
                                                            </button>
                                                        </>
                                                    )}
                                                </Form>
                                                <Form
                                                    {...admin.kelas.destroy.form(
                                                        row.id,
                                                    )}
                                                >
                                                    <button className="text-red-700">
                                                        Hapus
                                                    </button>
                                                </Form>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    ) : (
                        <p className="p-6 text-slate-500">Belum ada kelas.</p>
                    )}
                </section>
            </div>
        </AdminLayout>
    );
}
