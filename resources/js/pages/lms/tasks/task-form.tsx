import { Form } from '@inertiajs/react';
import lms from '@/routes/lms';

export type Task = {
    id: number;
    title: string;
    instructions: string | null;
    dueAt: string;
    opensAt: string | null;
    isOpen: boolean;
    isGroup: boolean;
    hasFile: boolean;
    closedReason: string | null;
};

export default function TaskForm({
    assignmentId,
    task,
}: {
    assignmentId: number;
    task?: Task;
}) {
    return (
        <Form
            action={
                task
                    ? lms.guru.tugas.update.url(task.id)
                    : lms.guru.tugas.store.url(assignmentId)
            }
            method="post"
            transform={(data) => (task ? { ...data, _method: 'put' } : data)}
            resetOnSuccess={!task}
            className="grid gap-4"
        >
            {({ errors, processing, progress }) => (
                <>
                    {Object.keys(errors).length > 0 && (
                        <div
                            role="alert"
                            className="text-red-700 dark:text-red-300"
                        >
                            {Object.values(errors).join(' ')}
                        </div>
                    )}
                    <label className="grid gap-1 text-sm font-medium">
                        Judul
                        <input
                            className="rounded-lg border p-3 dark:bg-slate-950"
                            name="title"
                            maxLength={255}
                            required
                            defaultValue={task?.title}
                        />
                    </label>
                    <label className="grid gap-1 text-sm font-medium">
                        Instruksi
                        <textarea
                            className="rounded-lg border p-3 dark:bg-slate-950"
                            name="instructions"
                            maxLength={20000}
                            rows={4}
                            defaultValue={task?.instructions ?? ''}
                        />
                    </label>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <label className="grid gap-1 text-sm font-medium">
                            Mulai menerima (opsional, waktu sekolah)
                            <input
                                className="rounded-lg border p-3 dark:bg-slate-950"
                                name="opens_at"
                                type="datetime-local"
                                defaultValue={task?.opensAt ?? ''}
                            />
                        </label>
                        <label className="grid gap-1 text-sm font-medium">
                            Batas waktu (waktu sekolah)
                            <input
                                className="rounded-lg border p-3 dark:bg-slate-950"
                                name="due_at"
                                type="datetime-local"
                                required
                                defaultValue={task?.dueAt}
                            />
                        </label>
                        <label className="grid gap-1 text-sm font-medium">
                            Pengumpulan
                            <select
                                className="rounded-lg border p-3 dark:bg-slate-950"
                                name="is_open"
                                defaultValue={
                                    task?.isOpen === false ? '0' : '1'
                                }
                            >
                                <option value="1">Dibuka sesuai jadwal</option>
                                <option value="0">Ditutup guru</option>
                            </select>
                        </label>
                        <label className="grid gap-1 text-sm font-medium">
                            Jenis
                            <select
                                className="rounded-lg border p-3 dark:bg-slate-950"
                                name="is_group"
                                defaultValue={task?.isGroup ? '1' : '0'}
                            >
                                <option value="0">Individu</option>
                                <option value="1">Kelompok (2–8 siswa)</option>
                            </select>
                        </label>
                    </div>
                    <label className="grid gap-1 text-sm font-medium">
                        Lampiran privat (10 MB)
                        <input
                            className="rounded-lg border p-3 dark:bg-slate-950"
                            name="file"
                            type="file"
                            accept=".pdf,.txt,.png,.jpg,.jpeg,.docx,.pptx,.xlsx,.zip"
                        />
                    </label>
                    {task?.hasFile && (
                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                name="remove_file"
                                value="1"
                            />
                            Hapus lampiran lama jika tidak mengunggah pengganti
                        </label>
                    )}
                    {progress && (
                        <p role="status">Mengunggah {progress.percentage}%</p>
                    )}
                    <button
                        disabled={processing}
                        className="rounded-lg bg-blue-700 px-5 py-3 font-semibold text-white disabled:opacity-50"
                        type="submit"
                    >
                        {processing ? 'Menyimpan…' : 'Simpan tugas'}
                    </button>
                </>
            )}
        </Form>
    );
}
