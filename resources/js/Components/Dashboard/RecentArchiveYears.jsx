import { Link } from '@inertiajs/react';
import { ArrowForwardRounded } from '@mui/icons-material';
import {
    Box,
    Button,
    Card,
    CardContent,
    Chip,
    Stack,
    Table,
    TableBody,
    TableCell,
    TableContainer,
    TableHead,
    TableRow,
    Typography,
} from '@mui/material';

export default function RecentArchiveYears({ archiveYears }) {
    return (
        <Card variant="outlined" sx={{ borderColor: 'divider' }}>
            <CardContent>
                <Stack spacing={2}>
                    <Box>
                        <Typography variant="h6" component="h2" fontWeight={700}>
                            Direktori arsip terbaru
                        </Typography>
                        <Typography variant="body2" color="text.secondary" sx={{ mt: 0.5 }}>
                            Direktori berdasarkan tahun arsip terbaru.
                        </Typography>
                    </Box>

                    {archiveYears.length === 0 ? (
                        <Typography
                            variant="body2"
                            color="text.secondary"
                            sx={{ py: 2, textAlign: 'center' }}
                        >
                            Belum ada direktori arsip yang tersedia.
                        </Typography>
                    ) : (
                        <TableContainer
                            sx={{
                                border: '1px solid',
                                borderColor: 'divider',
                                borderRadius: 1,
                            }}
                        >
                            <Table
                                size="small"
                                aria-label="Direktori arsip terbaru"
                                sx={{ minWidth: 560 }}
                            >
                                <TableHead>
                                    <TableRow sx={{ bgcolor: 'action.hover' }}>
                                        <TableCell sx={{ fontWeight: 700 }}>Tahun</TableCell>
                                        <TableCell sx={{ fontWeight: 700 }}>
                                            Nama direktori
                                        </TableCell>
                                        <TableCell sx={{ fontWeight: 700 }}>Status</TableCell>
                                        <TableCell align="right" sx={{ fontWeight: 700 }}>
                                            Aksi
                                        </TableCell>
                                    </TableRow>
                                </TableHead>
                                <TableBody>
                                    {archiveYears.map((archiveYear) => (
                                        <TableRow
                                            key={archiveYear.id}
                                            hover
                                            sx={{
                                                '&:last-child td, &:last-child th': {
                                                    borderBottom: 0,
                                                },
                                            }}
                                        >
                                            <TableCell
                                                component="th"
                                                scope="row"
                                                sx={{ fontWeight: 600, whiteSpace: 'nowrap' }}
                                            >
                                                T.A. {archiveYear.year}
                                            </TableCell>
                                            <TableCell>{archiveYear.title}</TableCell>
                                            <TableCell>
                                                <Chip
                                                    size="small"
                                                    color={archiveYear.is_active ? 'success' : 'default'}
                                                    label={archiveYear.is_active ? 'Aktif' : 'Tidak aktif'}
                                                />
                                            </TableCell>
                                            <TableCell align="right">
                                                <Button
                                                    component={Link}
                                                    href={route('arsip.year', {
                                                        year: archiveYear.year,
                                                    })}
                                                    endIcon={<ArrowForwardRounded />}
                                                    size="small"
                                                >
                                                    Lihat
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </TableContainer>
                    )}
                </Stack>
            </CardContent>
        </Card>
    );
}
