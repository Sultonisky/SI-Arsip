import { Head } from '@inertiajs/react';
import { DownloadRounded } from '@mui/icons-material';
import {
    Box,
    Button,
    Card,
    CardContent,
    Typography,
} from '@mui/material';

export default function Guide({ guideSections }) {
    return (
        <>
            <Head title="Panduan Penggunaan" />

            <Box
                id="user-guide"
                className="guide-page"
                sx={{
                    width: '100%',
                    px: { xs: 2, sm: 3, lg: 4 },
                    py: { xs: 3, sm: 4 },
                }}
            >
                <Box sx={{ display: 'flex', flexDirection: 'column', gap: { xs: 2.5, sm: 3 } }}>
                    <Box
                        sx={{
                            display: 'flex',
                            flexDirection: { xs: 'column', sm: 'row' },
                            alignItems: { xs: 'flex-start', sm: 'center' },
                            justifyContent: 'space-between',
                            gap: 2,
                        }}
                    >
                        <Box sx={{ minWidth: 0 }}>
                            <Typography
                                component="p"
                                variant="caption"
                                color="primary.main"
                                fontWeight={700}
                                sx={{ letterSpacing: '0.1em', textTransform: 'uppercase' }}
                            >
                                Petunjuk operasional
                            </Typography>
                            <Typography
                                variant="h3"
                                component="h1"
                                sx={{
                                    mt: 0.5,
                                    fontSize: { xs: 27, sm: 32 },
                                    lineHeight: 1.2,
                                    fontWeight: 800,
                                    letterSpacing: '-0.025em',
                                }}
                            >
                                Panduan Penggunaan SIARSIP
                            </Typography>
                            <Typography
                                color="text.secondary"
                                sx={{ mt: 1, maxWidth: '68ch', lineHeight: 1.7 }}
                            >
                                Langkah utama untuk menelusuri arsip dan mengajukan dokumen.
                                Untuk ketentuan kedinasan, ikuti SOP resmi unit kerja.
                            </Typography>
                        </Box>

                        <Button
                            component="a"
                            className="guide-actions"
                            href={route('guide.download')}
                            variant="outlined"
                            size="small"
                            startIcon={<DownloadRounded />}
                            sx={{
                                flexShrink: 0,
                                whiteSpace: 'nowrap',
                                alignSelf: { xs: 'flex-start', sm: 'center' },
                            }}
                        >
                            Unduh PDF
                        </Button>
                    </Box>

                    {guideSections.map((section, index) => (
                        <Card
                            key={section.id}
                            id={section.id}
                            className="guide-section"
                            variant="outlined"
                            sx={{
                                borderColor: 'divider',
                                borderRadius: 2,
                                boxShadow: '0 1px 3px rgba(15, 23, 42, 0.04)',
                            }}
                        >
                            <CardContent
                                sx={{
                                    p: { xs: 2.25, sm: 3 },
                                    '&:last-child': { pb: { xs: 2.25, sm: 3 } },
                                }}
                            >
                                <Box
                                    sx={{
                                        display: 'flex',
                                        alignItems: 'flex-start',
                                        gap: 1.75,
                                    }}
                                >
                                    <Box
                                        aria-hidden="true"
                                        sx={{
                                            display: 'grid',
                                            flexShrink: 0,
                                            placeItems: 'center',
                                            width: 34,
                                            height: 34,
                                            mt: 0.25,
                                            borderRadius: 1.5,
                                            bgcolor: 'rgba(92, 2, 0, 0.08)',
                                            color: 'primary.main',
                                            fontSize: 13,
                                            fontWeight: 800,
                                        }}
                                    >
                                        {String(index + 1).padStart(2, '0')}
                                    </Box>

                                    <Box sx={{ minWidth: 0, flex: 1 }}>
                                        <Typography
                                            variant="h6"
                                            component="h2"
                                            sx={{
                                                fontSize: { xs: 17, sm: 18 },
                                                lineHeight: 1.4,
                                                fontWeight: 700,
                                            }}
                                        >
                                            {section.title}
                                        </Typography>
                                        <Typography
                                            color="text.secondary"
                                            sx={{ mt: 0.75, maxWidth: '76ch', lineHeight: 1.7 }}
                                        >
                                            {section.description}
                                        </Typography>
                                        <Box
                                            component="ol"
                                            sx={{
                                                mt: 1.5,
                                                mb: 0,
                                                pl: 2.5,
                                                maxWidth: '76ch',
                                                listStyleType: 'decimal',
                                                listStylePosition: 'outside',
                                                '& li': {
                                                    pl: 0.5,
                                                    mb: 0.75,
                                                    lineHeight: 1.7,
                                                },
                                                '& li::marker': {
                                                    color: 'primary.main',
                                                    fontWeight: 700,
                                                },
                                                '& li:last-of-type': { mb: 0 },
                                            }}
                                        >
                                            {section.steps.map((step) => (
                                                <Typography
                                                    key={step}
                                                    component="li"
                                                    variant="body1"
                                                    color="text.primary"
                                                    sx={{ fontSize: { xs: 14, sm: 15 } }}
                                                >
                                                    {step}
                                                </Typography>
                                            ))}
                                        </Box>
                                    </Box>
                                </Box>
                            </CardContent>
                        </Card>
                    ))}
                </Box>
            </Box>
        </>
    );
}
