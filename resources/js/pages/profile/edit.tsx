import { Head, Link, router, useForm } from '@inertiajs/react';
import { type ChangeEvent, type FormEvent } from 'react';
import { home } from '@/routes';
import lms from '@/routes/lms';
import pkl from '@/routes/pkl';
import spmb from '@/routes/spmb';

type ModuleCode = 'pkl' | 'spmb' | 'lms';

type ProfilePageProps = {
    moduleCode: ModuleCode;
    status?: string;
    user: {
        name: string;
        email: string;
        avatarUrl: string | null;
        roles: string[];
    };
};

const profilePaths = {
    pkl: {
        update: pkl.profile.update.url(),
        password: pkl.profile.password.url(),
        avatar: pkl.profile.avatar.url(),
        deleteAvatar: pkl.profile.avatar.delete.url(),
    },
    spmb: {
        update: spmb.profile.update.url(),
        password: spmb.profile.password.url(),
        avatar: spmb.profile.avatar.url(),
        deleteAvatar: spmb.profile.avatar.delete.url(),
    },
    lms: {
        update: lms.profile.update.url(),
        password: lms.profile.password.url(),
        avatar: lms.profile.avatar.url(),
        deleteAvatar: lms.profile.avatar.delete.url(),
    },
} satisfies Record<
    ModuleCode,
    {
        update: string;
        password: string;
        avatar: string;
        deleteAvatar: string;
    }
>;

export default function EditProfile({
    moduleCode,
    status,
    user,
}: ProfilePageProps) {
    const paths = profilePaths[moduleCode];
    const profileForm = useForm({ name: user.name });
    const passwordForm = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });
    const avatarForm = useForm<{ avatar: File | null }>({ avatar: null });

    function updateProfile(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        profileForm.put(paths.update, { preserveScroll: true });
    }

    function updatePassword(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        passwordForm.put(paths.password, {
            preserveScroll: true,
            onSuccess: () => passwordForm.reset(),
        });
    }

    function updateAvatar(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        avatarForm.post(paths.avatar, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => avatarForm.reset(),
        });
    }

    function selectAvatar(event: ChangeEvent<HTMLInputElement>) {
        avatarForm.setData('avatar', event.target.files?.[0] ?? null);
    }

    function deleteAvatar() {
        router.delete(paths.deleteAvatar, { preserveScroll: true });
    }

    return (
        <>
            <Head title="Profil akun" />
            <div className="min-h-screen bg-slate-50 text-slate-950 dark:bg-slate-950 dark:text-slate-100">
                <header className="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                    <div className="mx-auto flex max-w-5xl items-center justify-between gap-4 px-5 py-4 sm:px-8">
                        <div>
                            <p className="text-sm font-semibold text-blue-700 uppercase dark:text-blue-300">
                                Portal {moduleCode.toUpperCase()}
                            </p>
                            <h1 className="text-xl font-bold">Profil akun</h1>
                        </div>
                        <Link
                            className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 dark:border-slate-700 dark:hover:bg-slate-800"
                            href={home()}
                        >
                            Beranda
                        </Link>
                    </div>
                </header>

                <main className="mx-auto max-w-5xl px-5 py-10 sm:px-8 sm:py-14">
                    <div className="mb-8">
                        <h2 className="text-3xl font-bold tracking-tight">
                            Informasi akun
                        </h2>
                        <p className="mt-2 text-slate-600 dark:text-slate-400">
                            Perubahan nama dan sandi berlaku untuk semua modul
                            yang menggunakan akun ini.
                        </p>
                    </div>

                    {status && (
                        <p
                            className="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-200"
                            role="status"
                        >
                            {status}
                        </p>
                    )}

                    <div className="grid gap-6 lg:grid-cols-2">
                        <section className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 dark:border-slate-800 dark:bg-slate-900">
                            <h3 className="text-xl font-bold">Profil saya</h3>
                            <div className="mt-6 flex flex-col items-start gap-4 sm:flex-row sm:items-center">
                                {user.avatarUrl ? (
                                    <img
                                        alt={`Foto profil ${user.name}`}
                                        className="size-20 rounded-full border border-slate-200 object-cover dark:border-slate-700"
                                        src={user.avatarUrl}
                                    />
                                ) : (
                                    <span
                                        aria-label={`Inisial ${user.name}`}
                                        className="flex size-20 items-center justify-center rounded-full bg-blue-100 text-2xl font-bold text-blue-800 dark:bg-blue-950 dark:text-blue-200"
                                    >
                                        {user.name.charAt(0).toUpperCase()}
                                    </span>
                                )}
                                <div>
                                    <p className="font-semibold">{user.name}</p>
                                    <p className="text-sm text-slate-600 dark:text-slate-400">
                                        Foto JPG, PNG, atau WebP (maks. 2 MB)
                                    </p>
                                </div>
                            </div>

                            <form
                                className="mt-5 grid gap-3"
                                onSubmit={updateAvatar}
                            >
                                <label
                                    className="text-sm font-semibold"
                                    htmlFor="avatar"
                                >
                                    Unggah foto profil
                                </label>
                                <input
                                    accept="image/jpeg,image/png,image/webp"
                                    className="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 dark:border-slate-700 dark:bg-slate-950 dark:file:bg-slate-800"
                                    id="avatar"
                                    onChange={selectAvatar}
                                    type="file"
                                />
                                {avatarForm.errors.avatar && (
                                    <p className="text-sm text-red-700 dark:text-red-300">
                                        {avatarForm.errors.avatar}
                                    </p>
                                )}
                                {avatarForm.progress && (
                                    <progress
                                        aria-label="Progres unggah foto"
                                        className="w-full accent-blue-700"
                                        max="100"
                                        value={avatarForm.progress.percentage}
                                    />
                                )}
                                <div className="flex flex-wrap gap-3">
                                    <button
                                        className="rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
                                        disabled={
                                            avatarForm.processing ||
                                            avatarForm.data.avatar === null
                                        }
                                        type="submit"
                                    >
                                        {avatarForm.processing
                                            ? 'Mengunggah…'
                                            : 'Simpan foto'}
                                    </button>
                                    {user.avatarUrl && (
                                        <button
                                            className="rounded-lg border border-red-300 px-4 py-2.5 text-sm font-semibold text-red-800 hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700 dark:border-red-900 dark:text-red-300 dark:hover:bg-red-950/40"
                                            onClick={deleteAvatar}
                                            type="button"
                                        >
                                            Hapus foto
                                        </button>
                                    )}
                                </div>
                            </form>

                            <form
                                className="mt-8 grid gap-5"
                                onSubmit={updateProfile}
                            >
                                <div className="grid gap-2">
                                    <label
                                        className="text-sm font-semibold"
                                        htmlFor="name"
                                    >
                                        Nama
                                    </label>
                                    <input
                                        autoComplete="name"
                                        className="rounded-lg border border-slate-300 bg-white px-3 py-2.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 dark:border-slate-700 dark:bg-slate-950"
                                        id="name"
                                        onChange={(event) =>
                                            profileForm.setData(
                                                'name',
                                                event.target.value,
                                            )
                                        }
                                        required
                                        value={profileForm.data.name}
                                    />
                                    {profileForm.errors.name && (
                                        <p className="text-sm text-red-700 dark:text-red-300">
                                            {profileForm.errors.name}
                                        </p>
                                    )}
                                </div>
                                <div className="grid gap-2">
                                    <label
                                        className="text-sm font-semibold"
                                        htmlFor="email"
                                    >
                                        Email
                                    </label>
                                    <input
                                        className="rounded-lg border border-slate-200 bg-slate-100 px-3 py-2.5 text-slate-600 dark:border-slate-800 dark:bg-slate-800 dark:text-slate-400"
                                        id="email"
                                        readOnly
                                        value={user.email}
                                    />
                                    <p className="text-sm text-slate-600 dark:text-slate-400">
                                        Email login hanya dapat diubah oleh
                                        administrator.
                                    </p>
                                </div>
                                <div className="grid gap-2">
                                    <span className="text-sm font-semibold">
                                        Peran di modul ini
                                    </span>
                                    <p className="rounded-lg bg-slate-100 px-3 py-2.5 text-sm dark:bg-slate-800">
                                        {user.roles.length > 0
                                            ? user.roles.join(', ')
                                            : 'Super admin'}
                                    </p>
                                </div>
                                <button
                                    className="w-fit rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
                                    disabled={profileForm.processing}
                                    type="submit"
                                >
                                    Simpan perubahan
                                </button>
                            </form>
                        </section>

                        <section className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 dark:border-slate-800 dark:bg-slate-900">
                            <h3 className="text-xl font-bold">Ganti sandi</h3>
                            <p className="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-400">
                                Masukkan sandi saat ini untuk mengubah sandi
                                akun bersama Anda.
                            </p>
                            <form
                                className="mt-6 grid gap-5"
                                onSubmit={updatePassword}
                            >
                                <PasswordField
                                    autoComplete="current-password"
                                    error={passwordForm.errors.current_password}
                                    id="current_password"
                                    label="Sandi saat ini"
                                    onChange={(value) =>
                                        passwordForm.setData(
                                            'current_password',
                                            value,
                                        )
                                    }
                                    value={passwordForm.data.current_password}
                                />
                                <PasswordField
                                    autoComplete="new-password"
                                    error={passwordForm.errors.password}
                                    id="password"
                                    label="Sandi baru (minimal 8 karakter)"
                                    onChange={(value) =>
                                        passwordForm.setData('password', value)
                                    }
                                    value={passwordForm.data.password}
                                />
                                <PasswordField
                                    autoComplete="new-password"
                                    error={
                                        passwordForm.errors
                                            .password_confirmation
                                    }
                                    id="password_confirmation"
                                    label="Konfirmasi sandi baru"
                                    onChange={(value) =>
                                        passwordForm.setData(
                                            'password_confirmation',
                                            value,
                                        )
                                    }
                                    value={
                                        passwordForm.data.password_confirmation
                                    }
                                />
                                <button
                                    className="w-fit rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-700 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-slate-100 dark:text-slate-950 dark:hover:bg-white"
                                    disabled={passwordForm.processing}
                                    type="submit"
                                >
                                    {passwordForm.processing
                                        ? 'Menyimpan…'
                                        : 'Ubah sandi'}
                                </button>
                            </form>
                        </section>
                    </div>
                    <p className="mt-8 text-sm leading-6 text-slate-600 dark:text-slate-400">
                        Akun digunakan bersama di modul PKL, SPMB, dan LMS.
                        Perubahan nama, sandi, dan foto profil berlaku lintas
                        modul.
                    </p>
                </main>
            </div>
        </>
    );
}

type PasswordFieldProps = {
    autoComplete: string;
    error: string | undefined;
    id: string;
    label: string;
    onChange: (value: string) => void;
    value: string;
};

function PasswordField({
    autoComplete,
    error,
    id,
    label,
    onChange,
    value,
}: PasswordFieldProps) {
    return (
        <div className="grid gap-2">
            <label className="text-sm font-semibold" htmlFor={id}>
                {label}
            </label>
            <input
                autoComplete={autoComplete}
                className="rounded-lg border border-slate-300 bg-white px-3 py-2.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 dark:border-slate-700 dark:bg-slate-950"
                id={id}
                onChange={(event) => onChange(event.target.value)}
                required
                type="password"
                value={value}
            />
            {error && (
                <p className="text-sm text-red-700 dark:text-red-300">
                    {error}
                </p>
            )}
        </div>
    );
}
