import { Head, Link } from '@inertiajs/react';
import lms from '@/routes/lms';
import TaskForm, { type Task } from './task-form';

type Props = {
    assignment: {
        id: number;
        class_name: string;
        subject_name: string;
        academic_year: string;
        semester: string;
    };
    isTeacher: boolean;
    tasks: {
        data: Task[];
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
};

export default function Tasks({ assignment, isTeacher, tasks }: Props) {
    return (
        <>
            <Head title="Tugas LMS" />
            <main className="min-h-screen bg-slate-100 px-5 py-8 text-slate-950 dark:bg-slate-950 dark:text-slate-100">
                <div className="mx-auto max-w-5xl space-y-6">
                    <header>
                        <Link
                            className="text-sm text-blue-700 underline dark:text-blue-300"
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
                        <h1 className="mt-3 text-3xl font-bold">
                            Tugas {assignment.subject_name}
                        </h1>
                        <p className="mt-2">{assignment.class_name}</p>
                    </header>
                    {isTeacher && (
                        <details className="rounded-2xl bg-white p-6 dark:bg-slate-900">
                            <summary className="mb-4 cursor-pointer text-lg font-bold">
                                Buat tugas
                            </summary>
                            <TaskForm assignmentId={assignment.id} />
                        </details>
                    )}
                    <section
                        aria-label="Daftar tugas"
                        className="grid gap-4 sm:grid-cols-2"
                    >
                        {tasks.data.map((task) => (
                            <article
                                className="rounded-2xl bg-white p-6 dark:bg-slate-900"
                                key={task.id}
                            >
                                <h2 className="text-xl font-bold">
                                    {task.title}
                                </h2>
                                <p className="mt-2 text-sm">
                                    {task.isGroup ? 'Kelompok' : 'Individu'} ·
                                    Batas: {task.dueAt}
                                </p>
                                <p className="mt-2 text-sm">
                                    {task.closedReason ?? 'Pengumpulan terbuka'}
                                </p>
                                <Link
                                    className="mt-4 inline-block text-blue-700 underline dark:text-blue-300"
                                    href={
                                        isTeacher
                                            ? lms.guru.tugas.show(task.id)
                                            : lms.siswa.tugas.show(task.id)
                                    }
                                >
                                    Buka tugas
                                </Link>
                            </article>
                        ))}
                        {tasks.data.length === 0 && (
                            <p
                                role="status"
                                className="rounded-xl border border-dashed p-8 sm:col-span-2"
                            >
                                Belum ada tugas untuk kelas ini.
                            </p>
                        )}
                    </section>
                    <nav
                        aria-label="Halaman tugas"
                        className="flex flex-wrap justify-between gap-4 text-sm"
                    >
                        {tasks.prev_page_url && (
                            <Link href={tasks.prev_page_url}>Sebelumnya</Link>
                        )}
                        <p>
                            Halaman {tasks.current_page} dari {tasks.last_page}
                        </p>
                        {tasks.next_page_url && (
                            <Link href={tasks.next_page_url}>Berikutnya</Link>
                        )}
                    </nav>
                </div>
            </main>
        </>
    );
}
