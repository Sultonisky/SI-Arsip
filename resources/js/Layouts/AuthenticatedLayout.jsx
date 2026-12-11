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
            main: '#5C0200',
        },
        background: {
            default: '#f8fafc',
            paper: '#ffffff',
        },
        text: {
            primary: '#0f172a',
            secondary: '#475569',
        },
        divider: '#e2e8f0',
    },
    shape: {
        borderRadius: 12,
    },
    typography: {
        fontFamily: '"Figtree", ui-sans-serif, system-ui, sans-serif',
    },
});

export default function AuthenticatedLayout({ children }) {
    const page = usePage();
    const { auth, pendingUploadsCount = 0 } = page.props;
    const user = auth.user;
    const isDesktop = useMediaQuery('(min-width:1200px)');
    const [mobileOpen, setMobileOpen] = useState(false);
    const menuItems = getDashboardMenuItems(user, pendingUploadsCount);
    const navigationItems = menuItems.filter((item) => item.group !== 'support');
    const supportItems = menuItems.filter((item) => item.group === 'support');

    return (
        <ThemeProvider theme={theme}>
            <OfflineIndicator />

            <Box sx={{ display: 'flex', minHeight: '100vh', bgcolor: 'background.default' }}>
                <DashboardTopbar
                    drawerWidth={drawerWidth}
                    isDesktop={isDesktop}
                    mobileMenuOpen={mobileOpen}
                    onMenuClick={() => setMobileOpen(true)}
                    user={user}
                />
                <DashboardSidebar
                    drawerWidth={drawerWidth}
                    isDesktop={isDesktop}
                    navigationItems={navigationItems}
                    supportItems={supportItems}
                    onClose={() => setMobileOpen(false)}
                    open={isDesktop || mobileOpen}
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
