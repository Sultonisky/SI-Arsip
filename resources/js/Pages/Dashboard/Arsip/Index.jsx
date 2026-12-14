import { Head, Link, useForm, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import Modal from '@/Components/Modal';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import DangerButton from '@/Components/DangerButton';

export default function Index({ archiveYears, canManageArsip }) {
    const { auth } = usePage().props;
    const canUpload = auth.user.canUpload;
    const [isCreateModalOpen, setIsCreateModalOpen] = useState(false);
    const [isEditModalOpen, setIsEditModalOpen] = useState(false);
    const [editingYear, setEditingYear] = useState(null);
    
    const { data, setData, post, processing, errors, reset, put } = useForm({
        year: '',
        title: '',
        description: '',
        gdrive_folder_id: '',
    });

    const openCreateModal = () => {
        reset();
        setIsCreateModalOpen(true);
    };

    const openEditModal = (year) => {
        setEditingYear(year);
        setData({
            year: year.year,
            title: year.title,
            description: year.description || '',
            gdrive_folder_id: year.gdrive_folder_id || '',
        });
        setIsEditModalOpen(true);
    };

    const submitCreate = (e) => {
        e.preventDefault();
        post(route('arsip.store'), {
            onSuccess: () => setIsCreateModalOpen(false),
        });
    };

    const submitEdit = (e) => {
        e.preventDefault();
        put(route('arsip.update', editingYear.id), {
            onSuccess: () => setIsEditModalOpen(false),
        });
    };

    const deleteYear = (id, yearName) => {
        if (confirm(`Apakah Anda yakin ingin menghapus direktori tahun anggaran ${yearName}? Tindakan ini tidak dapat dibatalkan.`)) {
            router.delete(route('arsip.destroy', { id: id }));
        }
    };

    return (
        <>
            <Head title="Arsip" />

            <div className="px-4 pb-8 pt-6 sm:px-6 lg:px-8">
                <div className="w-full">
                    <div className="mb-7 flex flex-col gap-5 border-b border-gray-200 pb-6 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h2 className="text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">
                                Arsip Tahunan
                            </h2>
                            <p className="mt-2 max-w-2xl text-sm leading-6 text-gray-600 sm:text-base">
                                Pilih tahun untuk menelusuri arsip Surat Masuk dan Surat Keluar.
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-3">
                            {canUpload && archiveYears.length > 0 && (
                                <Link
                                    href={route('upload.create')}
                                    className="inline-flex shrink-0 items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:border-siarsip-terracotta hover:text-siarsip-terracotta focus:outline-none focus:ring-2 focus:ring-siarsip-terracotta focus:ring-offset-2"
                                >
                                    Ajukan dokumen
                                </Link>
                            )}
                            {canManageArsip && (
                                <button
                                    onClick={openCreateModal}
                                    className="inline-flex shrink-0 items-center justify-center rounded-md border border-transparent bg-siarsip-terracotta px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-siarsip-terracottaDark focus:outline-none focus:ring-2 focus:ring-siarsip-terracotta focus:ring-offset-2"
                                >
                                    <svg className="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 4v16m8-8H4" />
                                    </svg>
                                    Tambah tahun
                                </button>
                            )}
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
                        {archiveYears && archiveYears.map((year) => (
                            <div key={year.id} className="group relative">
                                <Link
                                    href={route('arsip.year', { year: year.year })}
                                    className="flex min-h-[232px] flex-col overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-siarsip-terracotta/40 hover:shadow-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-siarsip-terracotta focus-visible:ring-offset-2"
                                >
                                    <div className="h-1 bg-siarsip-terracotta" />
                                    <div className="flex flex-1 flex-col p-5">
                                        <div className="flex items-center gap-3">
                                            <div className="flex h-11 w-11 items-center justify-center rounded-lg bg-red-50 text-siarsip-terracotta">
                                                <svg className="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="1.8" d="M3.75 6.75A2.25 2.25 0 016 4.5h4.19c.6 0 1.17.24 1.59.66l1.06 1.06c.42.42.99.66 1.59.66H18a2.25 2.25 0 012.25 2.25v8.12A2.25 2.25 0 0118 19.5H6a2.25 2.25 0 01-2.25-2.25V6.75z" />
                                                </svg>
                                            </div>
                                            <span className="text-[11px] font-semibold uppercase tracking-wide text-gray-500">
                                                Tahun Anggaran
                                            </span>
                                        </div>
                                        <span className="mt-4 text-4xl font-bold tracking-tight text-slate-900">
                                            {year.year}
                                        </span>
                                        <span className="mt-1 text-sm font-medium leading-5 text-gray-700">
                                            {year.title}
                                        </span>
                                        <div className="mt-auto flex flex-wrap gap-2 pt-5">
                                            <span className="rounded-md bg-red-50 px-2.5 py-1 text-xs font-medium text-siarsip-terracotta">
                                                Surat Masuk
                                            </span>
                                            <span className="rounded-md bg-red-50 px-2.5 py-1 text-xs font-medium text-siarsip-terracotta">
                                                Surat Keluar
                                            </span>
                                        </div>
                                        <div className="mt-4 flex items-center justify-between border-t border-gray-100 pt-4 text-sm">
                                            <span className="font-semibold text-gray-700 transition-colors group-hover:text-siarsip-terracotta">
                                                Buka arsip
                                            </span>
                                            <svg className="h-4 w-4 text-siarsip-terracotta transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M5 12h14m-7-7l7 7-7 7" />
                                            </svg>
                                        </div>
                                    </div>
                                </Link>
                                
                                {canManageArsip && (
                                    <div className="absolute right-5 top-6 z-10 flex gap-1">
                                        <button
                                            type="button"
                                            onClick={() => openEditModal(year)}
                                            className="rounded-md p-2 text-gray-500 transition hover:bg-red-50 hover:text-siarsip-terracotta focus:outline-none focus:ring-2 focus:ring-siarsip-terracotta"
                                            aria-label={`Edit tahun anggaran ${year.year}`}
                                            title="Edit tahun anggaran"
                                        >
                                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                            </svg>
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => deleteYear(year.id, year.year)}
                                            className="rounded-md p-2 text-gray-500 transition hover:bg-red-50 hover:text-red-700 focus:outline-none focus:ring-2 focus:ring-red-600"
                                            aria-label={`Hapus tahun anggaran ${year.year}`}
                                            title="Hapus tahun anggaran"
                                        >
                                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                )}
                            </div>
                        ))}
                    </div>

                    {archiveYears && archiveYears.length === 0 && (
                        <div className="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-14 text-center shadow-sm">
                            <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-red-50 text-siarsip-terracotta">
                                <svg className="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="1.8" d="M3.75 6.75A2.25 2.25 0 016 4.5h4.19c.6 0 1.17.24 1.59.66l1.06 1.06c.42.42.99.66 1.59.66H18a2.25 2.25 0 012.25 2.25v8.12A2.25 2.25 0 0118 19.5H6a2.25 2.25 0 01-2.25-2.25V6.75z" />
                                </svg>
                            </div>
                            <h3 className="mt-4 font-semibold text-gray-900">Belum ada arsip tahunan</h3>
                            <p className="mt-1 text-sm text-gray-600">
                                Direktori arsip akan muncul di sini setelah tahun anggaran ditambahkan.
                            </p>
                            {canManageArsip && (
                                <button
                                    type="button"
                                    onClick={openCreateModal}
                                    className="mt-5 inline-flex items-center rounded-md bg-siarsip-terracotta px-4 py-2 text-sm font-semibold text-white transition hover:bg-siarsip-terracottaDark focus:outline-none focus:ring-2 focus:ring-siarsip-terracotta focus:ring-offset-2"
                                >
                                    Tambah tahun anggaran
                                </button>
                            )}
                        </div>
                    )}
                </div>
            </div>

            {/* Create Modal */}
            <Modal show={isCreateModalOpen} onClose={() => setIsCreateModalOpen(false)}>
                <form onSubmit={submitCreate} className="p-6">
                    <h2 className="text-lg font-medium text-gray-900 mb-6">
                        Tambah Direktori Tahun Anggaran Baru
                    </h2>

                    <div className="mb-4">
                        <InputLabel htmlFor="year" value="Tahun Anggaran" />
                        <TextInput
                            id="year"
                            type="text"
                            name="year"
                            value={data.year}
                            className="mt-1 block w-full"
                            placeholder="Contoh: 2027"
                            isFocused={true}
                            onChange={(e) => setData('year', e.target.value)}
                        />
                        <InputError message={errors.year} className="mt-2" />
                    </div>

                    <div className="mb-4">
                        <InputLabel htmlFor="title" value="Judul / Nama Direktori" />
                        <TextInput
                            id="title"
                            type="text"
                            name="title"
                            value={data.title}
                            className="mt-1 block w-full"
                            placeholder="Contoh: Arsip T.A. 2027"
                            onChange={(e) => setData('title', e.target.value)}
                        />
                        <InputError message={errors.title} className="mt-2" />
                    </div>

                    <div className="mb-4">
                        <InputLabel htmlFor="description" value="Deskripsi (Opsional)" />
                        <textarea
                            id="description"
                            name="description"
                            value={data.description}
                            className="mt-1 block w-full border-gray-300 focus:border-siarsip-terracotta focus:ring-siarsip-terracotta rounded-md shadow-sm"
                            rows="3"
                            placeholder="Deskripsi singkat..."
                            onChange={(e) => setData('description', e.target.value)}
                        ></textarea>
                        <InputError message={errors.description} className="mt-2" />
                    </div>

                    <div className="mb-6">
                        <InputLabel htmlFor="gdrive_folder_id" value="Tautan (Link) atau ID Folder Google Drive" />
                        <TextInput
                            id="gdrive_folder_id"
                            type="text"
                            name="gdrive_folder_id"
                            value={data.gdrive_folder_id}
                            className="mt-1 block w-full"
                            placeholder="Contoh: https://drive.google.com/drive/folders/1vX9dabcde...xyz"
                            onChange={(e) => setData('gdrive_folder_id', e.target.value)}
                        />
                        <p className="mt-1 text-xs text-gray-500">
                            Anda bisa langsung *copy-paste* link URL folder Google Drive atau memasukkan ID foldernya saja. Sistem akan otomatis mendeteksinya.
                        </p>
                        <InputError message={errors.gdrive_folder_id} className="mt-2" />
                    </div>

                    <div className="flex items-center justify-end">
                        <SecondaryButton onClick={() => setIsCreateModalOpen(false)}>Batal</SecondaryButton>
                        <PrimaryButton className="ml-3 bg-siarsip-terracotta hover:bg-siarsip-terracottaDark" disabled={processing}>
                            Simpan Direktori
                        </PrimaryButton>
                    </div>
                </form>
            </Modal>
            {/* Edit Modal */}
            <Modal show={isEditModalOpen} onClose={() => setIsEditModalOpen(false)}>
                <form onSubmit={submitEdit} className="p-6">
                    <h2 className="text-lg font-medium text-gray-900 mb-6">
                        Edit Direktori Tahun Anggaran
                    </h2>

                    <div className="mb-4">
                        <InputLabel htmlFor="edit_year" value="Tahun Anggaran" />
                        <TextInput
                            id="edit_year"
                            type="text"
                            name="year"
                            value={data.year}
                            className="mt-1 block w-full"
                            placeholder="Contoh: 2027"
                            isFocused={true}
                            onChange={(e) => setData('year', e.target.value)}
                        />
                        <InputError message={errors.year} className="mt-2" />
                    </div>

                    <div className="mb-4">
                        <InputLabel htmlFor="edit_title" value="Judul / Nama Direktori" />
                        <TextInput
                            id="edit_title"
                            type="text"
                            name="title"
                            value={data.title}
                            className="mt-1 block w-full"
                            placeholder="Contoh: Arsip T.A. 2027"
                            onChange={(e) => setData('title', e.target.value)}
                        />
                        <InputError message={errors.title} className="mt-2" />
                    </div>

                    <div className="mb-4">
                        <InputLabel htmlFor="edit_description" value="Deskripsi (Opsional)" />
                        <textarea
                            id="edit_description"
                            name="description"
                            value={data.description}
                            className="mt-1 block w-full border-gray-300 focus:border-siarsip-terracotta focus:ring-siarsip-terracotta rounded-md shadow-sm"
                            rows="3"
                            placeholder="Deskripsi singkat..."
                            onChange={(e) => setData('description', e.target.value)}
                        ></textarea>
                        <InputError message={errors.description} className="mt-2" />
                    </div>

                    <div className="mb-6">
                        <InputLabel htmlFor="edit_gdrive_folder_id" value="Tautan (Link) atau ID Folder Google Drive" />
                        <TextInput
                            id="edit_gdrive_folder_id"
                            type="text"
                            name="gdrive_folder_id"
                            value={data.gdrive_folder_id}
                            className="mt-1 block w-full"
                            placeholder="Contoh: https://drive.google.com/drive/folders/1vX9dabcde...xyz"
                            onChange={(e) => setData('gdrive_folder_id', e.target.value)}
                        />
                        <p className="mt-1 text-xs text-gray-500">
                            Anda bisa langsung *copy-paste* link URL folder Google Drive atau memasukkan ID foldernya saja. Sistem akan otomatis mendeteksinya.
                        </p>
                        <InputError message={errors.gdrive_folder_id} className="mt-2" />
                    </div>

                    <div className="flex items-center justify-end">
                        <SecondaryButton onClick={() => setIsEditModalOpen(false)}>Batal</SecondaryButton>
                        <PrimaryButton className="ml-3 bg-siarsip-terracotta hover:bg-siarsip-terracottaDark" disabled={processing}>
                            Simpan Perubahan
                        </PrimaryButton>
                    </div>
                </form>
            </Modal>
        </>
    );
}
