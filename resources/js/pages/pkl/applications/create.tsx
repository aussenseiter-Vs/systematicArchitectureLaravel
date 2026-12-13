import { Head, Link, useForm } from '@inertiajs/react';
import { type FormEvent } from 'react';
import pkl from '@/routes/pkl';

type Partner = { id: number; name: string; business_field: string | null };

const inputClass =
    'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 dark:border-slate-700 dark:bg-slate-950';

export default function CreatePklApplication({
    partners,
    flash,
}: {
    partners: Partner[];
    flash: { success: string | null };
}) {
    const form = useForm({
        applicant_name: '',
        email: '',
        phone: '',
        class_name: '',
        partner_option: 'existing',
        pkl_partner_id: '',
        proposed_partner_name: '',
        proposed_partner_business_field: '',
        proposed_partner_address: '',
        note: '',
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post(pkl.applications.store.url());
    }

    return (
        <>
            <Head title="Pengajuan Tempat PKL" />
            <main className="min-h-screen bg-slate-100 px-5 py-10 text-slate-950 sm:px-8 dark:bg-slate-950 dark:text-slate-100">
                <div className="mx-auto max-w-3xl space-y-6">
                    <header>
                        <Link
                            className="text-sm font-semibold text-blue-700 dark:text-blue-300"
                            href={pkl.entry.url()}
                        >
                            ← Portal PKL
                        </Link>
                        <h1 className="mt-3 text-3xl font-bold">
                            Ajukan tempat PKL
                        </h1>
                        <p className="mt-2 leading-7 text-slate-600 dark:text-slate-400">
                            Isi kontak yang dapat dihubungi dan pilih mitra,
                            atau usulkan tempat baru. Pengajuan akan ditinjau
                            oleh tim PKL.
                        </p>
                    </header>

                    {flash.success && (
                        <p
                            className="rounded-xl border border-emerald-300 bg-emerald-50 p-4 text-sm text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-100"
                            role="status"
                        >
                            {flash.success}
                        </p>
                    )}

                    <form
                        className="grid gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 dark:border-slate-800 dark:bg-slate-900"
                        onSubmit={submit}
                    >
                        <div className="grid gap-5 sm:grid-cols-2">
                            <Field
                                error={form.errors.applicant_name}
                                id="applicant_name"
                                label="Nama lengkap"
                            >
                                <input
                                    autoComplete="name"
                                    className={inputClass}
                                    id="applicant_name"
                                    onChange={(event) =>
                                        form.setData(
                                            'applicant_name',
                                            event.target.value,
                                        )
                                    }
                                    required
                                    value={form.data.applicant_name}
                                />
                            </Field>
                            <Field
                                error={form.errors.class_name}
                                id="class_name"
                                label="Kelas (opsional)"
                            >
                                <input
                                    className={inputClass}
                                    id="class_name"
                                    onChange={(event) =>
                                        form.setData(
                                            'class_name',
                                            event.target.value,
                                        )
                                    }
                                    value={form.data.class_name}
                                />
                            </Field>
                            <Field
                                error={form.errors.email}
                                id="email"
                                label="Email"
                            >
                                <input
                                    autoComplete="email"
                                    className={inputClass}
                                    id="email"
                                    onChange={(event) =>
                                        form.setData(
                                            'email',
                                            event.target.value,
                                        )
                                    }
                                    required
                                    type="email"
                                    value={form.data.email}
                                />
                            </Field>
                            <Field
                                error={form.errors.phone}
                                id="phone"
                                label="Nomor telepon (opsional)"
                            >
                                <input
                                    autoComplete="tel"
                                    className={inputClass}
                                    id="phone"
                                    onChange={(event) =>
                                        form.setData(
                                            'phone',
                                            event.target.value,
                                        )
                                    }
                                    value={form.data.phone}
                                />
                            </Field>
                        </div>

                        <fieldset className="grid gap-3">
                            <legend className="mb-2 text-sm font-semibold">
                                Tempat PKL
                            </legend>
                            <label className="flex items-center gap-3 rounded-xl border border-slate-200 p-4 dark:border-slate-800">
                                <input
                                    checked={
                                        form.data.partner_option === 'existing'
                                    }
                                    className="size-4 accent-blue-700"
                                    onChange={() => {
                                        form.setData(
                                            'partner_option',
                                            'existing',
                                        );
                                        form.setData(
                                            'proposed_partner_name',
                                            '',
                                        );
                                    }}
                                    type="radio"
                                />
                                <span className="text-sm font-medium">
                                    Pilih mitra yang terdaftar
                                </span>
                            </label>
                            {form.data.partner_option === 'existing' && (
                                <Field
                                    error={form.errors.pkl_partner_id}
                                    id="pkl_partner_id"
                                    label="Mitra"
                                >
                                    <select
                                        className={inputClass}
                                        id="pkl_partner_id"
                                        onChange={(event) =>
                                            form.setData(
                                                'pkl_partner_id',
                                                event.target.value,
                                            )
                                        }
                                        required
                                        value={form.data.pkl_partner_id}
                                    >
                                        <option value="">Pilih mitra</option>
                                        {partners.map((partner) => (
                                            <option
                                                key={partner.id}
                                                value={partner.id}
                                            >
                                                {partner.name}
                                                {partner.business_field
                                                    ? ` — ${partner.business_field}`
                                                    : ''}
                                            </option>
                                        ))}
                                    </select>
                                    {partners.length === 0 && (
                                        <p className="mt-2 text-sm text-slate-600 dark:text-slate-400">
                                            Belum ada mitra yang dapat dipilih.
                                            Anda dapat mengusulkan tempat baru.
                                        </p>
                                    )}
                                </Field>
                            )}
                            <label className="flex items-center gap-3 rounded-xl border border-slate-200 p-4 dark:border-slate-800">
                                <input
                                    checked={form.data.partner_option === 'new'}
                                    className="size-4 accent-blue-700"
                                    onChange={() => {
                                        form.setData('partner_option', 'new');
                                        form.setData('pkl_partner_id', '');
                                    }}
                                    type="radio"
                                />
                                <span className="text-sm font-medium">
                                    Usulkan tempat PKL baru
                                </span>
                            </label>
                            {form.data.partner_option === 'new' && (
                                <div className="grid gap-5 sm:grid-cols-2">
                                    <Field
                                        error={
                                            form.errors.proposed_partner_name
                                        }
                                        id="proposed_partner_name"
                                        label="Nama perusahaan"
                                    >
                                        <input
                                            className={inputClass}
                                            id="proposed_partner_name"
                                            onChange={(event) =>
                                                form.setData(
                                                    'proposed_partner_name',
                                                    event.target.value,
                                                )
                                            }
                                            required
                                            value={
                                                form.data.proposed_partner_name
                                            }
                                        />
                                    </Field>
                                    <Field
                                        error={
                                            form.errors
                                                .proposed_partner_business_field
                                        }
                                        id="proposed_partner_business_field"
                                        label="Bidang usaha (opsional)"
                                    >
                                        <input
                                            className={inputClass}
                                            id="proposed_partner_business_field"
                                            onChange={(event) =>
                                                form.setData(
                                                    'proposed_partner_business_field',
                                                    event.target.value,
                                                )
                                            }
                                            value={
                                                form.data
                                                    .proposed_partner_business_field
                                            }
                                        />
                                    </Field>
                                    <div className="sm:col-span-2">
                                        <Field
                                            error={
                                                form.errors
                                                    .proposed_partner_address
                                            }
                                            id="proposed_partner_address"
                                            label="Alamat perusahaan"
                                        >
                                            <textarea
                                                className={inputClass}
                                                id="proposed_partner_address"
                                                onChange={(event) =>
                                                    form.setData(
                                                        'proposed_partner_address',
                                                        event.target.value,
                                                    )
                                                }
                                                required
                                                rows={3}
                                                value={
                                                    form.data
                                                        .proposed_partner_address
                                                }
                                            />
                                        </Field>
                                    </div>
                                </div>
                            )}
                        </fieldset>

                        <Field
                            error={form.errors.note}
                            id="note"
                            label="Catatan (opsional)"
                        >
                            <textarea
                                className={inputClass}
                                id="note"
                                onChange={(event) =>
                                    form.setData('note', event.target.value)
                                }
                                rows={3}
                                value={form.data.note}
                            />
                        </Field>

                        <div className="flex flex-wrap items-center gap-3">
                            <button
                                className="rounded-lg bg-blue-700 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
                                disabled={form.processing}
                                type="submit"
                            >
                                {form.processing
                                    ? 'Mengirim…'
                                    : 'Kirim pengajuan'}
                            </button>
                            <Link
                                className="rounded-lg border border-slate-300 px-5 py-3 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"
                                href={pkl.partners.index.url()}
                            >
                                Lihat mitra
                            </Link>
                        </div>
                    </form>
                </div>
            </main>
        </>
    );
}

function Field({
    children,
    error,
    id,
    label,
}: {
    children: React.ReactNode;
    error?: string;
    id: string;
    label: string;
}) {
    return (
        <div>
            <label className="mb-2 block text-sm font-semibold" htmlFor={id}>
                {label}
            </label>
            {children}
            {error && (
                <p className="mt-1 text-sm text-red-700 dark:text-red-300">
                    {error}
                </p>
            )}
        </div>
    );
}
