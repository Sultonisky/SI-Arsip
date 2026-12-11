import { Link } from '@inertiajs/react';
import { ArrowForwardRounded } from '@mui/icons-material';
import {
    Avatar,
    Box,
    Button,
    Card,
    CardContent,
    Stack,
    Table,
    TableBody,
    TableCell,
    TableContainer,
    TableHead,
    TableRow,
    Typography,
} from '@mui/material';

export default function DashboardMenuTable({ items }) {
    return (
        <Box>
            <Typography variant="h6" component="h2" fontWeight={700} sx={{ mb: 1.75 }}>
                Menu layanan
            </Typography>
            <Card variant="outlined" sx={{ borderColor: 'divider' }}>
                <CardContent>
                    <TableContainer
                        sx={{
                            border: '1px solid',
                            borderColor: 'divider',
                            borderRadius: 1,
                        }}
                    >
                        <Table size="small" aria-label="Menu layanan dashboard" sx={{ minWidth: 560 }}>
                            <TableHead>
                                <TableRow sx={{ bgcolor: 'action.hover' }}>
                                    <TableCell sx={{ fontWeight: 700 }}>Menu</TableCell>
                                    <TableCell sx={{ fontWeight: 700 }}>Keterangan</TableCell>
                                    <TableCell align="right" sx={{ fontWeight: 700 }}>
                                        Aksi
                                    </TableCell>
                                </TableRow>
                            </TableHead>
                            <TableBody>
                                {items.map((item) => {
                                    const Icon = item.icon;

                                    return (
                                        <TableRow
                                            key={item.title}
                                            hover
                                            sx={{
                                                '&:last-child td, &:last-child th': {
                                                    borderBottom: 0,
                                                },
                                            }}
                                        >
                                            <TableCell component="th" scope="row">
                                                <Stack
                                                    direction="row"
                                                    alignItems="center"
                                                    spacing={1.5}
                                                >
                                                    <Avatar
                                                        variant="rounded"
                                                        sx={{
                                                            width: 36,
                                                            height: 36,
                                                            bgcolor: 'transparent',
                                                            border: '1px solid',
                                                            borderColor: 'divider',
                                                            color: 'primary.main',
                                                        }}
                                                    >
                                                        <Icon fontSize="small" />
                                                    </Avatar>
                                                    <Typography variant="body2" fontWeight={600}>
                                                        {item.title}
                                                    </Typography>
                                                </Stack>
                                            </TableCell>
                                            <TableCell>
                                                <Typography variant="body2" color="text.secondary">
                                                    {item.description}
                                                </Typography>
                                            </TableCell>
                                            <TableCell align="right">
                                                <Button
                                                    component={Link}
                                                    href={item.href}
                                                    endIcon={<ArrowForwardRounded />}
                                                    size="small"
                                                >
                                                    Buka
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    );
                                })}
                            </TableBody>
                        </Table>
                    </TableContainer>
                </CardContent>
            </Card>
        </Box>
    );
}
