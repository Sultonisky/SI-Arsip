import { useState } from 'react';
import { usePage } from '@inertiajs/react';
import { Box, Toolbar, useMediaQuery } from '@mui/material';
import { createTheme, ThemeProvider } from '@mui/material/styles';
import DashboardFooter from '@/Components/Dashboard/DashboardFooter';
import DashboardSidebar from '@/Components/Dashboard/DashboardSidebar';
import DashboardTopbar from '@/Components/Dashboard/DashboardTopbar';
import { getDashboardMenuItems } from '@/Components/Dashboard/dashboardMenu';
import OfflineIndicator from '@/Components/OfflineIndicator';

const drawerWidth = 272;

const theme = createTheme({
    palette: {
        primary: {
            main: '#183153',
        },
        background: {
            default: '#f5f7fb',
            paper: '#ffffff',
        },
    },
    shape: {
        borderRadius: 12,
    },
    typography: {
        fontFamily: '"Inter", "Roboto", "Arial", sans-serif',
    },
});

export default function AuthenticatedLayout({ children }) {
    const page = usePage();
    const { auth, pendingUploadsCount = 0 } = page.props;
    const user = auth.user;
    const isDesktop = useMediaQuery('(min-width:1200px)');
    const [mobileOpen, setMobileOpen] = useState(false);
    const navigationItems = getDashboardMenuItems(user, pendingUploadsCount);
    const activeItem = navigationItems.find((item) => item.active);
    const pageTitle =
        activeItem?.label ?? (route().current('profile.*') ? 'Profil akun' : 'SI-ARSIP');

    return (
        <ThemeProvider theme={theme}>
            <OfflineIndicator />

            <Box sx={{ display: 'flex', minHeight: '100vh', bgcolor: 'background.default' }}>
                <DashboardTopbar
                    drawerWidth={drawerWidth}
                    isDesktop={isDesktop}
                    onMenuClick={() => setMobileOpen(true)}
                    pageTitle={pageTitle}
                    user={user}
                />
                <DashboardSidebar
                    drawerWidth={drawerWidth}
                    isDesktop={isDesktop}
                    navigationItems={navigationItems}
                    onClose={() => setMobileOpen(false)}
                    open={isDesktop || mobileOpen}
                    user={user}
                />

                <Box
                    component="main"
                    sx={{
                        display: 'flex',
                        flexGrow: 1,
                        flexDirection: 'column',
                        minWidth: 0,
                        minHeight: '100vh',
                        bgcolor: 'background.default',
                    }}
                >
                    <Toolbar sx={{ minHeight: '72px !important' }} />
                    <Box key={page.url} sx={{ flexGrow: 1 }}>
                        {children}
                    </Box>
                    <DashboardFooter />
                </Box>
            </Box>
        </ThemeProvider>
    );
}
