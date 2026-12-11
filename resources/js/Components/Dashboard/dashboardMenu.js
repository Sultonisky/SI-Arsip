import {
    DashboardRounded,
    FolderOpenRounded,
    HelpOutlineRounded,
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
        id: 'faq',
        label: 'FAQ',
        routeName: 'faq',
        activeRoute: 'faq',
        icon: HelpOutlineRounded,
        quickLink: {
            title: 'Panduan penggunaan',
            description: 'Temukan jawaban untuk pertanyaan umum.',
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
];

export function getDashboardMenuItems(user, pendingUploadsCount = 0) {
    const canManageUsers =
        user.roles?.includes('Admin') || user.roles?.includes('Developer');

    return menuDefinitions
        .filter(({ permission }) => {
            if (permission === 'upload') {
                return user.canUpload;
            }

            if (permission === 'manageUsers') {
                return canManageUsers;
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
