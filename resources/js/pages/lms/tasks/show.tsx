import { Form, Head, Link } from '@inertiajs/react';
import lms from '@/routes/lms';
import TaskForm, { type Task } from './task-form';

type Submission = {
    id: number;
    name: string;
    groupName: string | null;
    answer: string | null;
    linkUrl: string | null;
    hasFile: boolean;
    revision: number;
    score: string | null;
    feedback: string | null;
};
type Props = {
    task: Task;
    assignment: { id: number; subject_name: string; class_name: string };
    isTeacher: boolean;
    canSubmit: boolean;
    status: string | null;
    peers: { id: number; name: string }[];
    groups: {
        id: number;
        name: string;
        members: { id: number; name: string }[];
    }[];
    submissions: {
        data: Submission[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
};

export default function TaskDetail({
    task,
    assignment,
    isTeacher,
    canSubmit,
    groups,
    peers,
    submissions,
    status,
}: Props) {
    return (
        <>
            <Head title={task.title} />
            <main className="min-h-screen bg-slate-100 px-5 py-8 text-slate-950 dark:bg-slate-950 dark:text-slate-100">
                <div className="mx-auto max-w-5xl space-y-6">
                    <header>
                        <Link
                            className="text-sm text-blue-700 underline dark:text-blue-300"
                            href={
                                isTeacher
                                    ? lms.guru.tugas.index(assignment.id)
                                    : lms.siswa.tugas.index(assignment.id)
                            }
                        >
                            Daftar tugas
                        </Link>
                        <h1 className="mt-3 text-3xl font-bold">
                            {task.title}
                        </h1>
                        <p className="mt-2">
                            {assignment.class_name} · {assignment.subject_name}
                        </p>
                    </header>
                    {status && (
                        <p
                            role="status"
                            className="rounded-lg border border-emerald-500 p-4"
                        >
                            {status}
                        </p>
                    )}
                    <section className="rounded-2xl bg-white p-6 dark:bg-slate-900">
                        <h2 className="font-bold">Instruksi</h2>
                        <p className="mt-3 leading-7 whitespace-pre-wrap">
                            {task.instructions ||
                                'Tidak ada instruksi tambahan.'}
                        </p>
                        <p className="mt-4 text-sm">
                            Batas: {task.dueAt} ·{' '}
                            {task.closedReason ?? 'Pengumpulan terbuka'}
                        </p>
                        {task.hasFile && (
                            <a
                                className="mt-3 inline-block text-blue-700 underline dark:text-blue-300"
                                href={lms.tasks.file.url(task.id)}
                            >
                                Unduh lampiran tugas
                            </a>
                        )}
                    </section>
                    {isTeacher && (
                        <section className="space-y-4 rounded-2xl bg-white p-6 dark:bg-slate-900">
                            <details>
                                <summary className="mb-4 cursor-pointer font-bold">
                                    Ubah tugas / buka-tutup pengumpulan
                                </summary>
                                <TaskForm
                                    assignmentId={assignment.id}
                                    task={task}
                                />
                            </details>
                            <Form
                                {...lms.guru.tugas.destroy.form(task.id)}
                                onBefore={() =>
                                    window.confirm(
                                        'Hapus tugas, kelompok, jawaban, dan seluruh lampirannya?',
                                    )
                                }
                            >
                                {({ processing }) => (
                                    <button
                                        className="rounded border border-red-300 px-4 py-2 text-sm text-red-700 disabled:opacity-50 dark:text-red-300"
                                        disabled={processing}
                                    >
                                        Hapus tugas
                                    </button>
                                )}
                            </Form>
                        </section>
                    )}
                    {task.isGroup && (
                        <section className="rounded-2xl bg-white p-6 dark:bg-slate-900">
                            <h2 className="text-lg font-bold">Kelompok</h2>
                            {groups.map((group) => (
                                <article className="mt-4" key={group.id}>
                                    <h3 className="font-semibold">
                                        {group.name}
                                    </h3>
                                    <ul className="mt-2 list-inside list-disc text-sm">
                                        {group.members.map((member) => (
                                            <li key={member.id}>
                                                {member.name}
                                            </li>
                                        ))}
                                    </ul>
                                </article>
                            ))}
                            {groups.length === 0 && (
                                <p className="mt-3 text-sm">
                                    Belum ada kelompok. Hanya ketua yang dapat
                                    mengirim jawaban; nilai dibagikan kepada
                                    seluruh anggota.
                                </p>
                            )}
                            {!isTeacher && groups.length === 0 && (
                                <Form
                                    {...lms.siswa.tugas.groups.form(task.id)}
                                    className="mt-5 grid gap-4"
                                >
                                    {({ errors, processing }) => (
                                        <>
                                            <label className="grid gap-1 text-sm font-medium">
                                                Nama kelompok
                                                <input
                                                    className="rounded border p-3 dark:bg-slate-950"
                                                    name="name"
                                                    required
                                                    maxLength={100}
                                                />
                                            </label>
                                            <fieldset>
                                                <legend className="mb-2 text-sm font-medium">
                                                    Pilih 1–7 teman; Anda
                                                    otomatis menjadi ketua
                                                </legend>
                                                <div className="grid gap-2 sm:grid-cols-2">
                                                    {peers.map((peer) => (
                                                        <label
                                                            className="flex items-center gap-2 text-sm"
                                                            key={peer.id}
                                                        >
                                                            <input
                                                                type="checkbox"
                                                                name="members[]"
                                                                value={peer.id}
                                                            />
                                                            {peer.name}
                                                        </label>
                                                    ))}
                                                </div>
                                            </fieldset>
                                            {Object.keys(errors).length > 0 && (
                                                <p
                                                    role="alert"
                                                    className="text-red-700 dark:text-red-300"
                                                >
                                                    {Object.values(errors).join(
                                                        ' ',
                                                    )}
                                                </p>
                                            )}
                                            <button
                                                className="rounded bg-blue-700 px-4 py-3 font-semibold text-white disabled:opacity-50"
                                                disabled={
                                                    processing ||
                                                    task.closedReason !== null
                                                }
                                            >
                                                Buat kelompok
                                            </button>
                                        </>
                                    )}
                                </Form>
                            )}
                        </section>
                    )}
                    {!isTeacher && (
                        <section className="rounded-2xl bg-white p-6 dark:bg-slate-900">
                            <h2 className="text-lg font-bold">
                                Kumpulkan jawaban
                            </h2>
                            <p className="mt-2 text-sm">
                                Isi jawaban, tautan HTTP/HTTPS, atau berkas
                                privat maksimal 10 MB. Pengiriman ulang
                                mengganti jawaban/lampiran lama dan menghapus
                                nilai sebelumnya.
                            </p>
                            {canSubmit ? (
                                <Form
                                    {...lms.siswa.tugas.submit.form(task.id)}
                                    resetOnSuccess
                                    className="mt-4 grid gap-4"
                                >
                                    {({ errors, processing, progress }) => (
                                        <>
                                            <label className="grid gap-1 text-sm font-medium">
                                                Jawaban
                                                <textarea
                                                    className="rounded border p-3 dark:bg-slate-950"
                                                    name="answer"
                                                    rows={4}
                                                    maxLength={10000}
                                                />
                                            </label>
                                            <label className="grid gap-1 text-sm font-medium">
                                                Tautan jawaban
                                                <input
                                                    className="rounded border p-3 dark:bg-slate-950"
                                                    name="link_url"
                                                    type="url"
                                                    maxLength={2048}
                                                />
                                            </label>
                                            <label className="grid gap-1 text-sm font-medium">
                                                Berkas jawaban
                                                <input
                                                    className="rounded border p-3 dark:bg-slate-950"
                                                    name="file"
                                                    type="file"
                                                    accept=".pdf,.txt,.png,.jpg,.jpeg,.docx,.pptx,.xlsx,.zip"
                                                />
                                            </label>
                                            {Object.keys(errors).length > 0 && (
                                                <p
                                                    role="alert"
                                                    className="text-red-700 dark:text-red-300"
                                                >
                                                    {Object.values(errors).join(
                                                        ' ',
                                                    )}
                                                </p>
                                            )}
                                            {progress && (
                                                <p role="status">
                                                    Mengunggah{' '}
                                                    {progress.percentage}%
                                                </p>
                                            )}
                                            <button
                                                className="rounded bg-blue-700 px-4 py-3 font-semibold text-white disabled:opacity-50"
                                                disabled={processing}
                                            >
                                                Kirim jawaban
                                            </button>
                                        </>
                                    )}
                                </Form>
                            ) : (
                                <p className="mt-4 rounded border border-amber-500 p-3 text-sm">
                                    {task.closedReason ??
                                        'Tugas kelompok hanya dapat dikumpulkan oleh ketua setelah kelompok dibuat.'}
                                </p>
                            )}
                        </section>
                    )}
                    <section
                        aria-label="Pengumpulan dan nilai"
                        className="space-y-4"
                    >
                        <h2 className="text-xl font-bold">
                            {isTeacher
                                ? 'Pengumpulan siswa'
                                : 'Jawaban dan nilai saya'}
                        </h2>
                        {submissions.data.map((submission) => (
                            <article
                                className="space-y-3 rounded-2xl bg-white p-6 dark:bg-slate-900"
                                key={submission.id}
                            >
                                <h3 className="font-bold">
                                    {submission.groupName ?? submission.name} ·
                                    revisi {submission.revision}
                                </h3>
                                <p className="whitespace-pre-wrap">
                                    {submission.answer}
                                </p>
                                {submission.linkUrl && (
                                    <a
                                        className="inline-block text-sm text-blue-700 underline dark:text-blue-300"
                                        href={submission.linkUrl}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        Buka tautan jawaban (tab baru)
                                    </a>
                                )}
                                {submission.hasFile && (
                                    <a
                                        className="ml-4 inline-block text-sm text-blue-700 underline dark:text-blue-300"
                                        href={lms.submissions.file.url(
                                            submission.id,
                                        )}
                                    >
                                        Unduh jawaban
                                    </a>
                                )}
                                <p className="font-semibold">
                                    Nilai: {submission.score ?? 'Belum dinilai'}
                                </p>
                                {submission.feedback && (
                                    <p className="text-sm whitespace-pre-wrap">
                                        {submission.feedback}
                                    </p>
                                )}
                                {isTeacher && (
                                    <Form
                                        {...lms.guru.tugas.grade.form(
                                            submission.id,
                                        )}
                                        className="grid gap-3 border-t pt-4 sm:grid-cols-[8rem_1fr_auto]"
                                        key={`${submission.id}-${submission.revision}`}
                                    >
                                        {({ errors, processing }) => (
                                            <>
                                                <input
                                                    type="hidden"
                                                    name="revision"
                                                    value={submission.revision}
                                                />
                                                <label className="grid gap-1 text-sm">
                                                    Nilai (0–100)
                                                    <input
                                                        className="rounded border p-2 dark:bg-slate-950"
                                                        name="score"
                                                        type="number"
                                                        min={0}
                                                        max={100}
                                                        step="0.01"
                                                        required
                                                        defaultValue={
                                                            submission.score ??
                                                            ''
                                                        }
                                                    />
                                                </label>
                                                <label className="grid gap-1 text-sm">
                                                    Catatan guru
                                                    <textarea
                                                        className="rounded border p-2 dark:bg-slate-950"
                                                        name="feedback"
                                                        maxLength={500}
                                                        defaultValue={
                                                            submission.feedback ??
                                                            ''
                                                        }
                                                    />
                                                </label>
                                                <button
                                                    className="self-end rounded bg-blue-700 px-4 py-3 text-sm font-semibold text-white disabled:opacity-50"
                                                    disabled={processing}
                                                >
                                                    Simpan nilai
                                                </button>
                                                {Object.keys(errors).length >
                                                    0 && (
                                                    <p
                                                        role="alert"
                                                        className="text-red-700 sm:col-span-3 dark:text-red-300"
                                                    >
                                                        {Object.values(
                                                            errors,
                                                        ).join(' ')}
                                                    </p>
                                                )}
                                            </>
                                        )}
                                    </Form>
                                )}
                            </article>
                        ))}
                        {submissions.data.length === 0 && (
                            <p
                                role="status"
                                className="rounded-xl border border-dashed p-6"
                            >
                                Belum ada jawaban.
                            </p>
                        )}
                        <nav
                            aria-label="Halaman pengumpulan"
                            className="flex justify-between gap-4 text-sm"
                        >
                            {submissions.prev_page_url && (
                                <Link href={submissions.prev_page_url}>
                                    Sebelumnya
                                </Link>
                            )}
                            {submissions.next_page_url && (
                                <Link href={submissions.next_page_url}>
                                    Berikutnya
                                </Link>
                            )}
                        </nav>
                    </section>
                </div>
            </main>
        </>
    );
}
