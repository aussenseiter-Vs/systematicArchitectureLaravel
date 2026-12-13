import { Form } from '@inertiajs/react';
import lms from '@/routes/lms';

export type Material = {
    id: number;
    title: string;
    description: string | null;
    linkUrl: string | null;
    className: string;
    hasFile: boolean;
    accessMode: string;
    manuallyOpen: boolean;
    opensAt: string | null;
    isGlobal: boolean;
    lockReason: string | null;
    completed: boolean;
    canManage: boolean;
};

export const modes = {
    free: 'Langsung terbuka',
    sequential: 'Selesaikan materi sebelumnya',
    manual: 'Dibuka guru',
    scheduled: 'Terjadwal',
};

export default function MaterialForm({
    assignmentId,
    material,
}: {
    assignmentId: number;
    material?: Material;
}) {
    return (
        <Form
            action={
                material
                    ? lms.guru.materi.update.url(material.id)
                    : lms.guru.materi.store.url(assignmentId)
            }
            method="post"
            transform={(data) =>
                material ? { ...data, _method: 'put' } : data
            }
            resetOnSuccess={!material}
            className="grid gap-4"
        >
            {({ errors, processing, progress }) => (
                <>
                    {Object.keys(errors).length > 0 && (
                        <ul
                            role="alert"
                            className="list-inside list-disc rounded-lg border border-red-300 p-3 text-sm text-red-700 dark:text-red-300"
                        >
                            {Object.entries(errors).map(([field, message]) => (
                                <li key={field}>{message}</li>
                            ))}
                        </ul>
                    )}
                    <label className="grid gap-1 text-sm font-medium">
                        Judul
                        <input
                            className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                            name="title"
                            maxLength={255}
                            required
                            defaultValue={material?.title}
                        />
                    </label>
                    <label className="grid gap-1 text-sm font-medium">
                        Deskripsi dan instruksi
                        <textarea
                            className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                            name="description"
                            rows={4}
                            maxLength={20000}
                            defaultValue={material?.description ?? ''}
                        />
                    </label>
                    <label className="grid gap-1 text-sm font-medium">
                        Tautan referensi (HTTP/HTTPS)
                        <input
                            className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                            name="link_url"
                            type="url"
                            maxLength={2048}
                            defaultValue={material?.linkUrl ?? ''}
                        />
                    </label>
                    <label className="grid gap-1 text-sm font-medium">
                        Lampiran privat (maksimal 10 MB)
                        <input
                            className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                            name="file"
                            type="file"
                            accept=".pdf,.txt,.png,.jpg,.jpeg,.docx,.pptx,.xlsx,.mp4"
                        />
                        <span className="font-normal text-slate-500 dark:text-slate-400">
                            PDF, teks, gambar, dokumen Office, atau MP4. Berkas
                            baru mengganti lampiran lama.
                        </span>
                    </label>
                    {material?.hasFile && (
                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                name="remove_file"
                                value="1"
                            />
                            Hapus lampiran saat menyimpan (jika tidak mengunggah
                            pengganti)
                        </label>
                    )}
                    <label className="grid gap-1 text-sm font-medium">
                        Akses siswa
                        <select
                            className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                            name="access_mode"
                            defaultValue={material?.accessMode ?? 'free'}
                        >
                            {Object.entries(modes).map(([mode, label]) => (
                                <option value={mode} key={mode}>
                                    {label}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label className="grid gap-1 text-sm font-medium">
                        Waktu buka (wajib untuk mode Terjadwal, zona waktu
                        sekolah)
                        <input
                            className="rounded-lg border p-3 dark:border-slate-700 dark:bg-slate-950"
                            name="opens_at"
                            type="datetime-local"
                            defaultValue={material?.opensAt ?? ''}
                        />
                    </label>
                    <label className="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            name="manually_open"
                            value="1"
                            defaultChecked={material?.manuallyOpen}
                        />
                        Buka sekarang untuk mode Dibuka guru
                    </label>
                    <label className="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            name="is_global"
                            value="1"
                            defaultChecked={material?.isGlobal}
                        />
                        Bagikan ke kelas dengan mapel, tahun ajaran, dan
                        semester yang sama
                    </label>
                    {progress && (
                        <p role="status" className="text-sm">
                            Mengunggah: {progress.percentage}%
                        </p>
                    )}
                    <button
                        className="rounded-lg bg-blue-700 px-5 py-3 font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 disabled:opacity-50"
                        disabled={processing}
                        type="submit"
                    >
                        {processing ? 'Menyimpan…' : 'Simpan materi'}
                    </button>
                </>
            )}
        </Form>
    );
}
