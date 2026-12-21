import { Head, usePage } from '@inertiajs/react';
import { Box, Stack, Typography } from '@mui/material';
import DashboardMainGrid from '@/Components/Dashboard/DashboardMainGrid';
import DashboardMenuTable from '@/Components/Dashboard/DashboardMenuTable';
import { getDashboardMenuItems } from '@/Components/Dashboard/dashboardMenu';

export default function DashboardIndex({ archiveSummary }) {
    const { auth, pendingUploadsCount = 0 } = usePage().props;
    const user = auth.user;
    const quickLinks = getDashboardMenuItems(user)
        .filter((item) => item.quickLink)
        .map(({ quickLink, href, icon }) => ({ ...quickLink, href, icon }));

    return (
        <>
            <Head title="Beranda" />

            <Box sx={{ width: '100%', px: { xs: 2, sm: 3, lg: 4 }, py: 3 }}>
                <Stack spacing={3}>
                    <Box>
                        <Typography
                            variant="h4"
                            component="h1"
                            sx={{
                                color: 'text.primary',
                                fontSize: { xs: 26, sm: 32 },
                                fontWeight: 800,
                                letterSpacing: '-0.03em',
                            }}
                        >
                            Selamat datang, {user.name}
                        </Typography>
                        <Typography color="text.secondary" sx={{ mt: 0.75 }}>
                            Akses layanan dan informasi arsip dari satu tempat.
                        </Typography>
                    </Box>

                    <DashboardMainGrid
                        archiveSummary={archiveSummary}
                        canViewUploadPending={user.canViewUploadPending}
                        pendingUploadsCount={pendingUploadsCount}
                    />

                    <DashboardMenuTable items={quickLinks} />
                </Stack>
            </Box>
        </>
    );
}
