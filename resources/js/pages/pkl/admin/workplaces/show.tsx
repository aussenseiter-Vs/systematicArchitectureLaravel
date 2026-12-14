import { Form, Link } from '@inertiajs/react';
import PklAdminLayout from '@/components/pkl-admin-layout';
import pkl from '@/routes/pkl';

type Memorandum = {
    id: number;
    title: string | null;
    agreement_number: string | null;
    starts_on: string | null;
    ends_on: string | null;
    description: string | null;
    original_file_name: string | null;
    file_size: number;
    is_public: boolean;
};

type Workplace = {
    id: number;
    name: string;
    address: string;
    business_field: string | null;
    contact_name: string | null;
    phone: string | null;
    maximum_capacity: number | null;
    memoranda: Memorandum[];
};

const input =
    'rounded-lg border border-slate-300 bg-white p-3 dark:border-slate-700 dark:bg-slate-950';

function dateInputValue(date: string | null): string {
    return date?.slice(0, 10) ?? '';
}

export default function WorkplaceDetails({
    workplace,
}: {
    workplace: Workplace;
}) {
    return (
        <PklAdminLayout
            title={workplace.name}
            description="Perbarui informasi mitra dan kelola arsip MoU secara privat."
        >
            <Form
                {...pkl.admin.workplaces.update.form(workplace.id)}
                className="grid gap-3 rounded-2xl bg-white p-5 sm:grid-cols-2 dark:bg-slate-900"
            >
                {({ errors, processing }) => (
                    <>
                        <h2 className="text-lg font-bold sm:col-span-2">
                            Informasi tempat
                        </h2>
                        <label className="grid gap-1 text-sm">
                            Nama tempat
                            <input
                                className={input}
                                defaultValue={workplace.name}
                                name="name"
                                required
                            />
                            {errors.name && (
                                <span className="text-red-700">
                                    {errors.name}
                                </span>
                            )}
                        </label>
                        <label className="grid gap-1 text-sm">
                            Bidang usaha
                            <input
                                className={input}
                                defaultValue={workplace.business_field ?? ''}
                                name="business_field"
                            />
                        </label>
                        <label className="grid gap-1 text-sm sm:col-span-2">
                            Alamat
                            <textarea
                                className={input}
                                defaultValue={workplace.address}
                                name="address"
                                required
                                rows={2}
                            />
                        </label>
                        <label className="grid gap-1 text-sm">
                            Nama kontak
                            <input
                                className={input}
                                defaultValue={workplace.contact_name ?? ''}
                                name="contact_name"
                            />
                        </label>
                        <label className="grid gap-1 text-sm">
                            Nomor telepon
                            <input
                                className={input}
                                defaultValue={workplace.phone ?? ''}
                                name="phone"
                            />
                        </label>
                        <label className="grid gap-1 text-sm">
                            Kuota maksimal (kosong = tanpa batas)
                            <input
                                className={input}
                                defaultValue={workplace.maximum_capacity ?? ''}
                                min="1"
                                name="maximum_capacity"
                                type="number"
                            />
                        </label>
                        <button
                            className="self-end rounded-lg border border-blue-700 px-4 py-3 font-semibold text-blue-700 disabled:opacity-50 dark:text-blue-300"
                            disabled={processing}
                            type="submit"
                        >
                            Simpan perubahan
                        </button>
                    </>
                )}
            </Form>

            <Form
                {...pkl.admin.workplaces.memorandums.store.form(workplace.id)}
                className="grid gap-3 rounded-2xl bg-white p-5 sm:grid-cols-2 dark:bg-slate-900"
                encType="multipart/form-data"
                resetOnSuccess
            >
                {({ errors, processing }) => (
                    <>
                        <h2 className="text-lg font-bold sm:col-span-2">
                            Unggah arsip MoU
                        </h2>
                        <label className="grid gap-1 text-sm">
                            Berkas (PDF, DOC, DOCX, JPG, PNG; maksimal 10 MB)
                            <input
                                className={input}
                                accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                                name="file"
                                required
                                type="file"
                            />
                            {errors.file && (
                                <span className="text-red-700">
                                    {errors.file}
                                </span>
                            )}
                        </label>
                        <label className="grid gap-1 text-sm">
                            Judul
                            <input className={input} name="title" />
                        </label>
                        <label className="grid gap-1 text-sm">
                            Nomor MoU
                            <input className={input} name="agreement_number" />
                        </label>
                        <label className="grid gap-1 text-sm">
                            Berlaku mulai
                            <input
                                className={input}
                                name="starts_on"
                                type="date"
                            />
                        </label>
                        <label className="grid gap-1 text-sm">
                            Berlaku sampai
                            <input
                                className={input}
                                name="ends_on"
                                type="date"
                            />
                        </label>
                        <label className="grid gap-1 text-sm sm:col-span-2">
                            Keterangan
                            <textarea
                                className={input}
                                name="description"
                                rows={2}
                            />
                            {errors.ends_on && (
                                <span className="text-red-700">
                                    {errors.ends_on}
                                </span>
                            )}
                        </label>
                        <label className="flex items-center gap-2 text-sm sm:col-span-2">
                            <input name="is_public" type="checkbox" value="1" />
                            Tandai arsip ini untuk ditampilkan ke publik
                        </label>
                        <button
                            className="rounded-lg bg-blue-700 px-4 py-3 font-semibold text-white disabled:opacity-50 sm:col-span-2"
                            disabled={processing}
                            type="submit"
                        >
                            {processing ? 'Mengunggah…' : 'Unggah MoU'}
                        </button>
                    </>
                )}
            </Form>

            <section className="space-y-3 rounded-2xl bg-white p-5 dark:bg-slate-900">
                <div>
                    <h2 className="text-lg font-bold">Arsip MoU</h2>
                    <p className="mt-1 text-sm text-slate-500">
                        Berkas disimpan privat dan hanya dapat diunduh oleh
                        administrator PKL.
                    </p>
                </div>
                {workplace.memoranda.length === 0 ? (
                    <p className="rounded-lg border border-dashed border-slate-300 p-5 text-sm text-slate-500 dark:border-slate-700">
                        Belum ada arsip MoU.
                    </p>
                ) : (
                    workplace.memoranda.map((memorandum) => (
                        <article
                            className="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-200 p-4 dark:border-slate-700"
                            key={memorandum.id}
                        >
                            <div>
                                <h3 className="font-semibold">
                                    {memorandum.title ?? 'MoU'}
                                </h3>
                                <p className="text-sm text-slate-500">
                                    {memorandum.agreement_number ??
                                        'Tanpa nomor'}{' '}
                                    · {memorandum.original_file_name}
                                </p>
                                <p className="text-sm text-slate-500">
                                    {dateInputValue(memorandum.starts_on) ||
                                        '—'}{' '}
                                    s/d{' '}
                                    {dateInputValue(memorandum.ends_on) ||
                                        'Tanpa batas'}
                                </p>
                                {memorandum.description && (
                                    <p className="mt-1 text-sm">
                                        {memorandum.description}
                                    </p>
                                )}
                            </div>
                            <div className="flex flex-wrap items-center gap-3">
                                <Link
                                    className="text-sm font-semibold text-blue-700 hover:underline dark:text-blue-300"
                                    href={pkl.admin.memorandums.download.url(
                                        memorandum.id,
                                    )}
                                >
                                    Unduh
                                </Link>
                                <Form
                                    {...pkl.admin.memorandums.visibility.form(
                                        memorandum.id,
                                    )}
                                    className="flex items-center gap-2"
                                >
                                    <input
                                        name="is_public"
                                        type="hidden"
                                        value="0"
                                    />
                                    <label className="flex items-center gap-2 text-sm">
                                        <input
                                            defaultChecked={
                                                memorandum.is_public
                                            }
                                            name="is_public"
                                            type="checkbox"
                                            value="1"
                                        />
                                        Publik
                                    </label>
                                    <button
                                        className="text-sm font-semibold text-slate-700 hover:underline dark:text-slate-300"
                                        type="submit"
                                    >
                                        Simpan
                                    </button>
                                </Form>
                                <Form
                                    {...pkl.admin.memorandums.destroy.form(
                                        memorandum.id,
                                    )}
                                    onBefore={() =>
                                        window.confirm(
                                            'Hapus arsip MoU beserta berkasnya?',
                                        )
                                    }
                                >
                                    <button
                                        className="text-sm text-red-700 hover:underline dark:text-red-300"
                                        type="submit"
                                    >
                                        Hapus
                                    </button>
                                </Form>
                            </div>
                        </article>
                    ))
                )}
            </section>
            <Link
                className="inline-flex text-sm font-semibold text-blue-700 hover:underline dark:text-blue-300"
                href={pkl.admin.workplaces.index.url()}
            >
                Kembali ke tempat PKL
            </Link>
        </PklAdminLayout>
    );
}
