import { Box, Typography } from '@mui/material';

export default function DashboardFooter() {
    const year = new Date().getFullYear();

    return (
        <Box
            component="footer"
            sx={{
                px: { xs: 2, sm: 3, lg: 4 },
                py: 2,
                borderTop: '1px solid',
                borderColor: 'divider',
                color: 'text.secondary',
            }}
        >
            <Typography variant="caption">
                © {year} SI-ARSIP · Sistem Informasi Arsip
            </Typography>
        </Box>
    );
}
