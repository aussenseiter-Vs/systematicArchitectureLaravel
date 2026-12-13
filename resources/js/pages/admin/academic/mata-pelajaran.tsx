import { Form, Head } from '@inertiajs/react';
import AdminLayout from '@/components/admin-layout';
import admin from '@/routes/admin';

type Department = { id: number; nama: string; kode: string };
type Row = {
    id: number;
    kode: string;
    nama: string;
    jurusan: Department | null;
};
type Props = {
    mataPelajaran: { data: Row[]; total: number };
    jurusans: Department[];
};
const input =
    'rounded-lg border border-slate-300 bg-white px-3 py-2 dark:border-slate-700 dark:bg-slate-950';

export default function Subjects({ mataPelajaran, jurusans }: Props) {
    return (
        <AdminLayout title="Mata Pelajaran">
            <Head title="Mata Pelajaran" />
            <div className="mb-5 flex flex-wrap gap-3">
                <a
                    className="rounded-lg border px-4 py-2 text-sm font-semibold"
                    href={admin.mataPelajaran.template.url()}
                >
                    Unduh template CSV
                </a>
                <Form
                    {...admin.mataPelajaran.import.form()}
                    className="flex flex-wrap items-center gap-2"
                >
                    {({ processing, errors }) => (
                        <>
                            <input
                                className={input}
                                type="file"
                                name="file"
                                accept=".csv,.txt"
                                required
                            />
                            <button
                                disabled={processing}
                                className="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white"
                            >
                                Impor CSV
                            </button>
                            {errors.file && (
                                <span className="text-sm text-red-600">
                                    {errors.file}
                                </span>
                            )}
                        </>
                    )}
                </Form>
            </div>
            <div className="grid gap-6 lg:grid-cols-[minmax(260px,1fr)_2fr]">
                <Form
                    {...admin.mataPelajaran.store.form()}
                    resetOnSuccess
                    className="grid content-start gap-3 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900"
                >
                    {({ processing, errors }) => (
                        <>
                            <h2 className="text-lg font-bold">
                                Tambah mata pelajaran
                            </h2>
                            <input
                                className={input}
                                name="kode"
                                placeholder="Kode"
                                maxLength={20}
                                required
                            />
                            <input
                                className={input}
                                name="nama"
                                placeholder="Nama mata pelajaran"
                                required
                            />
                            <select
                                className={input}
                                name="jurusan_id"
                                defaultValue=""
                            >
                                <option value="">Umum</option>
                                {jurusans.map((d) => (
                                    <option key={d.id} value={d.id}>
                                        {d.kode}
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
                                Simpan mapel
                            </button>
                        </>
                    )}
                </Form>
                <section className="overflow-x-auto rounded-2xl bg-white shadow-sm dark:bg-slate-900">
                    <h2 className="p-5 text-lg font-bold">
                        {mataPelajaran.total} mata pelajaran
                    </h2>
                    {mataPelajaran.data.length ? (
                        <table className="w-full text-left text-sm">
                            <thead>
                                <tr className="bg-slate-50 dark:bg-slate-800">
                                    <th className="p-3">Kode</th>
                                    <th className="p-3">Nama</th>
                                    <th className="p-3">Jurusan</th>
                                    <th className="p-3">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                {mataPelajaran.data.map((row) => (
                                    <tr
                                        className="border-t dark:border-slate-800"
                                        key={row.id}
                                    >
                                        <td className="p-3">{row.kode}</td>
                                        <td className="p-3">{row.nama}</td>
                                        <td className="p-3">
                                            {row.jurusan?.nama ?? 'Umum'}
                                        </td>
                                        <td className="p-3">
                                            <div className="flex flex-wrap gap-2">
                                                <Form
                                                    {...admin.mataPelajaran.update.form(
                                                        row.id,
                                                    )}
                                                    className="flex gap-1"
                                                >
                                                    {() => (
                                                        <>
                                                            <input
                                                                className={`${input} w-20`}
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
                                                            <select
                                                                className={
                                                                    input
                                                                }
                                                                name="jurusan_id"
                                                                defaultValue={
                                                                    row.jurusan
                                                                        ?.id ??
                                                                    ''
                                                                }
                                                            >
                                                                <option value="">
                                                                    Umum
                                                                </option>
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
                                                    {...admin.mataPelajaran.destroy.form(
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
                        <p className="p-6 text-slate-500">
                            Belum ada mata pelajaran.
                        </p>
                    )}
                </section>
            </div>
        </AdminLayout>
    );
}
