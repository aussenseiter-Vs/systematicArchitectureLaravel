import { Form, Link } from '@inertiajs/react';
import SpmbAdminLayout from '@/components/spmb-admin-layout';
import SpmbApplicantFields from '@/components/spmb-applicant-fields';
import spmb from '@/routes/spmb';

export default function CreateApplicant() {
    return (
        <SpmbAdminLayout
            title="Tambah pendaftar"
            description="Masukkan data calon siswa untuk dicatat pada pendaftaran SPMB."
        >
            <Form
                action={spmb.admin.applicants.store.url()}
                className="grid gap-4 rounded-2xl bg-white p-6 sm:grid-cols-2 dark:bg-slate-900"
            >
                {({ errors, processing }) => (
                    <>
                        <SpmbApplicantFields errors={errors} />
                        <div className="flex gap-3 sm:col-span-2">
                            <button
                                className="rounded-lg bg-blue-700 px-5 py-3 font-semibold text-white disabled:opacity-50"
                                disabled={processing}
                                type="submit"
                            >
                                Simpan pendaftar
                            </button>
                            <Link
                                className="rounded-lg border border-slate-300 px-5 py-3 dark:border-slate-700"
                                href={spmb.admin.applicants.index.url()}
                            >
                                Batal
                            </Link>
                        </div>
                    </>
                )}
            </Form>
        </SpmbAdminLayout>
    );
}
