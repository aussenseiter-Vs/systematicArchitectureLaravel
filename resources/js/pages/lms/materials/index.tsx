import { Form, Head, Link } from '@inertiajs/react';
import { home } from '@/routes';
import lms from '@/routes/lms';
import MaterialForm, { type Material, modes } from './material-form';

type Props = {
    isTeacher: boolean;
    status: string | null;
    assignment: {
        id: number;
        class_name: string;
        subject_name: string;
        academic_year: string;
        semester: string;
    };
    materials: {
        data: Material[];
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
};

export default function Materials({
    assignment,
    materials,
    isTeacher,
    status,
}: Props) {
    return (
        <>
            <Head title={`Materi ${assignment.subject_name} · LMS`} />
            <main className="min-h-screen bg-slate-100 px-5 py-8 text-slate-950 sm:px-8 dark:bg-slate-950 dark:text-slate-100">
                <div className="mx-auto max-w-5xl space-y-6">
                    <header className="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <p className="text-sm font-semibold text-blue-700 dark:text-blue-300">
                                {assignment.class_name} ·{' '}
                                {assignment.academic_year} ·{' '}
                                {assignment.semester}
                            </p>
                            <h1 className="mt-2 text-3xl font-bold">
                                Materi {assignment.subject_name}
                            </h1>
                        </div>
                        <nav
                            aria-label="Navigasi LMS"
                            className="flex gap-4 text-sm text-blue-700 dark:text-blue-300"
                        >
                            <Link
                                className="underline"
                                href={
                                    isTeacher
                                        ? lms.guru.kelas.index({
                                              query: {
                                                  academic_year:
                                                      assignment.academic_year,
                                                  semester: assignment.semester,
                                              },
                                          })
                                        : lms.siswa.kelas.index({
                                              query: {
                                                  academic_year:
                                                      assignment.academic_year,
                                                  semester: assignment.semester,
                                              },
                                          })
                                }
                            >
                                Daftar kelas
                            </Link>
                            <Link className="underline" href={home()}>
                                Portal utama
                            </Link>
                            <Link
                                className="underline"
                                href={lms.profile.edit()}
                            >
                                Profil
                            </Link>
                        </nav>
                    </header>
                    {status && (
                        <p
                            role="status"
                            className="rounded-xl border border-emerald-500 p-4"
                        >
                            {status}
                        </p>
                    )}
                    <p className="text-sm text-slate-600 dark:text-slate-300">
                        Urutan materi mengikuti waktu penambahan. Mode berurutan
                        mensyaratkan penyelesaian materi sebelumnya pada kelas
                        sumber. Lampiran tidak tersedia melalui URL publik.
                    </p>
                    {isTeacher && (
                        <details
                            className="rounded-2xl bg-white p-6 dark:bg-slate-900"
                            open
                        >
                            <summary className="mb-4 cursor-pointer text-lg font-bold">
                                Tambah materi
                            </summary>
                            <MaterialForm assignmentId={assignment.id} />
                        </details>
                    )}
                    <section aria-label="Daftar materi" className="space-y-5">
                        {materials.data.map((material) => (
                            <article
                                className="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900"
                                key={material.id}
                            >
                                <h2 className="text-xl font-bold">
                                    {material.title}
                                </h2>
                                <p className="mt-2 text-sm text-slate-500 dark:text-slate-400">
                                    {modes[
                                        material.accessMode as keyof typeof modes
                                    ] ?? material.accessMode}{' '}
                                    ·{' '}
                                    {material.isGlobal
                                        ? `Dibagikan dari ${material.className}`
                                        : material.className}
                                </p>
                                {material.lockReason ? (
                                    <p className="mt-4 rounded-lg border border-amber-500 p-3">
                                        Terkunci: {material.lockReason}
                                    </p>
                                ) : (
                                    <>
                                        {material.description && (
                                            <p className="mt-4 leading-7 whitespace-pre-wrap">
                                                {material.description}
                                            </p>
                                        )}
                                        <div className="mt-4 flex flex-wrap gap-4 text-sm text-blue-700 dark:text-blue-300">
                                            {material.linkUrl && (
                                                <a
                                                    className="underline"
                                                    href={material.linkUrl}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                >
                                                    Buka referensi (tab baru)
                                                </a>
                                            )}
                                            {material.hasFile && (
                                                <a
                                                    className="underline"
                                                    href={lms.materials.file.url(
                                                        material.id,
                                                    )}
                                                >
                                                    Unduh lampiran
                                                </a>
                                            )}
                                        </div>
                                        {!isTeacher &&
                                            (material.completed ? (
                                                <p className="mt-4 text-sm font-semibold text-emerald-700 dark:text-emerald-300">
                                                    Selesai dipelajari
                                                </p>
                                            ) : (
                                                <Form
                                                    {...lms.siswa.materi.complete.form(
                                                        material.id,
                                                    )}
                                                    className="mt-4"
                                                >
                                                    {({ processing }) => (
                                                        <button
                                                            className="rounded-lg border px-4 py-2 text-sm font-semibold disabled:opacity-50"
                                                            disabled={
                                                                processing
                                                            }
                                                            type="submit"
                                                        >
                                                            Tandai selesai
                                                        </button>
                                                    )}
                                                </Form>
                                            ))}
                                    </>
                                )}
                                {material.canManage && (
                                    <div className="mt-5 space-y-4 border-t border-slate-200 pt-5 dark:border-slate-700">
                                        <details>
                                            <summary className="mb-4 cursor-pointer font-semibold">
                                                Ubah materi dan akses
                                            </summary>
                                            <MaterialForm
                                                assignmentId={assignment.id}
                                                material={material}
                                            />
                                        </details>
                                        <Form
                                            {...lms.guru.materi.destroy.form(
                                                material.id,
                                            )}
                                            onBefore={() =>
                                                window.confirm(
                                                    'Hapus materi ini beserta lampirannya?',
                                                )
                                            }
                                        >
                                            {({ processing }) => (
                                                <button
                                                    className="rounded-lg border border-red-300 px-4 py-2 text-sm font-semibold text-red-700 disabled:opacity-50 dark:text-red-300"
                                                    disabled={processing}
                                                    type="submit"
                                                >
                                                    Hapus materi
                                                </button>
                                            )}
                                        </Form>
                                    </div>
                                )}
                            </article>
                        ))}
                        {materials.data.length === 0 && (
                            <p
                                role="status"
                                className="rounded-2xl border border-dashed border-slate-300 p-8 text-center dark:border-slate-700"
                            >
                                Belum ada materi untuk mata pelajaran ini.
                            </p>
                        )}
                    </section>
                    <nav
                        aria-label="Halaman materi"
                        className="flex flex-wrap items-center justify-between gap-3 text-sm"
                    >
                        {materials.prev_page_url ? (
                            <Link
                                className="rounded-lg border px-4 py-2"
                                href={materials.prev_page_url}
                            >
                                Sebelumnya
                            </Link>
                        ) : (
                            <span />
                        )}
                        <p>
                            Halaman {materials.current_page} dari{' '}
                            {materials.last_page}
                        </p>
                        {materials.next_page_url ? (
                            <Link
                                className="rounded-lg border px-4 py-2"
                                href={materials.next_page_url}
                            >
                                Berikutnya
                            </Link>
                        ) : (
                            <span />
                        )}
                    </nav>
                </div>
            </main>
        </>
    );
}
