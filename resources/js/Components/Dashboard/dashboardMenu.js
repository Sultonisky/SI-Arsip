import {
    DashboardRounded,
    FolderOpenRounded,
    MenuBookRounded,
    AdminPanelSettingsRounded,
    PeopleAltRounded,
    UploadFileRounded,
} from '@mui/icons-material';

const menuDefinitions = [
    {
        id: 'dashboard',
        label: 'Ringkasan',
        routeName: 'dashboard',
        activeRoute: 'dashboard',
        icon: DashboardRounded,
    },
    {
        id: 'archives',
        label: 'Arsip',
        routeName: 'arsip.index',
        activeRoute: 'arsip.*',
        icon: FolderOpenRounded,
        quickLink: {
            title: 'Telusuri arsip',
            description: 'Buka direktori tahun dan klasifikasi arsip.',
        },
    },
    {
        id: 'guide',
        label: 'Panduan',
        routeName: 'guide',
        activeRoute: 'guide',
        icon: MenuBookRounded,
        quickLink: {
            title: 'Panduan Penggunaan',
            description: 'Pelajari alur SIARSIP dan cetak panduan jika diperlukan.',
        },
    },
    {
        id: 'upload',
        label: 'Upload',
        routeName: 'upload.index',
        activeRoute: 'upload.*',
        icon: UploadFileRounded,
        permission: 'upload',
        quickLink: {
            title: 'Kelola pengajuan upload',
            description: 'Ajukan berkas atau pantau proses upload.',
        },
    },
    {
        id: 'users',
        label: 'Pengguna',
        routeName: 'users.index',
        activeRoute: 'users.*',
        icon: PeopleAltRounded,
        permission: 'manageUsers',
        quickLink: {
            title: 'Kelola pengguna',
            description: 'Buka pengelolaan akun pengguna.',
        },
    },
    {
        id: 'permissions',
        label: 'Hak Akses',
        routeName: 'permissions.index',
        activeRoute: 'permissions.*',
        icon: AdminPanelSettingsRounded,
        permission: 'manageUsers',
        quickLink: {
            title: 'Atur permission pengguna',
            description: 'Pilih pengguna dan kelola permission langsung.',
        },
    },
];

export function getDashboardMenuItems(user, pendingUploadsCount = 0) {
    return menuDefinitions
        .filter(({ permission }) => {
            if (permission === 'upload') {
                return user.canUpload;
            }

            if (permission === 'manageUsers') {
                return user.canManageUsers;
            }

            return true;
        })
        .map(({ id, label, routeName, activeRoute, icon, quickLink }) => ({
            id,
            label,
            href: route(routeName),
            active: route().current(activeRoute),
            icon,
            badgeCount: id === 'upload' ? pendingUploadsCount : 0,
            quickLink,
        }));
}
