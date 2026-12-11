import { Link } from '@inertiajs/react';
import {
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
    supportItems = [],
}) {
    const renderMenuItems = (items) => items.map((item) => {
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
                        bgcolor: 'rgba(92, 2, 0, 0.08)',
                        fontWeight: 700,
                    },
                    '&.Mui-selected:hover': {
                        bgcolor: 'rgba(92, 2, 0, 0.12)',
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
    });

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
                {renderMenuItems(navigationItems)}
            </List>

            {supportItems.length > 0 && (
                <Box sx={{ mt: 'auto', px: 1.5, pb: 2 }}>
                    <Divider sx={{ mb: 1.5 }} />
                    <Typography
                        variant="caption"
                        sx={{
                            px: 1,
                            color: 'text.secondary',
                            fontWeight: 700,
                            letterSpacing: '0.08em',
                            textTransform: 'uppercase',
                        }}
                    >
                        Bantuan
                    </Typography>
                    <List sx={{ pt: 0.75, pb: 0 }}>
                        {renderMenuItems(supportItems)}
                    </List>
                </Box>
            )}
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
