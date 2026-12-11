import { useState } from 'react';
import { Link } from '@inertiajs/react';
import {
    AccountCircleRounded,
    KeyboardArrowDownRounded,
    MenuRounded,
} from '@mui/icons-material';
import {
    AppBar,
    Box,
    Button,
    Divider,
    IconButton,
    Menu,
    MenuItem,
    Toolbar,
    Typography,
} from '@mui/material';

export default function DashboardTopbar({
    drawerWidth,
    isDesktop,
    onMenuClick,
    pageTitle,
    user,
}) {
    const [accountAnchor, setAccountAnchor] = useState(null);

    return (
        <AppBar
            position="fixed"
            elevation={0}
            sx={{
                zIndex: (theme) => theme.zIndex.drawer + 1,
                left: { lg: `${drawerWidth}px` },
                width: { lg: `calc(100% - ${drawerWidth}px)` },
                bgcolor: 'background.paper',
                color: 'text.primary',
                borderBottom: '1px solid',
                borderColor: 'divider',
            }}
        >
            <Toolbar sx={{ minHeight: '72px !important', px: { xs: 2, sm: 3 } }}>
                {!isDesktop && (
                    <IconButton
                        edge="start"
                        onClick={onMenuClick}
                        aria-label="Buka menu navigasi"
                        sx={{ mr: 1.5, color: 'primary.main' }}
                    >
                        <MenuRounded />
                    </IconButton>
                )}
                <Box sx={{ flexGrow: 1 }}>
                    <Typography variant="h6" fontWeight={700}>
                        {pageTitle}
                    </Typography>
                    <Typography
                        variant="caption"
                        color="text.secondary"
                        sx={{ display: { xs: 'none', sm: 'block' } }}
                    >
                        Bagian Informasi Arsip Tata Laksana
                    </Typography>
                </Box>
                <Button
                    color="inherit"
                    onClick={(event) => setAccountAnchor(event.currentTarget)}
                    startIcon={<AccountCircleRounded />}
                    endIcon={<KeyboardArrowDownRounded />}
                    aria-label="Menu akun"
                    aria-haspopup="true"
                    sx={{ textTransform: 'none', fontWeight: 600 }}
                >
                    <Box sx={{ display: { xs: 'none', sm: 'block' } }}>{user.name}</Box>
                </Button>
                <Menu
                    anchorEl={accountAnchor}
                    open={Boolean(accountAnchor)}
                    onClose={() => setAccountAnchor(null)}
                >
                    <MenuItem
                        component={Link}
                        href={route('profile.edit')}
                        onClick={() => setAccountAnchor(null)}
                    >
                        <AccountCircleRounded fontSize="small" sx={{ mr: 1.5 }} />
                        Profil
                    </MenuItem>
                    <Divider />
                    <MenuItem
                        component={Link}
                        href={route('logout')}
                        method="post"
                        as="button"
                        onClick={() => setAccountAnchor(null)}
                    >
                        Keluar
                    </MenuItem>
                </Menu>
            </Toolbar>
        </AppBar>
    );
}
