import { Avatar, Card, CardContent, Stack, Typography } from '@mui/material';

export default function DashboardStatCard({ description, icon: Icon, title, value }) {
    return (
        <Card
            variant="outlined"
            sx={{
                height: '100%',
                borderColor: 'divider',
                bgcolor: 'background.paper',
            }}
        >
            <CardContent>
                <Stack
                    direction="row"
                    alignItems="flex-start"
                    justifyContent="space-between"
                    gap={2}
                    sx={{ width: '100%' }}
                >
                    <Stack spacing={0.75} sx={{ flex: 1, minWidth: 0 }}>
                        <Typography variant="body2" color="text.secondary">
                            {title}
                        </Typography>
                        <Typography variant="h4" component="p" fontWeight={800}>
                            {value}
                        </Typography>
                        <Typography variant="caption" color="text.secondary">
                            {description}
                        </Typography>
                    </Stack>
                    <Avatar
                        variant="rounded"
                        sx={{
                            width: 44,
                            height: 44,
                            ml: 'auto',
                            flexShrink: 0,
                            bgcolor: 'action.hover',
                            color: 'primary.main',
                        }}
                    >
                        <Icon />
                    </Avatar>
                </Stack>
            </CardContent>
        </Card>
    );
}
