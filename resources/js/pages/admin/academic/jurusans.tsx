import { Form, Head } from '@inertiajs/react';
import AdminLayout from '@/components/admin-layout';
import admin from '@/routes/admin';

type Row = {
    id: number;
    kode: string;
    nama: string;
    deskripsi: string | null;
    kelas_count: number;
};
type Props = { jurusans: { data: Row[]; total: number } };
const input =
    'rounded-lg border border-slate-300 bg-white px-3 py-2 dark:border-slate-700 dark:bg-slate-950';

export default function Jurusans({ jurusans }: Props) {
    return (
        <AdminLayout title="Kelola Jurusan">
            <Head title="Kelola Jurusan" />
            <div className="grid gap-6 lg:grid-cols-[minmax(260px,1fr)_2fr]">
                <Form
                    {...admin.jurusans.store.form()}
                    resetOnSuccess
                    className="grid content-start gap-3 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900"
                >
                    {({ processing, errors }) => (
                        <>
                            <h2 className="text-lg font-bold">
                                Tambah jurusan
                            </h2>
                            <input
                                className={input}
                                name="kode"
                                placeholder="Kode (mis. PPLG)"
                                maxLength={10}
                                required
                            />
                            <input
                                className={input}
                                name="nama"
                                placeholder="Nama jurusan"
                                required
                            />
                            <textarea
                                className={input}
                                name="deskripsi"
                                placeholder="Deskripsi (opsional)"
                            />
                            {Object.values(errors).map((error) => (
                                <p className="text-sm text-red-600" key={error}>
                                    {error}
                                </p>
                            ))}
                            <button
                                disabled={processing}
                                className="rounded-lg bg-blue-700 px-4 py-2 font-semibold text-white"
                            >
                                Simpan jurusan
                            </button>
                        </>
                    )}
                </Form>
                <section className="overflow-x-auto rounded-2xl bg-white shadow-sm dark:bg-slate-900">
                    <h2 className="p-5 text-lg font-bold">
                        {jurusans.total} jurusan
                    </h2>
                    {jurusans.data.length ? (
                        <table className="w-full text-left text-sm">
                            <thead>
                                <tr className="bg-slate-50 dark:bg-slate-800">
                                    <th className="p-3">Kode</th>
                                    <th className="p-3">Nama</th>
                                    <th className="p-3">Kelas</th>
                                    <th className="p-3">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                {jurusans.data.map((row) => (
                                    <tr
                                        className="border-t dark:border-slate-800"
                                        key={row.id}
                                    >
                                        <td className="p-3 font-semibold">
                                            {row.kode}
                                        </td>
                                        <td className="p-3">{row.nama}</td>
                                        <td className="p-3">
                                            {row.kelas_count}
                                        </td>
                                        <td className="flex gap-2 p-3">
                                            <Form
                                                {...admin.jurusans.update.form(
                                                    row.id,
                                                )}
                                                className="flex gap-1"
                                            >
                                                {({ processing }) => (
                                                    <>
                                                        <input
                                                            className={`${input} w-24`}
                                                            name="kode"
                                                            defaultValue={
                                                                row.kode
                                                            }
                                                            required
                                                        />
                                                        <input
                                                            className={`${input} min-w-28`}
                                                            name="nama"
                                                            defaultValue={
                                                                row.nama
                                                            }
                                                            required
                                                        />
                                                        <input
                                                            type="hidden"
                                                            name="deskripsi"
                                                            value={
                                                                row.deskripsi ??
                                                                ''
                                                            }
                                                        />
                                                        <button
                                                            disabled={
                                                                processing
                                                            }
                                                            className="text-blue-700"
                                                        >
                                                            Simpan
                                                        </button>
                                                    </>
                                                )}
                                            </Form>
                                            <Form
                                                {...admin.jurusans.destroy.form(
                                                    row.id,
                                                )}
                                            >
                                                <button
                                                    className="text-red-700"
                                                    type="submit"
                                                >
                                                    Hapus
                                                </button>
                                            </Form>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    ) : (
                        <p className="p-6 text-slate-500">Belum ada jurusan.</p>
                    )}
                </section>
            </div>
        </AdminLayout>
    );
}
