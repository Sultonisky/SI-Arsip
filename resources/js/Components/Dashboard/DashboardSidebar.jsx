import { Link } from '@inertiajs/react';
import {
    Avatar,
    Badge,
    Box,
    Divider,
    Drawer,
    List,
    ListItemButton,
    ListItemIcon,
    ListItemText,
    Toolbar,
    Typography,
} from '@mui/material';

export default function DashboardSidebar({
    drawerWidth,
    isDesktop,
    navigationItems,
    onClose,
    open,
    user,
}) {
    const userInitials = user.name
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part[0])
        .join('')
        .toUpperCase();

    const drawer = (
        <Box sx={{ height: '100%', display: 'flex', flexDirection: 'column' }}>
            <Toolbar sx={{ minHeight: '72px !important', px: 2.5 }}>
                <Box
                    component="img"
                    src="/images/kemenhan.png"
                    alt="Logo Kementerian Pertahanan"
                    sx={{ width: 42, height: 42, objectFit: 'contain', mr: 1.5 }}
                />
                <Box>
                    <Typography
                        variant="subtitle1"
                        sx={{ color: 'primary.main', fontWeight: 800, lineHeight: 1.2 }}
                    >
                        SI-ARSIP
                    </Typography>
                    <Typography variant="caption" color="text.secondary">
                        Sistem Informasi Arsip
                    </Typography>
                </Box>
            </Toolbar>

            <Divider />

            <Box sx={{ px: 2.5, pt: 3, pb: 1 }}>
                <Typography
                    variant="caption"
                    sx={{
                        color: 'text.secondary',
                        fontWeight: 700,
                        letterSpacing: '0.08em',
                        textTransform: 'uppercase',
                    }}
                >
                    Menu utama
                </Typography>
            </Box>

            <List sx={{ px: 1.5, pt: 0 }}>
                {navigationItems.map((item) => {
                    const Icon = item.icon;

                    return (
                        <ListItemButton
                            key={item.id}
                            component={Link}
                            href={item.href}
                            selected={item.active}
                            onClick={onClose}
                            sx={{
                                borderRadius: 2,
                                mb: 0.5,
                                minHeight: 46,
                                color: item.active ? 'primary.main' : 'text.secondary',
                                '&.Mui-selected': {
                                    bgcolor: '#eaf0f8',
                                    fontWeight: 700,
                                },
                                '&.Mui-selected:hover': {
                                    bgcolor: '#e3ebf6',
                                },
                            }}
                        >
                            <ListItemIcon
                                sx={{
                                    minWidth: 40,
                                    color: item.active ? 'primary.main' : 'inherit',
                                }}
                            >
                                {item.badgeCount > 0 ? (
                                    <Badge color="error" badgeContent={item.badgeCount}>
                                        <Icon />
                                    </Badge>
                                ) : (
                                    <Icon />
                                )}
                            </ListItemIcon>
                            <ListItemText
                                primary={item.label}
                                primaryTypographyProps={{
                                    fontSize: 14,
                                    fontWeight: item.active ? 700 : 500,
                                }}
                            />
                        </ListItemButton>
                    );
                })}
            </List>

            <Box sx={{ mt: 'auto', p: 2 }}>
                <Divider sx={{ mb: 2 }} />
                <Box sx={{ display: 'flex', alignItems: 'center', gap: 1.5 }}>
                    <Avatar
                        sx={{
                            width: 36,
                            height: 36,
                            bgcolor: 'primary.main',
                            fontSize: 14,
                        }}
                    >
                        {userInitials}
                    </Avatar>
                    <Box sx={{ minWidth: 0 }}>
                        <Typography variant="body2" noWrap fontWeight={700}>
                            {user.name}
                        </Typography>
                        <Typography variant="caption" color="text.secondary" noWrap>
                            Akun aktif
                        </Typography>
                    </Box>
                </Box>
            </Box>
        </Box>
    );

    return (
        <Box component="nav" sx={{ width: { lg: drawerWidth }, flexShrink: { lg: 0 } }}>
            <Drawer
                variant={isDesktop ? 'permanent' : 'temporary'}
                open={open}
                onClose={onClose}
                ModalProps={{ keepMounted: true }}
                sx={{
                    '& .MuiDrawer-paper': {
                        boxSizing: 'border-box',
                        width: drawerWidth,
                        borderRight: '1px solid',
                        borderColor: 'divider',
                    },
                }}
            >
                {drawer}
            </Drawer>
        </Box>
    );
}
