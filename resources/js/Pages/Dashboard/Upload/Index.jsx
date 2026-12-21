import { Head, Link, useForm, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import Modal from '@/Components/Modal';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TablePagination from '@/Components/Dashboard/TablePagination';
import InputError from '@/Components/InputError';
import SelectInput from '@/Components/SelectInput';
import SearchInput from '@/Components/SearchInput';

const classificationAccessDescriptions = {
    biasa: 'Dapat diakses semua pegawai',
    terbatas: 'Hanya untuk staf tertentu',
    rahasia: 'Khusus pengguna dengan izin Rahasia',
};

const statusOptions = [
    { value: 'pending', label: 'Menunggu' },
    { value: 'approved', label: 'Disetujui' },
    { value: 'rejected', label: 'Ditolak' },
    { value: 'all', label: 'Semua' },
];

const statusLabels = {
    pending: 'Menunggu persetujuan',
    approved: 'Disetujui',
    rejected: 'Ditolak',
};

const statusClasses = {
    pending: 'border-amber-200 bg-amber-50 text-amber-700',
    approved: 'border-emerald-200 bg-emerald-50 text-emerald-700',
    rejected: 'border-red-200 bg-red-50 text-red-700',
};

export default function Index({
    pendingUploads,
    uploadYears,
    pendingCount,
    statusCounts,
    availableStatuses,
    canReview,
    canUpload,
    filters,
}) {
    const pageErrors = usePage().props.errors ?? {};
    const [approveModal, setApproveModal] = useState(false);
    const [rejectModal, setRejectModal] = useState(false);
    const [selectedUpload, setSelectedUpload] = useState(null);
    const [isProcessingAction, setIsProcessingAction] = useState(false);
    const [search, setSearch] = useState(filters.search ?? '');
    const [yearFilter, setYearFilter] = useState(filters.year ?? '');
    const [typeFilter, setTypeFilter] = useState(filters.type ?? '');
    const [classificationFilter, setClassificationFilter] = useState(
        filters.classification ?? '',
    );
    const defaultStatus = availableStatuses.includes('pending')
        ? 'pending'
        : availableStatuses[0];
    const visibleStatusOptions = statusOptions.filter((option) => (
        option.value === 'all'
            ? availableStatuses.length === 3
            : availableStatuses.includes(option.value)
    ));
    const [statusFilter, setStatusFilter] = useState(filters.status ?? defaultStatus);
    const showActions = canReview && filters.status === 'pending';
    
    const { post, processing, reset } = useForm({});

    const buildFilterQuery = (status = statusFilter) => {
        const query = { status };
        if (search.trim()) query.search = search.trim();
        if (yearFilter) query.year = yearFilter;
        if (typeFilter) query.type = typeFilter;
        if (classificationFilter) query.classification = classificationFilter;

        return query;
    };

    const changeStatus = (status) => {
        setStatusFilter(status);
        router.get(route('upload.index'), buildFilterQuery(status), {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        });
    };

    const openApproveModal = (upload) => {
        setSelectedUpload(upload);
        setApproveModal(true);
    };

    const openRejectModal = (upload) => {
        setSelectedUpload(upload);
        setRejectModal(true);
    };

    const closeApproveModal = () => {
        setApproveModal(false);
        setSelectedUpload(null);
        reset();
    };

    const closeRejectModal = () => {
        setRejectModal(false);
        setSelectedUpload(null);
    };

    const submitApprove = (e) => {
        e.preventDefault();
        post(route('upload.approve', selectedUpload.id), {
            onSuccess: () => closeApproveModal(),
        });
    };

    const submitReject = (e) => {
        e.preventDefault();
        setIsProcessingAction(true);
        router.post(route('upload.reject', selectedUpload.id), {}, {
            onSuccess: () => closeRejectModal(),
            onFinish: () => setIsProcessingAction(false),
        });
    };

    const applyFilters = (e) => {
        e.preventDefault();
        setApproveModal(false);
        setSelectedUpload(null);

        router.get(route('upload.index'), buildFilterQuery(), {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        });
    };

    const clearFilters = () => {
        setSearch('');
        setYearFilter('');
        setTypeFilter('');
        setClassificationFilter('');
        setStatusFilter(defaultStatus);
        setApproveModal(false);
        setSelectedUpload(null);
        router.get(route('upload.index'), { status: defaultStatus }, {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        });
    };

    return (
        <>
            <Head title="Pengajuan Upload" />

            <div className="px-4 pb-8 pt-6 sm:px-6 lg:px-8">
                <div className="w-full">
                    <div className="mb-7 flex flex-col gap-5 border-b border-gray-200 pb-6 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h2 className="text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">
                                Pengajuan Upload
                            </h2>
                            <p className="mt-2 text-sm leading-6 text-gray-600 sm:text-base">
                                {pendingCount} dokumen menunggu persetujuan sebelum masuk ke direktori Arsip.
                            </p>
                        </div>
                        {canUpload && (
                            <Link
                                href={route('upload.create')}
                                className="inline-flex shrink-0 items-center justify-center rounded-md border border-transparent bg-siarsip-terracotta px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-siarsip-terracottaDark focus:outline-none focus:ring-2 focus:ring-siarsip-terracotta focus:ring-offset-2"
                            >
                                <svg className="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 4v16m8-8H4" />
                                </svg>
                                Ajukan dokumen
                            </Link>
                        )}
                    </div>

                    <div className="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                        <div
                            className="flex gap-2 overflow-x-auto border-b border-gray-200 px-4 pt-4 sm:px-6"
                            role="group"
                            aria-label="Filter status pengajuan"
                        >
                            {visibleStatusOptions.map((option) => (
                                <button
                                    key={option.value}
                                    type="button"
                                    aria-pressed={statusFilter === option.value}
                                    onClick={() => changeStatus(option.value)}
                                    className={`shrink-0 border-b-2 px-3 py-2 text-sm font-medium transition ${
                                        statusFilter === option.value
                                            ? 'border-siarsip-terracotta text-siarsip-terracotta'
                                            : 'border-transparent text-gray-600 hover:border-gray-300 hover:text-gray-900'
                                    }`}
                                >
                                    {option.label}
                                    <span className="ml-2 text-xs text-gray-500">
                                        {statusCounts[option.value] ?? 0}
                                    </span>
                                </button>
                            ))}
                        </div>

                        <form
                            onSubmit={applyFilters}
                            className="grid grid-cols-1 items-end gap-4 border-b border-gray-200 p-6 md:grid-cols-2 xl:grid-cols-[minmax(0,1.5fr)_repeat(3,minmax(9rem,1fr))_auto]"
                        >
                            <div>
                                <SearchInput
                                    id="upload-search"
                                    label="Cari dokumen atau pengunggah"
                                    value={search}
                                    onChange={(event) => setSearch(event.target.value)}
                                />
                                <InputError message={pageErrors.search} className="mt-1" />
                            </div>
                            <div>
                                <SelectInput
                                    id="upload-year-filter"
                                    label="Tahun"
                                    value={yearFilter}
                                    onChange={(event) => setYearFilter(event.target.value)}
                                    options={[
                                        { value: '', label: 'Semua tahun' },
                                        ...uploadYears.map((year) => ({ value: year, label: year })),
                                    ]}
                                />
                                <InputError message={pageErrors.year} className="mt-1" />
                            </div>
                            <div>
                                <SelectInput
                                    id="upload-type-filter"
                                    label="Tipe"
                                    value={typeFilter}
                                    onChange={(event) => setTypeFilter(event.target.value)}
                                    options={[
                                        { value: '', label: 'Semua tipe' },
                                        { value: 'masuk', label: 'Surat Masuk' },
                                        { value: 'keluar', label: 'Surat Keluar' },
                                    ]}
                                />
                                <InputError message={pageErrors.type} className="mt-1" />
                            </div>
                            <div>
                                <SelectInput
                                    id="upload-classification-filter"
                                    label="Klasifikasi"
                                    value={classificationFilter}
                                    onChange={(event) => setClassificationFilter(event.target.value)}
                                    options={[
                                        { value: '', label: 'Semua klasifikasi' },
                                        { value: 'biasa', label: 'Biasa' },
                                        { value: 'terbatas', label: 'Terbatas' },
                                        { value: 'rahasia', label: 'Rahasia' },
                                    ]}
                                />
                                <InputError
                                    message={pageErrors.classification}
                                    className="mt-1"
                                />
                            </div>
                            <div className="flex gap-2 md:col-span-2 xl:col-span-1">
                                <PrimaryButton type="submit">Terapkan</PrimaryButton>
                                <SecondaryButton
                                    type="button"
                                    onClick={clearFilters}
                                    className="!border-siarsip-terracotta !bg-transparent !text-siarsip-terracotta hover:!bg-siarsip-terracotta/10 focus:!ring-siarsip-terracotta"
                                >
                                    Reset
                                </SecondaryButton>
                            </div>
                        </form>

                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th scope="col" className="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Dokumen</th>
                                        <th scope="col" className="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Status</th>
                                        <th scope="col" className="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Tujuan arsip</th>
                                        <th scope="col" className="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Klasifikasi akses</th>
                                        <th scope="col" className="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Pengaju</th>
                                        <th scope="col" className="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Waktu pengajuan</th>
                                        <th scope="col" className="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Keputusan</th>
                                        {showActions && (
                                            <th scope="col" className="px-6 py-4 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Aksi</th>
                                        )}
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-200">
                                    {pendingUploads.data.length > 0 ? (
                                        pendingUploads.data.map((upload) => (
                                            <tr key={upload.id} className="hover:bg-gray-50 transition-colors">
                                                <td className="px-6 py-4">
                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <div className="text-sm font-medium text-gray-900">{upload.title}</div>
                                                    </div>
                                                    <div className="mt-1 break-all text-xs text-gray-500">
                                                        Nama berkas: {upload.original_filename}
                                                    </div>
                                                </td>
                                                <td className="px-6 py-4 whitespace-nowrap">
                                                    <span className={`inline-flex rounded-full border px-2 py-1 text-xs font-semibold ${statusClasses[upload.status]}`}>
                                                        {statusLabels[upload.status]}
                                                    </span>
                                                </td>
                                                <td className="px-6 py-4 whitespace-nowrap">
                                                    <div className="text-sm font-medium text-gray-800">T.A. {upload.year}</div>
                                                    <div className="mt-1 text-xs text-gray-600">
                                                        {upload.type === 'masuk' ? 'Surat Masuk' : 'Surat Keluar'}
                                                    </div>
                                                </td>
                                                <td className="px-6 py-4 whitespace-nowrap">
                                                    <span className={`px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full border ${
                                                        upload.classification.value === 'biasa' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' :
                                                        upload.classification.value === 'terbatas' ? 'bg-amber-50 text-amber-700 border-amber-200' :
                                                        'bg-red-50 text-red-700 border-red-200'
                                                    }`}>
                                                        {upload.classification.label}
                                                    </span>
                                                    <p className="mt-1 max-w-[10rem] whitespace-normal text-xs text-gray-500">
                                                        {classificationAccessDescriptions[upload.classification.value]}
                                                    </p>
                                                </td>
                                                <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                                    {upload.uploader_name}
                                                </td>
                                                <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                                    <span className="font-medium text-gray-700">{upload.created_at}</span>
                                                </td>
                                                <td className="px-6 py-4 text-sm text-gray-600">
                                                    {upload.status === 'pending' ? (
                                                        'Belum diproses'
                                                    ) : (
                                                        <>
                                                            <div className="font-medium text-gray-700">
                                                                {upload.status === 'approved' ? 'Disetujui oleh' : 'Ditolak oleh'}{' '}
                                                                {upload.reviewer_name ?? 'Pengguna tidak tersedia'}
                                                            </div>
                                                            <div className="mt-1 text-xs text-gray-500">
                                                                {upload.decision_at}
                                                            </div>
                                                        </>
                                                    )}
                                                </td>
                                                {showActions && (
                                                    <td className="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                                        {upload.status === 'pending' && (
                                                            <>
                                                                <button
                                                                    onClick={() => openApproveModal(upload)}
                                                                    disabled={isProcessingAction}
                                                                    className="text-white bg-green-600 hover:bg-green-700 px-3 py-1.5 rounded-md text-xs mr-2 transition-colors focus:ring-2 focus:ring-offset-1 focus:ring-green-500 disabled:opacity-50"
                                                                >
                                                                    Setujui &amp; upload
                                                                </button>
                                                                <button
                                                                    onClick={() => openRejectModal(upload)}
                                                                    disabled={isProcessingAction}
                                                                    className="text-white bg-red-600 hover:bg-red-700 px-3 py-1.5 rounded-md text-xs transition-colors focus:ring-2 focus:ring-offset-1 focus:ring-red-500 disabled:opacity-50"
                                                                >
                                                                    Tolak
                                                                </button>
                                                            </>
                                                        )}
                                                    </td>
                                                )}
                                            </tr>
                                        ))
                                    ) : (
                                        <tr>
                                            <td colSpan={showActions ? 8 : 7} className="px-6 py-12 text-center text-gray-600">
                                                {filters.search ||
                                                filters.year ||
                                                filters.type ||
                                                filters.classification
                                                    ? 'Tidak ada pengajuan yang cocok dengan pencarian atau filter.'
                                                    : filters.status === 'approved'
                                                      ? 'Belum ada pengajuan yang disetujui.'
                                                      : filters.status === 'rejected'
                                                        ? 'Belum ada pengajuan yang ditolak.'
                                                        : filters.status === 'all'
                                                          ? 'Belum ada pengajuan upload.'
                                                          : 'Tidak ada dokumen yang menunggu persetujuan.'}
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                        <TablePagination pagination={pendingUploads} />
                    </div>
                </div>
            </div>

            <Modal show={approveModal} onClose={closeApproveModal}>
                <div className="p-6">
                    <h2 className="text-lg font-medium text-gray-900 mb-4">
                        Approve & Upload ke Google Drive
                    </h2>
                    
                    {selectedUpload && (
                        <div className="mb-6 bg-gray-50 p-4 rounded-md border border-gray-200">
                            <p className="text-sm text-gray-700 mb-2"><span className="font-semibold text-gray-900">Judul:</span> {selectedUpload.title}</p>
                            <p className="text-sm text-gray-700 mb-2"><span className="font-semibold text-gray-900">Tujuan:</span> {selectedUpload.type === 'masuk' ? 'Surat Masuk' : 'Surat Keluar'} T.A. {selectedUpload.year}</p>
                            <p className="text-sm text-gray-700 mb-2">
                                <span className="font-semibold text-gray-900">Klasifikasi:</span>{' '}
                                <span className={`px-2 py-0.5 text-xs font-semibold rounded border ${
                                    selectedUpload.classification.value === 'biasa' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' :
                                    selectedUpload.classification.value === 'terbatas' ? 'bg-amber-50 text-amber-700 border-amber-200' :
                                    'bg-red-50 text-red-700 border-red-200'
                                }`}>
                                    {selectedUpload.classification.label}
                                </span>
                            </p>
                            <p className="text-sm text-gray-700"><span className="font-semibold text-gray-900">File:</span> {selectedUpload.original_filename}</p>
                        </div>
                    )}

                    <form onSubmit={submitApprove}>
                        <div className="mb-6 rounded-md border border-gray-200 bg-gray-50 p-4">
                            <p className="text-sm text-gray-600">
                                Berkas akan disimpan otomatis di Google Drive pada folder tahun → jenis arsip → klasifikasi.
                            </p>
                        </div>

                        <div className="mt-6 flex justify-end">
                            <SecondaryButton onClick={closeApproveModal} disabled={processing}>
                                Batal
                            </SecondaryButton>

                            <PrimaryButton className="ml-3" disabled={processing}>
                                {processing ? 'Memproses...' : 'Upload ke Google Drive'}
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </Modal>

            <Modal
                show={rejectModal}
                onClose={closeRejectModal}
                closeable={!isProcessingAction}
            >
                <div className="p-6">
                    <h2 className="mb-3 text-lg font-semibold text-gray-900">
                        Tolak pengajuan?
                    </h2>
                    <p className="mb-5 text-sm leading-6 text-gray-600">
                        Pengajuan ini akan ditolak dan berkas sementara di server akan dihapus.
                        Catatan pengajuan tetap tersimpan di riwayat dengan status Ditolak.
                    </p>

                    {selectedUpload && (
                        <div className="mb-6 rounded-md border border-red-200 bg-red-50 p-4">
                            <p className="mb-2 text-sm text-gray-700">
                                <span className="font-semibold text-gray-900">Judul:</span>{' '}
                                {selectedUpload.title}
                            </p>
                            <p className="mb-2 text-sm text-gray-700">
                                <span className="font-semibold text-gray-900">Tujuan:</span>{' '}
                                {selectedUpload.type === 'masuk' ? 'Surat Masuk' : 'Surat Keluar'} T.A. {selectedUpload.year}
                            </p>
                            <p className="mb-2 text-sm text-gray-700">
                                <span className="font-semibold text-gray-900">Klasifikasi:</span>{' '}
                                <span className={`inline-flex rounded border px-2 py-0.5 text-xs font-semibold ${
                                    selectedUpload.classification.value === 'biasa' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' :
                                    selectedUpload.classification.value === 'terbatas' ? 'border-amber-200 bg-amber-50 text-amber-700' :
                                    'border-red-200 bg-red-50 text-red-700'
                                }`}>
                                    {selectedUpload.classification.label}
                                </span>
                            </p>
                            <p className="break-all text-sm text-gray-700">
                                <span className="font-semibold text-gray-900">File:</span>{' '}
                                {selectedUpload.original_filename}
                            </p>
                        </div>
                    )}

                    <form onSubmit={submitReject}>
                        <div className="flex justify-end gap-3">
                            <SecondaryButton
                                type="button"
                                onClick={closeRejectModal}
                                disabled={isProcessingAction}
                            >
                                Batal
                            </SecondaryButton>
                            <PrimaryButton
                                type="submit"
                                disabled={isProcessingAction || !selectedUpload}
                                className="!bg-red-600 hover:!bg-red-700 focus:!ring-red-500"
                            >
                                {isProcessingAction ? 'Memproses...' : 'Ya, Tolak Pengajuan'}
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </Modal>
        </>
    );
}
