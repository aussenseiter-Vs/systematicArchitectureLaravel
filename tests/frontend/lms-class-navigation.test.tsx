import type { ReactNode } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { describe, expect, it, vi } from 'vite-plus/test';
import Classes from '../../resources/js/pages/lms/classes';
import Materials from '../../resources/js/pages/lms/materials';
import Tasks from '../../resources/js/pages/lms/tasks';

vi.mock('../../resources/js/pages/lms/materials/material-form', () => ({
    default: () => null,
    modes: {},
}));
vi.mock('../../resources/js/pages/lms/tasks/task-form', () => ({
    default: () => null,
}));

vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    Link: ({
        href,
        children,
        ...props
    }: {
        href: string | { url: string };
        children: ReactNode;
    }) => (
        <a {...props} href={typeof href === 'string' ? href : href.url}>
            {children}
        </a>
    ),
    Form: ({
        children,
    }: {
        children: (state: {
            errors: Record<string, string>;
            processing: boolean;
        }) => ReactNode;
    }) => <form>{children({ errors: {}, processing: false })}</form>,
}));

describe('LMS class-card navigation', () => {
    it.each([true, false])(
        'preserves the period on return links (teacher=%s)',
        (isTeacher) => {
            const assignment = {
                id: 42,
                class_name: 'X RPL 1',
                subject_name: 'Matematika',
                academic_year: '2025/2026',
                semester: 'Genap',
            };
            const pagination = {
                data: [],
                current_page: 1,
                last_page: 1,
                prev_page_url: null,
                next_page_url: null,
            };
            const pages = [
                <Materials
                    assignment={assignment}
                    isTeacher={isTeacher}
                    materials={pagination}
                    status={null}
                />,
                <Tasks
                    assignment={assignment}
                    isTeacher={isTeacher}
                    tasks={pagination}
                />,
            ];
            for (const page of pages) {
                const html = renderToStaticMarkup(page);
                expect(html).toContain(
                    `href="/lms/${isTeacher ? 'guru' : 'siswa'}/kelas?academic_year=2025%2F2026&amp;semester=Genap"`,
                );
                expect(html).toContain('Daftar kelas');
            }
        },
    );

    it.each([
        ['teacher', 'guru'],
        ['student', 'siswa'],
    ] as const)(
        'renders %s links for the actual assignment',
        (audience, prefix) => {
            const html = renderToStaticMarkup(
                <Classes
                    audience={audience}
                    className="X RPL 1"
                    filters={{
                        academic_year: '2026/2027',
                        semester: 'Ganjil',
                        search: '',
                    }}
                    assignments={{
                        data: [
                            {
                                id: 42,
                                className: 'X RPL 1',
                                subjectName: 'Matematika',
                                teacherName: 'Guru',
                                studentCount:
                                    audience === 'teacher' ? 20 : null,
                            },
                        ],
                        total: 1,
                        current_page: 1,
                        last_page: 1,
                        prev_page_url: null,
                        next_page_url: null,
                    }}
                />,
            );

            expect(html).toContain(`href="/lms/${prefix}/kelas/42/materi"`);
            expect(html).toContain(`href="/lms/${prefix}/kelas/42/tugas"`);
            expect(html).not.toContain('setelah migrasi');
            expect(html).not.toContain(
                `href="/lms/${prefix === 'guru' ? 'siswa' : 'guru'}/kelas/42/`,
            );
        },
    );
});
