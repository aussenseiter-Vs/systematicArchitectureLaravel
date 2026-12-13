import { Link, useForm } from '@inertiajs/react';
import { type FormEvent } from 'react';
import AdminLayout from '@/components/admin-layout';
import admin from '@/routes/admin';

type AccessPageProps = {
    user: {
        id: number;
        name: string;
        email: string;
        isSuperAdmin: boolean;
    };
    modules: Array<{
        id: number;
        code: string;
        name: string;
        roles: Array<{
            id: number;
            name: string;
        }>;
    }>;
    selectedRoleIds: number[];
    activeSuperAdminCount: number;
    currentAdminId: number;
    status?: string;
};

export default function UserAccess({
    user,
    modules,
    selectedRoleIds,
    activeSuperAdminCount,
    currentAdminId,
    status,
}: AccessPageProps) {
    const form = useForm({
        role_ids: selectedRoleIds,
        is_super_admin: user.isSuperAdmin,
    });
    const isCurrentAdmin = user.id === currentAdminId;
    const isOnlyActiveSuperAdmin =
        user.isSuperAdmin && activeSuperAdminCount <= 1;

    function toggleRole(roleId: number, checked: boolean) {
        form.setData(
            'role_ids',
            checked
                ? [...form.data.role_ids, roleId]
                : form.data.role_ids.filter((id) => id !== roleId),
        );
    }

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.put(admin.users.access.update.url(user.id), {
            preserveScroll: true,
        });
    }

    return (
        <AdminLayout title="Kelola Akses">
            <div className="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h2 className="text-xl font-bold">{user.name}</h2>
                    <p className="text-sm text-slate-600 dark:text-slate-400">
                        {user.email}
                    </p>
                </div>
                <Link
                    className="w-fit rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"
                    href={admin.users.index()}
                >
                    Kembali ke pengguna
                </Link>
            </div>

            {status && (
                <p
                    className="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-200"
                    role="status"
                >
                    {status}
                </p>
            )}

            <form className="grid gap-5" onSubmit={submit}>
                <div className="grid gap-4 md:grid-cols-3">
                    {modules.map((module) => (
                        <section
                            aria-labelledby={`module-${module.id}`}
                            className="rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900"
                            key={module.id}
                        >
                            <div className="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                                <h3
                                    className="font-bold"
                                    id={`module-${module.id}`}
                                >
                                    {module.name}
                                </h3>
                                <code className="text-xs text-slate-500">
                                    {module.code}
                                </code>
                            </div>
                            <div className="grid gap-3 p-5">
                                {module.roles.length > 0 ? (
                                    module.roles.map((role) => (
                                        <label
                                            className="flex items-center gap-3 text-sm"
                                            key={role.id}
                                        >
                                            <input
                                                checked={form.data.role_ids.includes(
                                                    role.id,
                                                )}
                                                className="size-4 accent-blue-700"
                                                onChange={(event) =>
                                                    toggleRole(
                                                        role.id,
                                                        event.target.checked,
                                                    )
                                                }
                                                type="checkbox"
                                            />
                                            {role.name}
                                        </label>
                                    ))
                                ) : (
                                    <p className="text-sm text-slate-600 dark:text-slate-400">
                                        Belum ada role di modul ini.
                                    </p>
                                )}
                            </div>
                        </section>
                    ))}
                </div>
                {form.errors.role_ids && (
                    <p className="text-sm text-red-700 dark:text-red-300">
                        {form.errors.role_ids}
                    </p>
                )}
                {form.errors['role_ids.0'] && (
                    <p className="text-sm text-red-700 dark:text-red-300">
                        {form.errors['role_ids.0']}
                    </p>
                )}

                <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <label className="flex items-start gap-3">
                        <input
                            checked={form.data.is_super_admin}
                            className="mt-1 size-4 accent-blue-700"
                            disabled={isCurrentAdmin}
                            onChange={(event) =>
                                form.setData(
                                    'is_super_admin',
                                    event.target.checked,
                                )
                            }
                            type="checkbox"
                        />
                        <span>
                            <span className="block font-semibold">
                                Super Admin
                            </span>
                            <span className="mt-1 block text-sm text-slate-600 dark:text-slate-400">
                                Akses panel administrasi lintas modul.
                            </span>
                        </span>
                    </label>
                    {isCurrentAdmin && (
                        <p className="mt-3 text-sm text-slate-600 dark:text-slate-400">
                            Anda tidak dapat mencabut status Super Admin dari
                            akun yang sedang digunakan.
                        </p>
                    )}
                    {isOnlyActiveSuperAdmin && !isCurrentAdmin && (
                        <p className="mt-3 text-sm text-amber-800 dark:text-amber-200">
                            Ini satu-satunya Super Admin aktif. Statusnya tidak
                            dapat dicabut.
                        </p>
                    )}
                    {form.errors.is_super_admin && (
                        <p className="mt-3 text-sm text-red-700 dark:text-red-300">
                            {form.errors.is_super_admin}
                        </p>
                    )}
                </section>

                <button
                    className="w-fit rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-700 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-slate-100 dark:text-slate-950 dark:hover:bg-white"
                    disabled={form.processing}
                    type="submit"
                >
                    {form.processing ? 'Menyimpan…' : 'Simpan akses'}
                </button>
            </form>
        </AdminLayout>
    );
}
