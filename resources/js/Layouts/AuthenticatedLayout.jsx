import { useEffect, useRef, useState } from 'react';
import { router, usePage } from '@inertiajs/react';
import { Alert, Box, Snackbar, Toolbar, useMediaQuery } from '@mui/material';
import { createTheme, ThemeProvider } from '@mui/material/styles';
import Slide from '@mui/material/Slide';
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
    const [toast, setToast] = useState(null);
    const toastId = useRef(0);
    const menuItems = getDashboardMenuItems(user, pendingUploadsCount);
    const navigationItems = menuItems.filter((item) => item.group !== 'support');
    const supportItems = menuItems.filter((item) => item.group === 'support');

    useEffect(() => router.on('flash', (event) => {
        const notification = event.detail.flash.toast;

        if (!notification || typeof notification.message !== 'string') {
            return;
        }

        const severity = ['success', 'error', 'warning', 'info'].includes(notification.severity)
            ? notification.severity
            : 'info';

        setToast({
            id: ++toastId.current,
            message: notification.message,
            severity,
        });
    }), []);

    const closeToast = (event, reason) => {
        if (reason !== 'clickaway') {
            setToast(null);
        }
    };

    return (
        <ThemeProvider theme={theme}>
            <OfflineIndicator />
            <Snackbar
                key={toast?.id}
                open={toast !== null}
                autoHideDuration={6000}
                anchorOrigin={{ vertical: 'top', horizontal: 'right' }}
                onClose={closeToast}
                slots={{ transition: Slide }}
                slotProps={{
                    transition: {
                        direction: 'down',
                        timeout: { enter: 350, exit: 250 },
                    },
                }}
            >
                {toast && (
                    <Alert
                        onClose={() => setToast(null)}
                        severity={toast.severity}
                        variant="standard"
                        sx={{
                            width: '100%',
                            borderRadius: 2,
                            boxShadow: 3,
                            ...(toast.severity === 'success' && {
                                bgcolor: '#ecfdf5',
                                border: '1px solid #a7f3d0',
                                color: '#047857',
                                '& .MuiAlert-icon, & .MuiAlert-action': {
                                    color: '#10b981',
                                },
                            }),
                        }}
                    >
                        {toast.message}
                    </Alert>
                )}
            </Snackbar>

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
