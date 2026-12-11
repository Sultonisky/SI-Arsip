import { Head, Link, useForm } from '@inertiajs/react';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import PrimaryButton from '@/Components/PrimaryButton';

export default function Create({ archiveYears }) {
    const { data, setData, post, processing, errors } = useForm({
        title: '',
        description: '',
        year: archiveYears.length > 0 ? archiveYears[0].year : '',
        type: 'masuk',
        classification: 'biasa',
        file: null,
    });

    const submit = (e) => {
        e.preventDefault();
        post(route('upload.store'));
    };

    return (
        <>
            <Head title="Upload Dokumen" />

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
                            <Link
                                href={route('upload.index')}
                                className="transition-colors hover:text-red-400"
                            >
                                Upload Dokumen
                            </Link>
                            <span className="text-gray-500">&rarr;</span>
                            <span className="text-gray-700">Form Upload</span>
                        </div>
                        <h2 className="text-2xl font-semibold leading-tight tracking-tight text-slate-900">
                            Upload Dokumen
                        </h2>
                    </div>
                </div>
            </div>

            <div className="pt-6 pb-8">
                <div className="max-w-4xl px-4 sm:px-6 lg:px-8">
                    <div className="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden p-6 sm:p-10">
                        <form onSubmit={submit} encType="multipart/form-data">
                            {/* Judul Dokumen */}
                            <div className="mb-6">
                                <InputLabel htmlFor="title" value="Judul Dokumen" />
                                <TextInput
                                    id="title"
                                    type="text"
                                    name="title"
                                    value={data.title}
                                    className="mt-1 block w-full"
                                    onChange={(e) => setData('title', e.target.value)}
                                    required
                                />
                                <InputError message={errors.title} className="mt-2" />
                            </div>

                            <div className="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                                {/* Tahun Anggaran */}
                                <div>
                                    <InputLabel htmlFor="year" value="Tahun Anggaran" />
                                    <select
                                        id="year"
                                        name="year"
                                        value={data.year}
                                        onChange={(e) => setData('year', e.target.value)}
                                        className="mt-1 block w-full rounded-md border-gray-300 bg-white text-gray-900 shadow-sm focus:border-siarsip-terracotta focus:ring-siarsip-terracotta"
                                        required
                                    >
                                        <option value="" disabled>Pilih Tahun Anggaran</option>
                                        {archiveYears.map((ay) => (
                                            <option key={ay.id} value={ay.year}>T.A. {ay.year} - {ay.title}</option>
                                        ))}
                                    </select>
                                    <InputError message={errors.year} className="mt-2" />
                                </div>

                                {/* Tipe Surat */}
                                <div>
                                    <InputLabel htmlFor="type" value="Tipe Surat" />
                                    <select
                                        id="type"
                                        name="type"
                                        value={data.type}
                                        onChange={(e) => setData('type', e.target.value)}
                                        className="mt-1 block w-full rounded-md border-gray-300 bg-white text-gray-900 shadow-sm focus:border-siarsip-terracotta focus:ring-siarsip-terracotta"
                                        required
                                    >
                                        <option value="masuk">Surat Masuk</option>
                                        <option value="keluar">Surat Keluar</option>
                                    </select>
                                    <InputError message={errors.type} className="mt-2" />
                                </div>
                            </div>

                            {/* Klasifikasi */}
                            <div className="mb-6">
                                <InputLabel value="Klasifikasi Keamanan" className="mb-3" />
                                <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <label className={`cursor-pointer border rounded-lg p-4 transition-all ${data.classification === 'biasa' ? 'border-emerald-500 bg-emerald-50 ring-1 ring-emerald-500' : 'border-gray-200 hover:bg-gray-50'}`}>
                                        <div className="flex items-center">
                                            <input
                                                type="radio"
                                                name="classification"
                                                value="biasa"
                                                checked={data.classification === 'biasa'}
                                                onChange={(e) => setData('classification', e.target.value)}
                                                className="h-4 w-4 text-emerald-600 focus:ring-emerald-500 border-gray-300 bg-white"
                                            />
                                            <span className="ml-3 block">
                                                <span className="block text-sm font-medium text-gray-900">Biasa</span>
                                                <span className="block text-xs text-gray-600 mt-1">Dokumen reguler, dapat diakses semua pegawai.</span>
                                            </span>
                                        </div>
                                    </label>

                                    <label className={`cursor-pointer border rounded-lg p-4 transition-all ${data.classification === 'terbatas' ? 'border-amber-500 bg-amber-50 ring-1 ring-amber-500' : 'border-gray-200 hover:bg-gray-50'}`}>
                                        <div className="flex items-center">
                                            <input
                                                type="radio"
                                                name="classification"
                                                value="terbatas"
                                                checked={data.classification === 'terbatas'}
                                                onChange={(e) => setData('classification', e.target.value)}
                                                className="h-4 w-4 text-amber-600 focus:ring-amber-500 border-gray-300 bg-white"
                                            />
                                            <span className="ml-3 block">
                                                <span className="block text-sm font-medium text-gray-900">Terbatas</span>
                                                <span className="block text-xs text-gray-600 mt-1">Akses terbatas untuk staf tertentu.</span>
                                            </span>
                                        </div>
                                    </label>

                                    <label className={`cursor-pointer border rounded-lg p-4 transition-all ${data.classification === 'rahasia' ? 'border-red-500 bg-red-50 ring-1 ring-red-500' : 'border-gray-200 hover:bg-gray-50'}`}>
                                        <div className="flex items-center">
                                            <input
                                                type="radio"
                                                name="classification"
                                                value="rahasia"
                                                checked={data.classification === 'rahasia'}
                                                onChange={(e) => setData('classification', e.target.value)}
                                                className="h-4 w-4 text-red-600 focus:ring-red-500 border-gray-300 bg-white"
                                            />
                                            <span className="ml-3 block">
                                                <span className="block text-sm font-medium text-gray-900">Rahasia</span>
                                                <span className="block text-xs text-gray-600 mt-1">Perlu permission untuk mengajukan arsip.</span>
                                            </span>
                                        </div>
                                    </label>
                                </div>
                                <InputError message={errors.classification} className="mt-2" />
                            </div>

                            {/* Keterangan */}
                            <div className="mb-6">
                                <InputLabel htmlFor="description" value="Keterangan (Opsional)" />
                                <textarea
                                    id="description"
                                    name="description"
                                    value={data.description}
                                    onChange={(e) => setData('description', e.target.value)}
                                    className="mt-1 block w-full rounded-md border-gray-300 bg-white text-gray-900 shadow-sm focus:border-siarsip-terracotta focus:ring-siarsip-terracotta"
                                    rows="3"
                                ></textarea>
                                <InputError message={errors.description} className="mt-2" />
                            </div>

                            {/* File Upload */}
                            <div className="mb-8">
                                <InputLabel value="File Dokumen (Max 50MB)" className="mb-2" />
                                <div className="flex items-center justify-center w-full">
                                    <label htmlFor="file-upload" className="flex flex-col items-center justify-center w-full h-32 border-2 border-gray-300 border-dashed rounded-lg cursor-pointer bg-gray-50 hover:bg-gray-100 transition-colors">
                                        <div className="flex flex-col items-center justify-center pt-5 pb-6">
                                            <svg className="w-8 h-8 mb-3 text-gray-400" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 20 16">
                                                <path stroke="currentColor" strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M13 13h3a3 3 0 0 0 0-6h-.025A5.56 5.56 0 0 0 16 6.5 5.5 5.5 0 0 0 5.207 5.021C5.137 5.017 5.071 5 5 5a4 4 0 0 0 0 8h2.167M10 15V6m0 0L8 8m2-2 2 2"/>
                                            </svg>
                                            <p className="mb-2 text-sm text-gray-600"><span className="font-semibold text-gray-900">Klik untuk upload</span> atau drag and drop</p>
                                            <p className="text-xs text-gray-500">PDF, DOCX, XLSX, JPEG, PNG</p>
                                            {data.file && (
                                                <p className="mt-2 text-sm font-semibold text-siarsip-terracotta">{data.file.name}</p>
                                            )}
                                        </div>
                                        <input 
                                            id="file-upload" 
                                            type="file" 
                                            className="hidden" 
                                            onChange={(e) => setData('file', e.target.files[0])}
                                        />
                                    </label>
                                </div>
                                <InputError message={errors.file} className="mt-2" />
                            </div>

                            <div className="flex items-center justify-end">
                                <PrimaryButton className="ml-4" disabled={processing}>
                                    {processing ? 'Menyimpan...' : 'Upload Dokumen'}
                                </PrimaryButton>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </>
    );
}
