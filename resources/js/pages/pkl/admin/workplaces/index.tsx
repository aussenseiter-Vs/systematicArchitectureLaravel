import { Form, Link } from '@inertiajs/react';
import PklAdminLayout from '@/components/pkl-admin-layout';
import pkl from '@/routes/pkl';

type Workplace = {
    id: number;
    name: string;
    address: string;
    business_field: string | null;
    contact_name: string | null;
    phone: string | null;
    maximum_capacity: number | null;
    memorandums_count: number;
};

type Props = {
    workplaces: {
        data: Workplace[];
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    search: string;
};

const input =
    'rounded-lg border border-slate-300 bg-white p-3 dark:border-slate-700 dark:bg-slate-950';

export default function Workplaces({ workplaces, search }: Props) {
    return (
        <PklAdminLayout
            title="Tempat PKL dan MoU"
            description="Kelola mitra tempat praktik dan arsip perjanjian kerja sama."
        >
            <Form
                action={pkl.admin.workplaces.index.url()}
                className="flex flex-wrap gap-3 rounded-2xl bg-white p-5 dark:bg-slate-900"
                method="get"
            >
                <label className="grid min-w-60 flex-1 gap-1 text-sm">
                    Cari nama atau bidang usaha
                    <input
                        className={input}
                        defaultValue={search}
                        name="search"
                    />
                </label>
                <button
                    className="self-end rounded-lg border border-blue-700 px-4 py-3 font-semibold text-blue-700 dark:text-blue-300"
                    type="submit"
                >
                    Cari
                </button>
            </Form>
            <Form
                {...pkl.admin.workplaces.store.form()}
                className="grid gap-3 rounded-2xl bg-white p-5 sm:grid-cols-2 dark:bg-slate-900"
                resetOnSuccess
            >
                {({ errors, processing }) => (
                    <>
                        <h2 className="text-lg font-bold sm:col-span-2">
                            Tambah tempat PKL
                        </h2>
                        <label className="grid gap-1 text-sm">
                            Nama tempat
                            <input className={input} name="name" required />
                            {errors.name && (
                                <span className="text-red-700">
                                    {errors.name}
                                </span>
                            )}
                        </label>
                        <label className="grid gap-1 text-sm">
                            Bidang usaha
                            <input className={input} name="business_field" />
                        </label>
                        <label className="grid gap-1 text-sm sm:col-span-2">
                            Alamat
                            <textarea
                                className={input}
                                name="address"
                                required
                                rows={2}
                            />
                            {errors.address && (
                                <span className="text-red-700">
                                    {errors.address}
                                </span>
                            )}
                        </label>
                        <label className="grid gap-1 text-sm">
                            Nama kontak
                            <input className={input} name="contact_name" />
                        </label>
                        <label className="grid gap-1 text-sm">
                            Nomor telepon
                            <input className={input} name="phone" />
                        </label>
                        <label className="grid gap-1 text-sm">
                            Kuota maksimal (kosong = tanpa batas)
                            <input
                                className={input}
                                min="1"
                                name="maximum_capacity"
                                type="number"
                            />
                        </label>
                        <button
                            className="self-end rounded-lg bg-blue-700 px-4 py-3 font-semibold text-white disabled:opacity-50"
                            disabled={processing}
                            type="submit"
                        >
                            Simpan tempat
                        </button>
                    </>
                )}
            </Form>
            {workplaces.data.length === 0 ? (
                <p className="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                    Belum ada tempat yang cocok dengan pencarian ini.
                </p>
            ) : (
                <section className="grid gap-4 lg:grid-cols-2">
                    {workplaces.data.map((workplace) => (
                        <article
                            className="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900"
                            key={workplace.id}
                        >
                            <div className="flex items-start justify-between gap-3">
                                <div>
                                    <h2 className="font-semibold">
                                        {workplace.name}
                                    </h2>
                                    <p className="text-sm text-slate-500">
                                        {workplace.business_field ??
                                            'Bidang usaha belum diisi'}
                                    </p>
                                </div>
                                <Form
                                    {...pkl.admin.workplaces.destroy.form(
                                        workplace.id,
                                    )}
                                    onBefore={() =>
                                        window.confirm(
                                            `Hapus ${workplace.name} beserta arsip MoU-nya?`,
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
                            <p className="mt-3 text-sm text-slate-600 dark:text-slate-400">
                                {workplace.address}
                            </p>
                            <p className="mt-2 text-sm text-slate-500">
                                Kontak: {workplace.contact_name ?? '—'} ·{' '}
                                {workplace.phone ?? '—'}
                            </p>
                            <p className="mt-1 text-sm text-slate-500">
                                Kuota:{' '}
                                {workplace.maximum_capacity ?? 'Tanpa batas'} ·{' '}
                                {workplace.memorandums_count} arsip MoU
                            </p>
                            <Link
                                className="mt-4 inline-flex rounded-lg border border-blue-700 px-4 py-2 text-sm font-semibold text-blue-700 dark:text-blue-300"
                                href={pkl.admin.workplaces.show.url(
                                    workplace.id,
                                )}
                            >
                                Kelola tempat &amp; MoU
                            </Link>
                        </article>
                    ))}
                </section>
            )}
            <div className="flex items-center justify-between rounded-xl bg-white p-4 text-sm dark:bg-slate-900">
                {workplaces.prev_page_url ? (
                    <Link href={workplaces.prev_page_url}>Sebelumnya</Link>
                ) : (
                    <span className="text-slate-400">Sebelumnya</span>
                )}
                <span>
                    Halaman {workplaces.current_page} dari{' '}
                    {workplaces.last_page}
                </span>
                {workplaces.next_page_url ? (
                    <Link href={workplaces.next_page_url}>Berikutnya</Link>
                ) : (
                    <span className="text-slate-400">Berikutnya</span>
                )}
            </div>
        </PklAdminLayout>
    );
}
