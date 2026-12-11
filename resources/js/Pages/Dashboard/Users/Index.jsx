import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import Modal from '@/Components/Modal';
import TablePagination from '@/Components/Dashboard/TablePagination';
import InputError from '@/Components/InputError';

export default function Index({ users, roles, permissions, filters }) {
    const pageErrors = usePage().props.errors ?? {};
    const [editAccessModal, setEditAccessModal] = useState(false);
    const [selectedUser, setSelectedUser] = useState(null);
    const [search, setSearch] = useState(filters.search ?? '');
    const [roleFilter, setRoleFilter] = useState(filters.role ?? '');

    const { data, setData, put, processing, errors, reset } = useForm({
        role: 'User',
        permissions: [],
    });

    const openEditAccessModal = (user) => {
        setSelectedUser(user);
        setData({
            role: user.roles?.[0] || 'User',
            permissions: user.permissions || [],
        });
        setEditAccessModal(true);
    };

    const closeEditAccessModal = () => {
        setEditAccessModal(false);
        setSelectedUser(null);
        reset();
    };

    const handlePermissionChange = (permission, isChecked) => {
        if (isChecked) {
            setData('permissions', [...data.permissions, permission]);
        } else {
            setData('permissions', data.permissions.filter((item) => item !== permission));
        }
    };

    const submitAccess = (e) => {
        e.preventDefault();
        put(route('users.update-access', selectedUser.id), {
            onSuccess: () => closeEditAccessModal(),
        });
    };

    const applyFilters = (e) => {
        e.preventDefault();
        const query = {};

        if (search.trim()) query.search = search.trim();
        if (roleFilter) query.role = roleFilter;

        router.get(route('users.index'), query, {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        });
    };

    const clearFilters = () => {
        setSearch('');
        setRoleFilter('');
        router.get(route('users.index'), {}, {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        });
    };

    return (
        <>
            <Head title="Pengguna" />

            <div className="px-4 pt-3 sm:px-6 lg:px-8">
                <div className="flex items-center justify-between">
                    <h2 className="text-2xl font-semibold leading-tight tracking-tight text-slate-900">
                        Manajemen Pengguna
                    </h2>
                    <PrimaryButton className="bg-siarsip-terracotta hover:bg-siarsip-terracottaDark focus:bg-siarsip-terracottaDark active:bg-siarsip-terracottaDark">
                        + Tambah Pengguna
                    </PrimaryButton>
                </div>
            </div>

            <div className="pt-6 pb-8">
                <div className="w-full px-4 sm:px-6 lg:px-8">
                    <div className="bg-white overflow-hidden shadow-sm sm:rounded-xl border border-gray-200">
                        <div className="p-6 text-gray-700">
                            <form
                                onSubmit={applyFilters}
                                className="mb-6 grid grid-cols-1 items-end gap-4 md:grid-cols-[minmax(0,1fr)_16rem_auto]"
                            >
                                <label htmlFor="user-search" className="block">
                                    <span className="mb-1.5 block text-sm font-medium text-gray-700">
                                        Cari nama atau email
                                    </span>
                                    <input
                                        id="user-search"
                                        type="search"
                                        value={search}
                                        onChange={(event) => setSearch(event.target.value)}
                                        maxLength={100}
                                        className="block w-full rounded-md border-gray-300 bg-white text-gray-900 placeholder:text-gray-500 focus:border-siarsip-terracotta focus:ring-siarsip-terracotta"
                                    />
                                    <InputError message={pageErrors.search} className="mt-1" />
                                </label>
                                <label htmlFor="user-role-filter" className="block">
                                    <span className="mb-1.5 block text-sm font-medium text-gray-700">
                                        Filter peran
                                    </span>
                                    <select
                                        id="user-role-filter"
                                        value={roleFilter}
                                        onChange={(event) => setRoleFilter(event.target.value)}
                                        className="block w-full rounded-md border-gray-300 bg-white text-gray-900 focus:border-siarsip-terracotta focus:ring-siarsip-terracotta"
                                    >
                                        <option value="">Semua peran</option>
                                        {roles.map((role) => (
                                            <option key={role} value={role}>
                                                {role}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError message={pageErrors.role} className="mt-1" />
                                </label>
                                <div className="flex gap-2">
                                    <PrimaryButton type="submit">Terapkan</PrimaryButton>
                                    <SecondaryButton type="button" onClick={clearFilters}>
                                        Reset
                                    </SecondaryButton>
                                </div>
                            </form>

                            {users.data.length === 0 ? (
                                <div className="text-center py-12">
                                    <h3 className="text-lg font-medium text-gray-900 mb-2">
                                        {filters.search || filters.role
                                            ? 'Tidak ada pengguna yang cocok'
                                            : 'Belum ada pengguna'}
                                    </h3>
                                    <p className="text-gray-600">
                                        {filters.search || filters.role
                                            ? 'Ubah kata pencarian atau filter peran, lalu coba lagi.'
                                            : 'Belum ada akun pengguna untuk ditampilkan.'}
                                    </p>
                                </div>
                            ) : (
                                <div className="overflow-x-auto">
                                    <table className="min-w-full divide-y divide-gray-200">
                                        <thead>
                                            <tr>
                                                <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    Nama & Email
                                                </th>
                                                <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    Jabatan / Peran
                                                </th>
                                                <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    Terdaftar
                                                </th>
                                                <th scope="col" className="relative px-6 py-3 text-right">
                                                    <span className="sr-only">Aksi</span>
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-gray-200">
                                            {users.data.map((user) => (
                                                <tr key={user.id} className="hover:bg-gray-50 transition-colors">
                                                    <td className="px-6 py-4 whitespace-nowrap">
                                                        <div className="text-sm font-medium text-gray-900">{user.name}</div>
                                                        <div className="text-sm text-gray-500">{user.email}</div>
                                                    </td>
                                                    <td className="px-6 py-4 whitespace-nowrap">
                                                        {user.roles.length > 0 ? (
                                                            <div className="flex flex-wrap gap-2">
                                                                <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-50 text-red-700 border border-red-200">
                                                                    {user.roles[0]}
                                                                </span>
                                                                <span className="text-xs text-gray-500">
                                                                    {user.permissions.length} permission
                                                                </span>
                                                            </div>
                                                        ) : (
                                                            <span className="text-sm text-gray-500 italic">Tidak ada peran</span>
                                                        )}
                                                    </td>
                                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                                        {user.created_at}
                                                    </td>
                                                    <td className="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                                        {user.can_edit_access && (
                                                            <button
                                                                onClick={() => openEditAccessModal(user)}
                                                                className="text-siarsip-terracotta hover:text-red-400 transition-colors"
                                                            >
                                                                Edit Akses
                                                            </button>
                                                        )}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </div>
                        <TablePagination pagination={users} />
                    </div>
                </div>
            </div>

            <Modal show={editAccessModal} onClose={closeEditAccessModal}>
                <div className="p-6 text-gray-800">
                    <h2 className="text-lg font-medium text-gray-900 mb-4">
                        Edit Akses Pengguna
                    </h2>
                    
                    {selectedUser && (
                        <div className="mb-6 bg-gray-50 p-4 rounded-md border border-gray-200">
                            <p className="text-sm text-gray-700 mb-1"><span className="font-semibold text-gray-900">Nama:</span> {selectedUser.name}</p>
                            <p className="text-sm text-gray-700"><span className="font-semibold text-gray-900">Email:</span> {selectedUser.email}</p>
                        </div>
                    )}

                    <form onSubmit={submitAccess}>
                        <div className="mb-6">
                            <label className="block text-sm font-medium text-gray-700 mb-3">
                                Role:
                            </label>
                            <div className="flex flex-wrap gap-4">
                                {roles.map((role) => (
                                    <label key={role} className="flex items-center gap-2 text-sm text-gray-700">
                                        <div className="flex h-5 items-center">
                                            <input
                                                id={`role-${role}`}
                                                name="role"
                                                type="radio"
                                                value={role}
                                                checked={data.role === role}
                                                onChange={() => setData('role', role)}
                                                className="h-4 w-4 rounded border-gray-300 bg-white/5 text-siarsip-terracotta focus:ring-siarsip-terracotta"
                                            />
                                        </div>
                                        <span className="font-medium">{role}</span>
                                    </label>
                                ))}
                            </div>
                            {errors.role && (
                                <p className="mt-2 text-sm text-red-600">{errors.role}</p>
                            )}
                        </div>

                        <div className="mb-6">
                            <label className="block text-sm font-medium text-gray-700 mb-3">
                                Permission per pengguna:
                            </label>
                            <div className="grid max-h-64 grid-cols-1 gap-3 overflow-y-auto sm:grid-cols-2">
                                {permissions.map((permission) => (
                                    <label key={permission} className="flex items-start gap-2 text-sm text-gray-700">
                                        <input
                                            type="checkbox"
                                            value={permission}
                                            checked={data.permissions.includes(permission)}
                                            onChange={(event) => handlePermissionChange(permission, event.target.checked)}
                                            className="mt-0.5 h-4 w-4 rounded border-gray-300 text-siarsip-terracotta focus:ring-siarsip-terracotta"
                                        />
                                        <span>{permission.replace(/[-_]/g, ' ')}</span>
                                    </label>
                                ))}
                            </div>
                            {errors.permissions && (
                                <p className="mt-2 text-sm text-red-600">{errors.permissions}</p>
                            )}
                        </div>

                        <div className="mt-6 flex justify-end">
                            <SecondaryButton onClick={closeEditAccessModal} disabled={processing}>
                                Batal
                            </SecondaryButton>

                            <PrimaryButton className="ml-3" disabled={processing}>
                                {processing ? 'Menyimpan...' : 'Simpan Perubahan'}
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </Modal>
        </>
    );
}
