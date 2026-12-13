import { Link } from '@inertiajs/react';
import AttendanceLayout, { type Filters } from './filters';

type Student = {
    id: number;
    name: string;
    nis: string;
    days: { date: string; status: string; mixed: boolean }[];
    totals: Record<string, number>;
};

export default function Recap({
    filters,
    classes,
    students,
}: {
    filters: Filters;
    classes: string[];
    students: {
        data: Student[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
}) {
    return (
        <AttendanceLayout filters={filters} classes={classes} recap>
            <p className="mb-4 text-sm text-slate-600 dark:text-slate-300">
                Satu status per siswa per hari: Hadir &gt; Alpa &gt; Sakit &gt;
                Izin. Tanda * menunjukkan status antar-mapel berbeda. Tanpa
                catatan bukan berarti Alpa.
            </p>
            <div className="overflow-x-auto rounded-xl bg-white p-4 dark:bg-slate-900">
                <table className="w-full text-left text-sm">
                    <caption className="mb-4 text-left text-lg font-bold">
                        Rekap {filters.class_name || '—'} · {filters.month}
                    </caption>
                    <thead>
                        <tr>
                            {[
                                'Siswa',
                                'Hadir',
                                'Alpa',
                                'Sakit',
                                'Izin',
                                'Detail harian',
                            ].map((heading) => (
                                <th scope="col" className="p-3" key={heading}>
                                    {heading}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {students.data.map((student) => (
                            <tr className="border-t" key={student.id}>
                                <th scope="row" className="p-3">
                                    {student.name}
                                    <span className="block font-normal">
                                        {student.nis}
                                    </span>
                                </th>
                                {['Hadir', 'Alpa', 'Sakit', 'Izin'].map(
                                    (status) => (
                                        <td className="p-3" key={status}>
                                            {student.totals[status] ?? 0}
                                        </td>
                                    ),
                                )}
                                <td className="p-3">
                                    {student.days.length ? (
                                        <details>
                                            <summary className="cursor-pointer">
                                                Lihat {student.days.length} hari
                                            </summary>
                                            <ul>
                                                {student.days.map((day) => (
                                                    <li key={day.date}>
                                                        {day.date}: {day.status}
                                                        {day.mixed ? ' *' : ''}
                                                    </li>
                                                ))}
                                            </ul>
                                        </details>
                                    ) : (
                                        'Belum ada catatan'
                                    )}
                                </td>
                            </tr>
                        ))}
                        {students.data.length === 0 && (
                            <tr>
                                <td colSpan={6} className="p-6 text-center">
                                    {filters.class_name
                                        ? 'Belum ada siswa di kelas ini.'
                                        : 'Pilih kelas untuk melihat rekap.'}
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>
            <nav
                aria-label="Halaman rekap"
                className="mt-4 flex gap-4 text-blue-700 dark:text-blue-300"
            >
                {students.prev_page_url && (
                    <Link href={students.prev_page_url}>Sebelumnya</Link>
                )}
                {students.next_page_url && (
                    <Link href={students.next_page_url}>Berikutnya</Link>
                )}
            </nav>
        </AttendanceLayout>
    );
}
