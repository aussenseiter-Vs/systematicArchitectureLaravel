import { Form, Link } from '@inertiajs/react';
import AdminLayout from '@/components/admin-layout';
import admin from '@/routes/admin';
import type { PropsWithChildren } from 'react';

export type Filters = {
    date: string;
    month: string;
    academic_year: string;
    semester: string;
    class_name: string;
};

export default function AttendanceLayout({
    filters,
    classes,
    recap = false,
    children,
}: PropsWithChildren<{
    filters: Filters;
    classes: string[];
    recap?: boolean;
}>) {
    return (
        <AdminLayout title={recap ? 'Rekap Absensi' : 'Monitoring Presensi'}>
            <nav
                aria-label="Presensi"
                className="mb-6 flex flex-wrap gap-4 text-blue-700 dark:text-blue-300"
            >
                <Link href={admin.attendance.index({ query: filters })}>
                    Monitoring
                </Link>
                <Link href={admin.attendance.recap({ query: filters })}>
                    Rekap bulanan
                </Link>
            </nav>
            <Form
                {...(recap
                    ? admin.attendance.recap.form()
                    : admin.attendance.index.form())}
                className="mb-6 grid gap-4 rounded-xl bg-white p-5 sm:grid-cols-2 xl:grid-cols-5 dark:bg-slate-900"
            >
                {({ errors, processing }) => (
                    <>
                        <label className="grid gap-1">
                            {recap ? 'Bulan' : 'Tanggal'}
                            <input
                                className="rounded border p-2 dark:bg-slate-950"
                                type={recap ? 'month' : 'date'}
                                name={recap ? 'month' : 'date'}
                                defaultValue={
                                    recap ? filters.month : filters.date
                                }
                                required
                            />
                        </label>
                        <label className="grid gap-1">
                            Tahun ajaran
                            <input
                                className="rounded border p-2 dark:bg-slate-950"
                                name="academic_year"
                                defaultValue={filters.academic_year}
                                pattern="\d{4}/\d{4}"
                                required
                            />
                        </label>
                        <label className="grid gap-1">
                            Semester
                            <select
                                className="rounded border p-2 dark:bg-slate-950"
                                name="semester"
                                defaultValue={filters.semester}
                            >
                                <option>Ganjil</option>
                                <option>Genap</option>
                            </select>
                        </label>
                        <label className="grid gap-1">
                            Kelas
                            <select
                                className="rounded border p-2 dark:bg-slate-950"
                                name="class_name"
                                defaultValue={filters.class_name}
                                required={recap}
                            >
                                <option value="">
                                    {recap ? 'Pilih kelas' : 'Semua kelas'}
                                </option>
                                {classes.map((name) => (
                                    <option key={name}>{name}</option>
                                ))}
                            </select>
                        </label>
                        <button
                            className="self-end rounded bg-blue-700 px-4 py-2 font-semibold text-white disabled:opacity-50"
                            disabled={processing}
                        >
                            Tampilkan
                        </button>
                        {Object.values(errors).length > 0 && (
                            <div
                                role="alert"
                                className="text-red-700 sm:col-span-2 dark:text-red-300"
                            >
                                {Object.values(errors).join(' ')}
                            </div>
                        )}
                    </>
                )}
            </Form>
            {children}
        </AdminLayout>
    );
}
