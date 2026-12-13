import { Form, Link } from '@inertiajs/react';
import SpmbAdminLayout from '@/components/spmb-admin-layout';
import SpmbApplicantFields from '@/components/spmb-applicant-fields';
import spmb from '@/routes/spmb';

type Applicant = {
    id: number;
    application_number: string;
    applicant_name: string;
    gender: 'L' | 'P';
    religion: string;
    address: string;
    parent_name: string;
    previous_school: string;
    phone: string;
    intended_program: string;
};

export default function EditApplicant({ applicant }: { applicant: Applicant }) {
    return (
        <SpmbAdminLayout
            title="Ubah data pendaftar"
            description={`Nomor pendaftaran ${applicant.application_number}`}
        >
            <Form
                {...spmb.admin.applicants.update.form(applicant.id)}
                className="grid gap-4 rounded-2xl bg-white p-6 sm:grid-cols-2 dark:bg-slate-900"
            >
                {({ errors, processing }) => (
                    <>
                        <SpmbApplicantFields
                            applicant={applicant}
                            errors={errors}
                        />
                        <div className="flex gap-3 sm:col-span-2">
                            <button
                                className="rounded-lg bg-blue-700 px-5 py-3 font-semibold text-white disabled:opacity-50"
                                disabled={processing}
                                type="submit"
                            >
                                Simpan perubahan
                            </button>
                            <Link
                                className="rounded-lg border border-slate-300 px-5 py-3 dark:border-slate-700"
                                href={spmb.admin.applicants.show.url(
                                    applicant.id,
                                )}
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
