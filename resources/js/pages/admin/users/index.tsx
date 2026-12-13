import { Link, router } from '@inertiajs/react';
import { type FormEvent, useState } from 'react';
import AdminLayout from '@/components/admin-layout';
import admin from '@/routes/admin';

type UserSummary = {
    id: number;
    name: string;
    email: string;
    isActive: boolean;
    isSuperAdmin: boolean;
    rolesByModule: Record<string, string[]>;
};

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type UsersIndexProps = {
    users: {
        data: UserSummary[];
        current_page: number;
        last_page: number;
        links: PaginationLink[];
        total: number;
    };
    filters: {
        q: string;
    };
    modules: Array<{
        kode: string;
        nama: string;
    }>;
};

function paginationLabel(label: string): string {
    return label
        .replaceAll('&laquo;', '‹')
        .replaceAll('&raquo;', '›')
        .replace(/<[^>]*>/g, '');
}

export default function UsersIndex({
    users,
    filters,
    modules,
}: UsersIndexProps) {
    const [search, setSearch] = useState(filters.q);

    function submitSearch(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        router.get(
            admin.users.index.url({
                query: search.trim() === '' ? {} : { q: search.trim() },
            }),
            {},
            { preserveState: true, replace: true },
        );
    }

    return (
        <AdminLayout title="Kelola Pengguna">
            <div className="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <p className="text-sm text-slate-600 dark:text-slate-400">
                        Buat akun bersama dan atur role akses tiap modul.
                    </p>
                    <p className="mt-1 text-sm font-medium">
                        {users.total} pengguna
                    </p>
                </div>
                <div className="flex flex-col gap-3 sm:flex-row">
                    <form
                        className="flex gap-2"
                        onSubmit={submitSearch}
                        role="search"
                    >
                        <label className="sr-only" htmlFor="user-search">
                            Cari nama atau email
                        </label>
                        <input
                            className="min-w-0 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 sm:w-64 dark:border-slate-700 dark:bg-slate-900"
                            id="user-search"
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder="Cari nama atau email"
                            type="search"
                            value={search}
                        />
                        <button
                            className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"
                            type="submit"
                        >
                            Cari
                        </button>
                    </form>
                    <Link
                        className="rounded-lg bg-blue-700 px-4 py-2 text-center text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700"
                        href={admin.users.create()}
                    >
                        Tambah pengguna
                    </Link>
                </div>
            </div>

            <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                {users.data.length > 0 ? (
                    <>
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[760px] text-left text-sm">
                                <thead className="bg-slate-50 text-slate-600 dark:bg-slate-800/60 dark:text-slate-300">
                                    <tr>
                                        <th
                                            className="px-5 py-3 font-semibold"
                                            scope="col"
                                        >
                                            Pengguna
                                        </th>
                                        {modules.map((module) => (
                                            <th
                                                className="px-5 py-3 font-semibold"
                                                key={module.kode}
                                                scope="col"
                                            >
                                                {module.nama}
                                            </th>
                                        ))}
                                        <th
                                            className="px-5 py-3 font-semibold"
                                            scope="col"
                                        >
                                            Aksi
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-200 dark:divide-slate-800">
                                    {users.data.map((user) => (
                                        <tr key={user.id}>
                                            <td className="px-5 py-4">
                                                <p className="font-semibold">
                                                    {user.name}
                                                </p>
                                                <p className="text-slate-600 dark:text-slate-400">
                                                    {user.email}
                                                </p>
                                                <div className="mt-2 flex flex-wrap gap-2">
                                                    {user.isSuperAdmin && (
                                                        <span className="rounded-full bg-slate-900 px-2.5 py-1 text-xs font-semibold text-white dark:bg-slate-100 dark:text-slate-950">
                                                            Super Admin
                                                        </span>
                                                    )}
                                                    {!user.isActive && (
                                                        <span className="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-900 dark:bg-amber-950 dark:text-amber-200">
                                                            Nonaktif
                                                        </span>
                                                    )}
                                                </div>
                                            </td>
                                            {modules.map((module) => (
                                                <td
                                                    className="px-5 py-4"
                                                    key={module.kode}
                                                >
                                                    {user.rolesByModule[
                                                        module.kode
                                                    ]?.length ? (
                                                        <div className="flex flex-wrap gap-1.5">
                                                            {user.rolesByModule[
                                                                module.kode
                                                            ].map((role) => (
                                                                <span
                                                                    className="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-800 dark:bg-blue-950 dark:text-blue-200"
                                                                    key={role}
                                                                >
                                                                    {role}
                                                                </span>
                                                            ))}
                                                        </div>
                                                    ) : (
                                                        <span className="text-slate-400">
                                                            —
                                                        </span>
                                                    )}
                                                </td>
                                            ))}
                                            <td className="px-5 py-4">
                                                <Link
                                                    className="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"
                                                    href={admin.users.access(
                                                        user.id,
                                                    )}
                                                >
                                                    Kelola akses
                                                </Link>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                        {users.last_page > 1 && (
                            <nav
                                aria-label="Halaman pengguna"
                                className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-5 py-4 dark:border-slate-800"
                            >
                                <p className="text-sm text-slate-600 dark:text-slate-400">
                                    Halaman {users.current_page} dari{' '}
                                    {users.last_page}
                                </p>
                                <div className="flex flex-wrap gap-1">
                                    {users.links.map((link, index) =>
                                        link.url ? (
                                            <Link
                                                aria-current={
                                                    link.active
                                                        ? 'page'
                                                        : undefined
                                                }
                                                className={`rounded-md px-3 py-2 text-sm ${
                                                    link.active
                                                        ? 'bg-blue-700 font-semibold text-white'
                                                        : 'border border-slate-300 hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800'
                                                }`}
                                                href={link.url}
                                                key={`${link.label}-${index}`}
                                            >
                                                {paginationLabel(link.label)}
                                            </Link>
                                        ) : (
                                            <span
                                                aria-disabled="true"
                                                className="rounded-md px-3 py-2 text-sm text-slate-400"
                                                key={`${link.label}-${index}`}
                                            >
                                                {paginationLabel(link.label)}
                                            </span>
                                        ),
                                    )}
                                </div>
                            </nav>
                        )}
                    </>
                ) : (
                    <div className="px-6 py-12 text-center">
                        <h2 className="font-semibold">
                            Tidak ada pengguna ditemukan
                        </h2>
                        <p className="mt-2 text-sm text-slate-600 dark:text-slate-400">
                            {filters.q
                                ? 'Coba kata kunci lain atau hapus pencarian.'
                                : 'Buat akun pertama untuk mulai mengatur akses modul.'}
                        </p>
                    </div>
                )}
            </div>
        </AdminLayout>
    );
}
