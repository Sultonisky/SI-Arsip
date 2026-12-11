import { FolderOpenRounded, PendingActionsRounded, TaskAltRounded } from '@mui/icons-material';
import { Box, Stack, Typography } from '@mui/material';
import DashboardStatCard from '@/Components/Dashboard/DashboardStatCard';
import RecentArchiveYears from '@/Components/Dashboard/RecentArchiveYears';

const numberFormatter = new Intl.NumberFormat('id-ID');

export default function DashboardMainGrid({
    archiveSummary,
    canUpload,
    pendingUploadsCount,
}) {
    return (
        <Stack spacing={2.5}>
            <Box>
                <Typography variant="h6" component="h2" fontWeight={700} sx={{ mb: 1.75 }}>
                    Ringkasan
                </Typography>
                <Box
                    sx={{
                        display: 'grid',
                        gridTemplateColumns: {
                            xs: '1fr',
                            sm: 'repeat(2, minmax(0, 1fr))',
                            xl: canUpload
                                ? 'repeat(3, minmax(0, 1fr))'
                                : 'repeat(2, minmax(0, 1fr))',
                        },
                        gap: 2,
                    }}
                >
                    <DashboardStatCard
                        title="Tahun arsip"
                        value={numberFormatter.format(archiveSummary.totalYears)}
                        description="Total direktori arsip tersimpan"
                        icon={FolderOpenRounded}
                    />
                    <DashboardStatCard
                        title="Tahun aktif"
                        value={numberFormatter.format(archiveSummary.activeYears)}
                        description="Direktori yang sedang aktif"
                        icon={TaskAltRounded}
                    />
                    {canUpload && (
                        <DashboardStatCard
                            title="Pengajuan menunggu"
                            value={numberFormatter.format(pendingUploadsCount)}
                            description="Pengajuan upload yang perlu diproses"
                            icon={PendingActionsRounded}
                        />
                    )}
                </Box>
            </Box>

            <RecentArchiveYears archiveYears={archiveSummary.recentYears} />
        </Stack>
    );
}
