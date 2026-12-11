import { Head, Link, useForm, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import Modal from '@/Components/Modal';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TablePagination from '@/Components/Dashboard/TablePagination';
import InputError from '@/Components/InputError';

export default function Index({ pendingUploads, archiveYears, uploadYears, pendingCount, filters }) {
    const pageErrors = usePage().props.errors ?? {};
    const [approveModal, setApproveModal] = useState(false);
    const [selectedUpload, setSelectedUpload] = useState(null);
    const [isProcessingAction, setIsProcessingAction] = useState(false);
    const [search, setSearch] = useState(filters.search ?? '');
    const [yearFilter, setYearFilter] = useState(filters.year ?? '');
    const [typeFilter, setTypeFilter] = useState(filters.type ?? '');
    const [classificationFilter, setClassificationFilter] = useState(
        filters.classification ?? '',
    );
    
    const { data, setData, post, processing, errors, reset } = useForm({
        gdrive_folder_id: '',
    });

    const openApproveModal = (upload) => {
        setSelectedUpload(upload);
        // Pre-select the year if it exists in archiveYears
        const matchingYear = archiveYears.find(y => y.year === upload.year);
        if (matchingYear) {
            setData('gdrive_folder_id', matchingYear.gdrive_folder_id);
        } else {
            setData('gdrive_folder_id', '');
        }
        setApproveModal(true);
    };

    const closeApproveModal = () => {
        setApproveModal(false);
        setSelectedUpload(null);
        reset();
    };

    const submitApprove = (e) => {
        e.preventDefault();
        post(route('upload.approve', selectedUpload.id), {
            onSuccess: () => closeApproveModal(),
        });
    };

    const handleReject = (upload) => {
        if (confirm(`Apakah Anda yakin ingin menolak dan menghapus dokumen "${upload.title}"?`)) {
            setIsProcessingAction(true);
            router.post(route('upload.reject', upload.id), {}, {
                onFinish: () => setIsProcessingAction(false),
            });
        }
    };

    const applyFilters = (e) => {
        e.preventDefault();
        setApproveModal(false);
        setSelectedUpload(null);

        const query = {};
        if (search.trim()) query.search = search.trim();
        if (yearFilter) query.year = yearFilter;
        if (typeFilter) query.type = typeFilter;
        if (classificationFilter) query.classification = classificationFilter;

        router.get(route('upload.index'), query, {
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
        setApproveModal(false);
        setSelectedUpload(null);
        router.get(route('upload.index'), {}, {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        });
    };

    return (
        <>
            <Head title="Dokumen Pending" />

            <div className="px-4 pt-3 sm:px-6 lg:px-8">
                <div className="flex flex-col md:flex-row md:items-center md:justify-between">
                    <div>
                        <div className="mb-2 flex items-center space-x-2 text-sm font-semibold text-siarsip-terracotta">
                            <Link
                                href={route('dashboard')}
                                className="transition-colors hover:text-red-400"
                            >
                                Dashboard
                            </Link>
                            <span className="text-gray-500">&rarr;</span>
                            <span className="text-gray-700">Upload Dokumen</span>
                        </div>
                        <h2 className="text-2xl font-semibold leading-tight tracking-tight text-slate-900">
                            Dokumen Pending
                        </h2>
                        <p className="mt-1 text-sm text-gray-600">
                            {pendingCount} pengajuan menunggu persetujuan untuk diupload ke Google Drive
                        </p>
                    </div>
                    <div className="mt-4 md:mt-0">
                        <Link
                            href={route('upload.create')}
                            className="inline-flex items-center justify-center rounded-md border border-transparent bg-siarsip-terracotta px-4 py-2 font-medium text-white shadow-lg shadow-red-900/50 transition-colors hover:bg-siarsip-terracottaDark focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500"
                        >
                            <svg className="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Upload Baru
                        </Link>
                    </div>
                </div>
            </div>

            <div className="pt-6 pb-8">
                <div className="w-full px-4 sm:px-6 lg:px-8">
                    <div className="bg-white overflow-hidden shadow-sm sm:rounded-xl border border-gray-200">
                        <form
                            onSubmit={applyFilters}
                            className="grid grid-cols-1 gap-4 border-b border-gray-200 p-6 md:grid-cols-2 xl:grid-cols-5"
                        >
                            <label htmlFor="upload-search" className="block xl:col-span-2">
                                <span className="mb-1.5 block text-sm font-medium text-gray-700">
                                    Cari dokumen atau pengunggah
                                </span>
                                <input
                                    id="upload-search"
                                    type="search"
                                    value={search}
                                    onChange={(event) => setSearch(event.target.value)}
                                    maxLength={100}
                                    className="block w-full rounded-md border-gray-300 bg-white text-gray-900 placeholder:text-gray-500 focus:border-siarsip-terracotta focus:ring-siarsip-terracotta"
                                />
                                <InputError message={pageErrors.search} className="mt-1" />
                            </label>
                            <label htmlFor="upload-year-filter" className="block">
                                <span className="mb-1.5 block text-sm font-medium text-gray-700">
                                    Tahun
                                </span>
                                <select
                                    id="upload-year-filter"
                                    value={yearFilter}
                                    onChange={(event) => setYearFilter(event.target.value)}
                                    className="block w-full rounded-md border-gray-300 bg-white text-gray-900 focus:border-siarsip-terracotta focus:ring-siarsip-terracotta"
                                >
                                    <option value="">Semua tahun</option>
                                    {uploadYears.map((year) => (
                                        <option key={year} value={year}>
                                            {year}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={pageErrors.year} className="mt-1" />
                            </label>
                            <label htmlFor="upload-type-filter" className="block">
                                <span className="mb-1.5 block text-sm font-medium text-gray-700">
                                    Tipe
                                </span>
                                <select
                                    id="upload-type-filter"
                                    value={typeFilter}
                                    onChange={(event) => setTypeFilter(event.target.value)}
                                    className="block w-full rounded-md border-gray-300 bg-white text-gray-900 focus:border-siarsip-terracotta focus:ring-siarsip-terracotta"
                                >
                                    <option value="">Semua tipe</option>
                                    <option value="masuk">Surat Masuk</option>
                                    <option value="keluar">Surat Keluar</option>
                                </select>
                                <InputError message={pageErrors.type} className="mt-1" />
                            </label>
                            <label htmlFor="upload-classification-filter" className="block">
                                <span className="mb-1.5 block text-sm font-medium text-gray-700">
                                    Klasifikasi
                                </span>
                                <select
                                    id="upload-classification-filter"
                                    value={classificationFilter}
                                    onChange={(event) => setClassificationFilter(event.target.value)}
                                    className="block w-full rounded-md border-gray-300 bg-white text-gray-900 focus:border-siarsip-terracotta focus:ring-siarsip-terracotta"
                                >
                                    <option value="">Semua klasifikasi</option>
                                    <option value="biasa">Biasa</option>
                                    <option value="terbatas">Terbatas</option>
                                    <option value="rahasia">Rahasia</option>
                                </select>
                                <InputError
                                    message={pageErrors.classification}
                                    className="mt-1"
                                />
                            </label>
                            <div className="flex gap-2 md:col-span-2 xl:col-span-5">
                                <PrimaryButton type="submit">Terapkan filter</PrimaryButton>
                                <SecondaryButton type="button" onClick={clearFilters}>
                                    Reset
                                </SecondaryButton>
                            </div>
                        </form>

                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th scope="col" className="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Dokumen</th>
                                        <th scope="col" className="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Tujuan</th>
                                        <th scope="col" className="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Klasifikasi</th>
                                        <th scope="col" className="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Pengunggah</th>
                                        <th scope="col" className="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Waktu Upload</th>
                                        <th scope="col" className="px-6 py-4 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-200">
                                    {pendingUploads.data.length > 0 ? (
                                        pendingUploads.data.map((upload) => (
                                            <tr key={upload.id} className="hover:bg-gray-50 transition-colors">
                                                <td className="px-6 py-4">
                                                    <div className="text-sm font-medium text-gray-900">{upload.title}</div>
                                                    <div className="text-xs text-gray-500 mt-1">{upload.original_filename}</div>
                                                </td>
                                                <td className="px-6 py-4 whitespace-nowrap">
                                                    <div className="text-sm text-gray-800">T.A. {upload.year}</div>
                                                    <div className="text-xs text-gray-500 capitalize">{upload.type === 'masuk' ? 'Surat Masuk' : 'Surat Keluar'}</div>
                                                </td>
                                                <td className="px-6 py-4 whitespace-nowrap">
                                                    <span className={`px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full border ${
                                                        upload.classification.value === 'biasa' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' :
                                                        upload.classification.value === 'terbatas' ? 'bg-amber-50 text-amber-700 border-amber-200' :
                                                        'bg-red-50 text-red-700 border-red-200'
                                                    }`}>
                                                        {upload.classification.label}
                                                    </span>
                                                </td>
                                                <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                                    {upload.uploader_name}
                                                </td>
                                                <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                                    {upload.created_at}
                                                </td>
                                                <td className="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                                    <button
                                                        onClick={() => openApproveModal(upload)}
                                                        disabled={isProcessingAction}
                                                        className="text-white bg-green-600 hover:bg-green-700 px-3 py-1.5 rounded-md text-xs mr-2 transition-colors focus:ring-2 focus:ring-offset-1 focus:ring-green-500 disabled:opacity-50"
                                                    >
                                                        Approve
                                                    </button>
                                                    <button
                                                        onClick={() => handleReject(upload)}
                                                        disabled={isProcessingAction}
                                                        className="text-white bg-red-600 hover:bg-red-700 px-3 py-1.5 rounded-md text-xs transition-colors focus:ring-2 focus:ring-offset-1 focus:ring-red-500 disabled:opacity-50"
                                                    >
                                                        Reject
                                                    </button>
                                                </td>
                                            </tr>
                                        ))
                                    ) : (
                                        <tr>
                                            <td colSpan="6" className="px-6 py-12 text-center text-gray-600">
                                                {filters.search ||
                                                filters.year ||
                                                filters.type ||
                                                filters.classification
                                                    ? 'Tidak ada pengajuan yang cocok dengan pencarian atau filter.'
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
                        <div className="mb-6">
                            <label htmlFor="gdrive_folder_id" className="block text-sm font-medium text-gray-700 mb-2">
                                Folder Tahun Anggaran di Google Drive
                            </label>
                            <select
                                id="gdrive_folder_id"
                                name="gdrive_folder_id"
                                value={data.gdrive_folder_id}
                                onChange={(e) => setData('gdrive_folder_id', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 bg-white text-gray-900 shadow-sm focus:border-siarsip-terracotta focus:ring-siarsip-terracotta"
                                required
                            >
                                <option value="" disabled>Pilih Folder Induk...</option>
                                {archiveYears.map((ay) => (
                                    <option key={ay.id} value={ay.gdrive_folder_id}>
                                        T.A. {ay.year} - {ay.title}
                                    </option>
                                ))}
                            </select>
                            {errors.gdrive_folder_id && (
                                <p className="mt-2 text-sm text-red-400">{errors.gdrive_folder_id}</p>
                            )}
                            <p className="mt-3 text-sm text-gray-600 flex items-start">
                                <svg className="h-5 w-5 text-blue-400 mr-2 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>
                                    Sistem akan secara otomatis membuat dan/atau meletakkan file ke sub-folder: <br/>
                                    <strong className="text-gray-700">{selectedUpload?.type === 'masuk' ? 'Surat Masuk' : 'Surat Keluar'} &rarr; {selectedUpload?.classification?.label || ''}</strong>
                                </span>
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
        </>
    );
}
