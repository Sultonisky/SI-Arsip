import { Head, router, useForm, usePage } from '@inertiajs/react';
import { DialogTitle } from '@headlessui/react';
import VisibilityOffRoundedIcon from '@mui/icons-material/VisibilityOffRounded';
import VisibilityRoundedIcon from '@mui/icons-material/VisibilityRounded';
import { useState } from 'react';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import Modal from '@/Components/Modal';
import TablePagination from '@/Components/Dashboard/TablePagination';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import SelectInput from '@/Components/SelectInput';
import SearchInput from '@/Components/SearchInput';
import TextInput from '@/Components/TextInput';

const numberFormatter = new Intl.NumberFormat('id-ID');
const roleBadgeClasses = {
    'Super Admin': 'border-red-200 bg-red-50 text-red-700',
    Admin: 'border-blue-200 bg-blue-50 text-blue-700',
    User: 'border-emerald-200 bg-emerald-50 text-emerald-700',
};

export default function Index({ users, totalCount, roles, permissions, filters }) {
    const pageErrors = usePage().props.errors ?? {};
    const [editUserModal, setEditUserModal] = useState(false);
    const [statusConfirmation, setStatusConfirmation] = useState(null);
    const [statusUpdatingUserId, setStatusUpdatingUserId] = useState(null);
    const [showPassword, setShowPassword] = useState(false);
    const [showPasswordConfirmation, setShowPasswordConfirmation] = useState(false);
    const [selectedUser, setSelectedUser] = useState(null);
    const [search, setSearch] = useState(filters.search ?? '');
    const [roleFilter, setRoleFilter] = useState(filters.role ?? '');

    const { data, setData, put, processing, errors, reset } = useForm({
        name: '',
        email: '',
        nrp_nip: '',
        rank_grade: '',
        position_title: '',
        subbagian: '',
        password: '',
        password_confirmation: '',
        role: 'User',
        permissions: [],
    });

    const openEditUserModal = (user) => {
        setSelectedUser(user);
        setData({
            name: user.name ?? '',
            email: user.email ?? '',
            nrp_nip: user.nrp_nip ?? '',
            rank_grade: user.rank_grade ?? '',
            position_title: user.position_title ?? '',
            subbagian: user.subbagian ?? '',
            password: '',
            password_confirmation: '',
            role: user.roles?.[0] || 'User',
            permissions: user.permissions || [],
        });
        setShowPassword(false);
        setShowPasswordConfirmation(false);
        setEditUserModal(true);
    };

    const closeEditUserModal = () => {
        setEditUserModal(false);
        setSelectedUser(null);
        setShowPassword(false);
        setShowPasswordConfirmation(false);
        reset();
    };

    const handlePermissionChange = (permission, isChecked) => {
        if (isChecked) {
            setData('permissions', [...data.permissions, permission]);
        } else {
            setData('permissions', data.permissions.filter((item) => item !== permission));
        }
    };

    const submitUser = (e) => {
        e.preventDefault();
        put(route('users.update', selectedUser.id), {
            onSuccess: () => closeEditUserModal(),
        });
    };

    const openStatusConfirmation = (user) => {
        setStatusConfirmation({
            user,
            isActive: !user.is_active,
        });
    };

    const closeStatusConfirmation = () => {
        if (statusUpdatingUserId !== null) {
            return;
        }

        setStatusConfirmation(null);
    };

    const updateUserStatus = () => {
        if (!statusConfirmation) {
            return;
        }

        const { user, isActive } = statusConfirmation;

        router.put(route('users.update-status', user.id), {
            is_active: isActive,
        }, {
            preserveScroll: true,
            onStart: () => setStatusUpdatingUserId(user.id),
            onSuccess: () => setStatusConfirmation(null),
            onFinish: () => setStatusUpdatingUserId(null),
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
                    <div>
                        <h2 className="text-2xl font-semibold leading-tight tracking-tight text-slate-900">
                            Manajemen Pengguna
                        </h2>
                        <p className="mt-1 text-sm text-gray-600">
                            Total pengguna: <span className="font-semibold text-slate-900">{numberFormatter.format(totalCount)}</span>
                        </p>
                        {(filters.search || filters.role) && (
                            <p className="mt-1 text-sm text-gray-600">
                                Hasil pencarian: {numberFormatter.format(users.total)}
                            </p>
                        )}
                    </div>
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
                                <div>
                                    <SearchInput
                                        id="user-search"
                                        label="Cari nama atau email"
                                        value={search}
                                        onChange={(event) => setSearch(event.target.value)}
                                    />
                                    <InputError message={pageErrors.search} className="mt-1" />
                                </div>
                                <div>
                                    <SelectInput
                                        id="user-role-filter"
                                        label="Filter peran"
                                        value={roleFilter}
                                        onChange={(event) => setRoleFilter(event.target.value)}
                                        options={[
                                            { value: '', label: 'Semua peran' },
                                            ...roles.map((role) => ({ value: role, label: role })),
                                        ]}
                                    />
                                    <InputError message={pageErrors.role} className="mt-1" />
                                </div>
                                <div className="flex gap-2">
                                    <PrimaryButton type="submit">Terapkan</PrimaryButton>
                                    <SecondaryButton
                                        type="button"
                                        onClick={clearFilters}
                                        className="!border-siarsip-terracotta !bg-transparent !text-siarsip-terracotta hover:!bg-siarsip-terracotta/10 focus:!ring-siarsip-terracotta"
                                    >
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
                                                    NRP / NIP
                                                </th>
                                                <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    Jabatan
                                                </th>
                                                <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    Peran
                                                </th>
                                                <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    Status
                                                </th>
                                                <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    Terdaftar
                                                </th>
                                                <th scope="col" className="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">
                                                    Aksi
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
                                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                                        {user.nrp_nip || '—'}
                                                    </td>
                                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                                        {user.position_title || '—'}
                                                    </td>
                                                    <td className="px-6 py-4 whitespace-nowrap">
                                                        {user.roles.length > 0 ? (
                                                            <div className="flex flex-wrap gap-2">
                                                                <span
                                                                    className={`inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium ${
                                                                        roleBadgeClasses[user.roles[0]] ?? 'border-gray-200 bg-gray-50 text-gray-700'
                                                                    }`}
                                                                >
                                                                    {user.roles[0]}
                                                                </span>
                                                                <span className="text-xs text-gray-500">
                                                                    {user.roles.includes('Super Admin')
                                                                        ? 'Semua permission'
                                                                        : `${user.permission_count} permission`}
                                                                </span>
                                                            </div>
                                                        ) : (
                                                            <span className="text-sm text-gray-500 italic">Tidak ada peran</span>
                                                        )}
                                                    </td>
                                                    <td className="px-6 py-4 whitespace-nowrap">
                                                        <span
                                                            className={`inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium ${
                                                                user.is_active
                                                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                                                    : 'border-red-200 bg-red-50 text-red-700'
                                                            }`}
                                                        >
                                                            {user.is_active ? 'Aktif' : 'Nonaktif'}
                                                        </span>
                                                    </td>
                                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                                        {user.created_at}
                                                    </td>
                                                    <td className="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                                        <div className="flex justify-end gap-2">
                                                            {user.can_edit && (
                                                                <button
                                                                    type="button"
                                                                    onClick={() => openEditUserModal(user)}
                                                                    className="rounded-md border border-siarsip-terracotta px-3 py-1.5 text-sm font-medium text-gray-700 transition hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-siarsip-terracotta"
                                                                >
                                                                    Edit
                                                                </button>
                                                            )}
                                                            {user.can_manage_status && (
                                                                <button
                                                                    type="button"
                                                                    onClick={() => openStatusConfirmation(user)}
                                                                    disabled={statusUpdatingUserId === user.id}
                                                                    className={`rounded-md border px-3 py-1.5 text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-offset-1 disabled:cursor-not-allowed disabled:opacity-50 ${
                                                                        user.is_active
                                                                            ? 'border-red-300 text-red-700 hover:bg-red-50 focus:ring-red-500'
                                                                            : 'border-emerald-300 text-emerald-700 hover:bg-emerald-50 focus:ring-emerald-500'
                                                                    }`}
                                                                >
                                                                    {statusUpdatingUserId === user.id
                                                                        ? 'Menyimpan...'
                                                                        : user.is_active
                                                                            ? 'Nonaktifkan'
                                                                            : 'Aktifkan'}
                                                                </button>
                                                            )}
                                                        </div>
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

            <Modal show={editUserModal} onClose={closeEditUserModal}>
                <div className="p-6 text-gray-800">
                    <h2 className="text-lg font-medium text-gray-900 mb-4">
                        Edit Pengguna
                    </h2>

                    <form onSubmit={submitUser}>
                        <div className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
                            {[
                                { key: 'name', label: 'Nama', type: 'text', required: true },
                                { key: 'email', label: 'Email', type: 'email', required: true },
                                { key: 'nrp_nip', label: 'NRP / NIP', type: 'text' },
                                { key: 'rank_grade', label: 'Pangkat / Golongan', type: 'text' },
                                { key: 'position_title', label: 'Jabatan', type: 'text' },
                                { key: 'subbagian', label: 'Subbagian', type: 'text' },
                            ].map(({ key, label, type, required }) => (
                                <div key={key}>
                                    <InputLabel htmlFor={`user-${key}`} value={label} className="mb-1" />
                                    <TextInput
                                        id={`user-${key}`}
                                        type={type}
                                        value={data[key]}
                                        onChange={(event) => setData(key, event.target.value)}
                                        required={required}
                                        maxLength={255}
                                        className="mt-1 block w-full"
                                    />
                                    <InputError message={errors[key]} className="mt-1" />
                                </div>
                            ))}
                            {[
                                {
                                    key: 'password',
                                    label: 'Password baru',
                                    visible: showPassword,
                                    toggleVisibility: () => setShowPassword((isVisible) => !isVisible),
                                },
                                {
                                    key: 'password_confirmation',
                                    label: 'Konfirmasi password baru',
                                    visible: showPasswordConfirmation,
                                    toggleVisibility: () => setShowPasswordConfirmation((isVisible) => !isVisible),
                                },
                            ].map(({ key, label, visible, toggleVisibility }) => (
                                <div key={key}>
                                    <InputLabel htmlFor={`user-${key}`} value={label} className="mb-1" />
                                    <div className="relative mt-1">
                                        <TextInput
                                            id={`user-${key}`}
                                            type={visible ? 'text' : 'password'}
                                            value={data[key]}
                                            onChange={(event) => setData(key, event.target.value)}
                                            autoComplete="new-password"
                                            maxLength={255}
                                            className="block w-full pr-11"
                                        />
                                        <button
                                            type="button"
                                            onClick={toggleVisibility}
                                            aria-label={visible ? 'Sembunyikan password' : 'Tampilkan password'}
                                            aria-pressed={visible}
                                            className="absolute inset-y-0 right-0 flex w-10 items-center justify-center rounded-r-md text-gray-500 transition-colors hover:text-siarsip-terracotta focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-siarsip-terracotta"
                                        >
                                            {visible
                                                ? <VisibilityOffRoundedIcon fontSize="small" aria-hidden="true" />
                                                : <VisibilityRoundedIcon fontSize="small" aria-hidden="true" />}
                                        </button>
                                    </div>
                                    {key === 'password' && (
                                        <p className="mt-1 text-xs text-gray-500">
                                            Kosongkan jika tidak ingin mengganti password.
                                        </p>
                                    )}
                                    <InputError message={errors[key]} className="mt-1" />
                                </div>
                            ))}
                        </div>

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
                            <SecondaryButton onClick={closeEditUserModal} disabled={processing}>
                                Batal
                            </SecondaryButton>

                            <PrimaryButton className="ml-3" disabled={processing}>
                                {processing ? 'Menyimpan...' : 'Simpan Perubahan'}
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </Modal>

            <Modal
                show={statusConfirmation !== null}
                onClose={closeStatusConfirmation}
                closeable={statusUpdatingUserId === null}
                maxWidth="md"
            >
                {statusConfirmation && (
                    <div className="p-6 text-gray-800">
                        <DialogTitle
                            as="h2"
                            className="text-lg font-semibold text-gray-900"
                        >
                            {statusConfirmation.isActive ? 'Aktifkan akun pengguna?' : 'Nonaktifkan akun pengguna?'}
                        </DialogTitle>
                        <p className="mt-3 text-sm text-gray-600">
                            Anda akan {statusConfirmation.isActive ? 'mengaktifkan' : 'menonaktifkan'} akun{' '}
                            <span className="font-medium text-gray-900">{statusConfirmation.user.name}</span>.
                        </p>
                        <p className={`mt-3 rounded-md border p-3 text-sm ${
                            statusConfirmation.isActive
                                ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                                : 'border-red-200 bg-red-50 text-red-800'
                        }`}>
                            {statusConfirmation.isActive
                                ? 'Pengguna dapat masuk kembali dengan kredensial yang valid.'
                                : 'Pengguna tidak dapat masuk selama akunnya dinonaktifkan.'}
                        </p>
                        <div className="mt-6 flex justify-end gap-3">
                            <SecondaryButton
                                type="button"
                                onClick={closeStatusConfirmation}
                                disabled={statusUpdatingUserId !== null}
                                className="!border-gray-300 !bg-white !text-gray-700 hover:!bg-gray-50 focus:!ring-siarsip-terracotta"
                            >
                                Batal
                            </SecondaryButton>
                            <PrimaryButton
                                type="button"
                                onClick={updateUserStatus}
                                loading={statusUpdatingUserId === statusConfirmation.user.id}
                                className={statusConfirmation.isActive
                                    ? ''
                                    : '!bg-red-700 hover:!bg-red-800 focus:!bg-red-800 active:!bg-red-800 focus:!ring-red-700'}
                            >
                                {statusUpdatingUserId === statusConfirmation.user.id
                                    ? 'Memproses...'
                                    : statusConfirmation.isActive
                                        ? 'Ya, Aktifkan'
                                        : 'Ya, Nonaktifkan'}
                            </PrimaryButton>
                        </div>
                    </div>
                )}
            </Modal>
        </>
    );
}
