import { Head, router, useForm } from '@inertiajs/react';
import PrimaryButton from '@/Components/PrimaryButton';
import InputError from '@/Components/InputError';

export default function Index({ users, permissions, selectedUser, canAssignManageUsers }) {
    const { data, setData, put, processing, errors } = useForm({
        permissions: selectedUser?.permissions ?? [],
    });
    const permissionError = errors.permissions
        ?? Object.entries(errors).find(([key]) => key.startsWith('permissions.'))?.[1];

    const selectUser = (event) => {
        const userId = event.target.value;

        router.get(
            route('permissions.index'),
            userId ? { user_id: userId } : {},
            {
                preserveScroll: true,
                preserveState: false,
            },
        );
    };

    const handlePermissionChange = (permission, isChecked) => {
        const nextPermissions = isChecked
            ? [...data.permissions, permission]
            : data.permissions.filter((item) => item !== permission);

        setData('permissions', nextPermissions);
    };

    const submitPermissions = (event) => {
        event.preventDefault();

        if (selectedUser) {
            put(route('permissions.update', selectedUser.id));
        }
    };

    return (
        <>
            <Head title="Manajemen Permission" />

            <div className="px-4 pt-3 sm:px-6 lg:px-8">
                <h2 className="text-2xl font-semibold leading-tight tracking-tight text-slate-900">
                    Manajemen Permission
                </h2>
                <p className="mt-1 text-sm text-gray-600">
                    Pilih pengguna untuk melihat dan mengatur permission yang diberikan langsung kepadanya.
                </p>
            </div>

            <div className="pt-6 pb-8">
                <div className="w-full px-4 sm:px-6 lg:px-8">
                    <div className="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                        <form onSubmit={submitPermissions}>
                            <div className="border-b border-gray-200 p-6">
                                <label htmlFor="permission-user" className="block">
                                    <span className="mb-1.5 block text-sm font-medium text-gray-700">
                                        Pilih pengguna
                                    </span>
                                    <select
                                        id="permission-user"
                                        value={selectedUser?.id ?? ''}
                                        onChange={selectUser}
                                        className="block w-full rounded-md border-gray-300 bg-white text-gray-900 focus:border-siarsip-terracotta focus:ring-siarsip-terracotta sm:max-w-xl"
                                    >
                                        <option value="">Pilih pengguna...</option>
                                        {users.map((user) => (
                                            <option key={user.id} value={user.id}>
                                                {user.name} — {user.email}
                                            </option>
                                        ))}
                                    </select>
                                </label>

                                {selectedUser && (
                                    <p className="mt-3 text-sm text-gray-600">
                                        Permission untuk <span className="font-medium text-gray-900">{selectedUser.name}</span>
                                    </p>
                                )}
                            </div>

                            <div className="p-6">
                                <div className="mb-4">
                                    <h3 className="text-base font-semibold text-gray-900">
                                        Katalog Permission
                                    </h3>
                                    <p className="mt-1 text-sm text-gray-600">
                                        Katalog tetap sama. Centang menunjukkan permission yang dimiliki pengguna terpilih.
                                    </p>
                                </div>

                                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    {permissions.map((permission) => {
                                        const isManageUsersPermission = permission === 'manage_users';
                                        const isDisabled = !selectedUser
                                            || selectedUser.isSuperAdmin
                                            || (isManageUsersPermission && !canAssignManageUsers);

                                        return (
                                            <label
                                                key={permission}
                                                className={`flex items-center gap-3 rounded-lg border border-gray-200 px-4 py-3 text-sm text-gray-700 ${
                                                    isDisabled ? 'cursor-not-allowed bg-gray-50' : 'cursor-pointer hover:bg-gray-50'
                                                }`}
                                            >
                                                <input
                                                    type="checkbox"
                                                    value={permission}
                                                    checked={Boolean(selectedUser && (
                                                        selectedUser.isSuperAdmin
                                                        || data.permissions.includes(permission)
                                                    ))}
                                                    disabled={isDisabled}
                                                    onChange={(event) => handlePermissionChange(permission, event.target.checked)}
                                                    className="h-4 w-4 rounded border-gray-300 text-siarsip-terracotta focus:ring-siarsip-terracotta"
                                                />
                                                <span>{permission.replace(/[-_]/g, ' ')}</span>
                                            </label>
                                        );
                                    })}
                                </div>

                                <InputError message={permissionError} className="mt-3" />

                                {selectedUser?.isSuperAdmin && (
                                    <p className="mt-3 text-sm text-gray-600">
                                        Super Admin melewati seluruh permission; daftar ini tidak dapat diubah.
                                    </p>
                                )}

                                <div className="mt-6 flex justify-end">
                                    <PrimaryButton disabled={!selectedUser || selectedUser.isSuperAdmin || processing}>
                                        {processing ? 'Menyimpan...' : 'Simpan Permission'}
                                    </PrimaryButton>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </>
    );
}
