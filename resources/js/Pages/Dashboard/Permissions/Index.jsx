import { Head, router, useForm } from '@inertiajs/react';
import PrimaryButton from '@/Components/PrimaryButton';
import InputError from '@/Components/InputError';
import SelectInput from '@/Components/SelectInput';

const permissionDescriptions = {
    manage_users: 'Mengelola akun pengguna, termasuk data akun, role, dan permission yang diberikan.',
    manage_user_status: 'Mengaktifkan atau menonaktifkan akun pengguna.',
    view_audit_logs: 'Melihat dan mengunduh riwayat aktivitas pengguna di aplikasi.',
    manage_archive_years: 'Menambah, mengubah, serta mengaktifkan atau menonaktifkan tahun atau periode arsip.',
    create_archive: 'Membuat pengajuan arsip baru untuk diunggah dan diproses.',
    edit_archive: 'Mengubah nama dokumen arsip yang tersimpan.',
    manage_archive_status: 'Mengaktifkan atau menonaktifkan dokumen arsip tanpa menghapus berkas dari Google Drive.',
    approve_archive: 'Menyetujui atau menolak pengajuan arsip, termasuk mengirim dokumen yang disetujui ke Google Drive.',
    view_upload_pending: 'Melihat daftar pengajuan upload yang menunggu persetujuan.',
    view_upload_approved: 'Melihat riwayat pengajuan upload yang disetujui.',
    view_upload_rejected: 'Melihat riwayat pengajuan upload yang ditolak.',
    'view-terbatas': 'Melihat dan membuka dokumen dengan klasifikasi Terbatas.',
    'view-rahasia': 'Melihat dan membuka dokumen dengan klasifikasi Rahasia.',
    'upload-dokumen': 'Mengakses menu upload dan mengirim dokumen sebagai pengajuan arsip.',
    'manage-arsip': 'Akses penuh pengelolaan arsip, termasuk mengatur status tahun dan dokumen arsip serta memproses pengajuan.',
};

const permissionLabels = {
    manage_archive_status: 'Kelola status arsip',
};

const permissionSections = [
    {
        title: 'Pengguna & Akses',
        permissions: ['manage_users', 'manage_user_status'],
    },
    {
        title: 'Pengelolaan Arsip',
        permissions: ['manage-arsip', 'manage_archive_years', 'edit_archive', 'manage_archive_status'],
    },
    {
        title: 'Pengajuan Upload',
        permissions: [
            'upload-dokumen',
            'create_archive',
            'approve_archive',
            'view_upload_pending',
            'view_upload_approved',
            'view_upload_rejected',
        ],
    },
    {
        title: 'Klasifikasi Dokumen',
        permissions: ['view-terbatas', 'view-rahasia'],
    },
    {
        title: 'Audit & Aktivitas',
        permissions: ['view_audit_logs'],
    },
];

export default function Index({
    users,
    permissions,
    selectedUser,
    canAssignManageUsers,
    canAssignManageUserStatus,
}) {
    const { data, setData, put, processing, errors } = useForm({
        permissions: selectedUser?.permissions ?? [],
    });
    const permissionError = errors.permissions
        ?? Object.entries(errors).find(([key]) => key.startsWith('permissions.'))?.[1];
    const permissionGroups = permissionSections
        .map((section) => ({
            title: section.title,
            items: permissions.filter((permission) => section.permissions.includes(permission)),
        }))
        .filter((section) => section.items.length > 0);
    const uncategorizedPermissions = permissions.filter((permission) => (
        !permissionSections.some((section) => section.permissions.includes(permission))
    ));

    if (uncategorizedPermissions.length > 0) {
        permissionGroups.push({
            title: 'Lainnya',
            items: uncategorizedPermissions,
        });
    }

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
                                <div className="sm:max-w-xl">
                                    <SelectInput
                                        id="permission-user"
                                        label="Pilih pengguna"
                                        value={selectedUser?.id ?? ''}
                                        onChange={selectUser}
                                        options={[
                                            { value: '', label: 'Pilih pengguna...' },
                                            ...users.map((user) => ({
                                                value: user.id,
                                                label: `${user.name} — ${user.email}`,
                                            })),
                                        ]}
                                    />
                                </div>

                                {selectedUser && (
                                    <p className="mt-3 text-sm text-gray-600">
                                        Permission untuk <span className="font-medium text-gray-900">{selectedUser.name}</span>
                                    </p>
                                )}
                            </div>

                            <div className="p-6">
                                {selectedUser?.isSuperAdmin ? (
                                    <p className="rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-600">
                                        Super Admin memiliki akses penuh dan melewati seluruh pemeriksaan permission.
                                        Rincian permission tidak ditampilkan dan tidak dapat diubah di halaman ini.
                                    </p>
                                ) : (
                                    <>
                                        <div className="mb-4">
                                            <h3 className="text-base font-semibold text-gray-900">
                                                Katalog Permission
                                            </h3>
                                            <p className="mt-1 text-sm text-gray-600">
                                                Permission dikelompokkan berdasarkan fitur. Centang menunjukkan akses yang dimiliki pengguna terpilih.
                                            </p>
                                        </div>

                                        <div className="space-y-5">
                                            {permissionGroups.map(({ title, items }) => (
                                                <section
                                                    key={title}
                                                    className="rounded-xl border border-gray-200 bg-gray-50/70 p-4 sm:p-5"
                                                >
                                                    <div className="mb-3 flex items-center justify-between gap-3">
                                                        <h4 className="text-sm font-semibold text-gray-900">
                                                            {title}
                                                        </h4>
                                                        <span className="shrink-0 rounded-full bg-white px-2.5 py-1 text-xs text-gray-600 ring-1 ring-gray-200">
                                                            {items.length} {items.length === 1 ? 'permission' : 'permissions'}
                                                        </span>
                                                    </div>

                                                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                                        {items.map((permission) => {
                                                            const description = permissionDescriptions[permission]
                                                                ?? 'Deskripsi untuk permission ini belum tersedia.';
                                                            const isManageUsersPermission = permission === 'manage_users';
                                                            const isManageUserStatusPermission = permission === 'manage_user_status';
                                                            const isDisabled = !selectedUser
                                                                || (isManageUsersPermission && !canAssignManageUsers)
                                                                || (isManageUserStatusPermission && !canAssignManageUserStatus);

                                                            return (
                                                                <label
                                                                    key={permission}
                                                                    className={`flex items-start gap-3 rounded-lg border border-gray-200 bg-white px-4 py-3 text-sm text-gray-700 ${
                                                                        isDisabled ? 'cursor-not-allowed bg-gray-50' : 'cursor-pointer hover:bg-gray-50'
                                                                    }`}
                                                                >
                                                                    <input
                                                                        type="checkbox"
                                                                        value={permission}
                                                                        checked={Boolean(selectedUser && data.permissions.includes(permission))}
                                                                        disabled={isDisabled}
                                                                        onChange={(event) => handlePermissionChange(permission, event.target.checked)}
                                                                        className="mt-1 h-4 w-4 shrink-0 rounded border-gray-300 text-siarsip-terracotta focus:ring-siarsip-terracotta"
                                                                    />
                                                                    <span>
                                                                        <span className="font-medium capitalize text-gray-900">
                                                                            {permissionLabels[permission] ?? permission.replace(/[-_]/g, ' ')}
                                                                        </span>
                                                                        <span className="mt-1 block text-xs leading-5 text-gray-600">
                                                                            {description}
                                                                        </span>
                                                                    </span>
                                                                </label>
                                                            );
                                                        })}
                                                    </div>
                                                </section>
                                            ))}
                                        </div>

                                        <InputError message={permissionError} className="mt-3" />

                                        <div className="mt-6 flex justify-end">
                                            <PrimaryButton disabled={!selectedUser || processing}>
                                                {processing ? 'Menyimpan...' : 'Simpan Permission'}
                                            </PrimaryButton>
                                        </div>
                                    </>
                                )}
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </>
    );
}
