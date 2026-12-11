import { useState } from 'react';
import { Link, router } from '@inertiajs/react';
import {
    AccountCircleRounded,
    KeyboardArrowDownRounded,
    LogoutRounded,
    MenuRounded,
} from '@mui/icons-material';
import {
    AppBar,
    Avatar,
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
    mobileMenuOpen,
    onMenuClick,
    user,
}) {
    const [accountAnchor, setAccountAnchor] = useState(null);
    const roleLabel = user.roles?.length
        ? user.roles.join(', ')
        : 'Tanpa peran';

    return (
        <AppBar
            position="fixed"
            elevation={0}
            sx={{
                display: !isDesktop && mobileMenuOpen ? 'none' : 'flex',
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
                <Box
                    sx={{
                        flexGrow: 1,
                        display: { xs: 'none', lg: 'flex' },
                        flexDirection: 'column',
                        alignItems: 'flex-start',
                    }}
                >
                    <Typography
                        variant="body2"
                        color="text.secondary"
                        fontWeight={600}
                    >
                        Bagian Informasi Arsip Tata Laksana
                    </Typography>
                    <Typography variant="caption" color="text.secondary">
                        Kementerian Pertahanan RI
                    </Typography>
                </Box>
                <Button
                    color="inherit"
                    onClick={(event) => setAccountAnchor(event.currentTarget)}
                    startIcon={
                        <Avatar
                            sx={{
                                width: 40,
                                height: 40,
                                bgcolor: 'rgba(92, 2, 0, 0.08)',
                                color: 'primary.main',
                                flexShrink: 0,
                            }}
                        >
                            <AccountCircleRounded sx={{ fontSize: 30 }} />
                        </Avatar>
                    }
                    endIcon={<KeyboardArrowDownRounded />}
                    aria-label="Menu akun"
                    aria-haspopup="true"
                    sx={{
                        textTransform: 'none',
                        fontWeight: 600,
                        flexShrink: 0,
                        '& .MuiButton-startIcon': { mr: 1.5, flexShrink: 0 },
                        '& .MuiButton-endIcon': { ml: 1.25, flexShrink: 0 },
                    }}
                >
                    <Box
                        sx={{
                            display: { xs: 'none', sm: 'flex' },
                            flexDirection: 'column',
                            alignItems: 'flex-start',
                            maxWidth: { sm: 220, md: 320 },
                            minWidth: 0,
                            py: 0.5,
                        }}
                    >
                        <Box sx={{ display: 'flex', alignItems: 'center', gap: 0.75, maxWidth: '100%' }}>
                            <Typography
                                variant="body2"
                                fontWeight={700}
                                noWrap
                                sx={{ minWidth: 0, fontSize: 13 }}
                            >
                                {user.name}
                            </Typography>
                            <Typography
                                component="span"
                                variant="caption"
                                title={roleLabel}
                                sx={{
                                    flexShrink: 0,
                                    borderRadius: 1,
                                    bgcolor: 'rgba(92, 2, 0, 0.08)',
                                    color: 'primary.main',
                                    fontWeight: 700,
                                    fontSize: 11,
                                    px: 0.5,
                                    py: 0.125,
                                }}
                            >
                                {roleLabel}
                            </Typography>
                        </Box>
                        <Typography variant="caption" color="text.secondary" noWrap sx={{ maxWidth: '100%' }}>
                            {user.email}
                        </Typography>
                    </Box>
                </Button>
                <Menu
                    anchorEl={accountAnchor}
                    open={Boolean(accountAnchor)}
                    onClose={() => setAccountAnchor(null)}
                >
                    <MenuItem
                        disabled
                        sx={{
                            display: 'block',
                            maxWidth: 280,
                            py: 1.5,
                            whiteSpace: 'normal',
                            opacity: '1 !important',
                            cursor: 'default',
                        }}
                    >
                        <Typography variant="body2" fontWeight={700}>
                            {user.name}
                        </Typography>
                        <Typography
                            variant="caption"
                            color="text.secondary"
                            sx={{ display: 'block', overflowWrap: 'anywhere' }}
                        >
                            {user.email}
                        </Typography>
                        <Typography
                            variant="caption"
                            color="primary.main"
                            sx={{ display: 'block' }}
                        >
                            {roleLabel}
                        </Typography>
                    </MenuItem>
                    <Divider />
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
                        component="button"
                        type="button"
                        onClick={() => {
                            setAccountAnchor(null);
                            router.post(route('logout'));
                        }}
                        sx={{
                            display: 'flex',
                            width: '100%',
                            boxSizing: 'border-box',
                            justifyContent: 'flex-start',
                            textAlign: 'left',
                            minHeight: 44,
                            color: 'primary.main',
                            fontWeight: 600,
                            '&:hover': {
                                bgcolor: 'rgba(92, 2, 0, 0.08)',
                            },
                        }}
                    >
                        <LogoutRounded fontSize="small" sx={{ mr: 1.5 }} />
                        Keluar
                    </MenuItem>
                </Menu>
            </Toolbar>
        </AppBar>
    );
}
