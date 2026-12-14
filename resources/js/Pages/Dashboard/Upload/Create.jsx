import { Head, Link, useForm } from '@inertiajs/react';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import PrimaryButton from '@/Components/PrimaryButton';
import SelectInput from '@/Components/SelectInput';

const MAX_UPLOAD_FILE_SIZE = 50 * 1024 * 1024;

export default function Create({ archiveYears }) {
    const { data, setData, post, processing, errors, setError, clearErrors } = useForm({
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

    const handleFileChange = (event) => {
        const file = event.target.files?.[0] ?? null;

        clearErrors('file');

        if (file && file.size > MAX_UPLOAD_FILE_SIZE) {
            setData('file', null);
            setError('file', 'Ukuran berkas melebihi 50 MB. Kompres file terlebih dahulu, lalu pilih kembali.');
            event.target.value = '';

            return;
        }

        setData('file', file);
    };

    return (
        <>
            <Head title="Ajukan Dokumen" />

            <div className="px-4 pb-8 pt-6 sm:px-6 lg:px-8">
                <div className="w-full">
                    <div className="mb-7 flex flex-col gap-5 border-b border-gray-200 pb-6 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h2 className="text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">
                                Ajukan Dokumen
                            </h2>
                            <p className="mt-2 max-w-2xl text-sm leading-6 text-gray-600 sm:text-base">
                                Tentukan tahun dan jenis surat agar dokumen masuk ke direktori arsip yang sesuai.
                            </p>
                        </div>
                        <Link
                            href={route('arsip.index')}
                            className="inline-flex shrink-0 items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:border-siarsip-terracotta hover:text-siarsip-terracotta focus:outline-none focus:ring-2 focus:ring-siarsip-terracotta focus:ring-offset-2"
                        >
                            Lihat direktori Arsip
                        </Link>
                    </div>

                    <div className="w-full">
                        {archiveYears.length === 0 && (
                            <div className="mb-5 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">
                                Belum ada tahun anggaran di direktori Arsip. Minta admin menambahkan tahun sebelum mengajukan dokumen.
                            </div>
                        )}

                        <div className="overflow-hidden rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-8">
                        <form onSubmit={submit} encType="multipart/form-data">
                            <div className="mb-6 rounded-lg border border-red-100 bg-red-50/70 p-4">
                                <p className="text-xs font-bold uppercase tracking-wide text-siarsip-terracotta">
                                    Tujuan di direktori Arsip
                                </p>
                                {data.year ? (
                                    <p className="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm font-semibold text-gray-800">
                                        <span>T.A. {data.year}</span>
                                        <span className="text-gray-400">/</span>
                                        <span>{data.type === 'masuk' ? 'Surat Masuk' : 'Surat Keluar'}</span>
                                        <span className="text-gray-400">/</span>
                                        <span className="capitalize">{data.classification}</span>
                                    </p>
                                ) : (
                                    <p className="mt-2 text-sm text-gray-700">
                                        Pilih tahun anggaran untuk menentukan tujuan dokumen.
                                    </p>
                                )}
                                <p className="mt-2 text-xs leading-5 text-gray-600">
                                    Dokumen yang dikirim akan menunggu persetujuan admin sebelum tampil di Arsip.
                                </p>
                            </div>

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
                                    <SelectInput
                                        id="year"
                                        name="year"
                                        label="Tahun Anggaran"
                                        value={data.year}
                                        onChange={(e) => setData('year', e.target.value)}
                                        required
                                        options={[
                                            { value: '', label: 'Pilih Tahun Anggaran', disabled: true },
                                            ...archiveYears.map((year) => ({
                                                value: year.year,
                                                label: `T.A. ${year.year} - ${year.title}`,
                                            })),
                                        ]}
                                    />
                                    <InputError message={errors.year} className="mt-2" />
                                </div>

                                {/* Tipe Surat */}
                                <div>
                                    <SelectInput
                                        id="type"
                                        name="type"
                                        label="Tipe Surat"
                                        value={data.type}
                                        onChange={(e) => setData('type', e.target.value)}
                                        required
                                        options={[
                                            { value: 'masuk', label: 'Surat Masuk' },
                                            { value: 'keluar', label: 'Surat Keluar' },
                                        ]}
                                    />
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
                                            <p className="text-xs text-gray-500">PDF, DOC/DOCX, XLS/XLSX, PPT/PPTX, JPG/JPEG, PNG (maks. 50 MB)</p>
                                            <p className="mt-1 text-xs text-gray-500">Kompres file terlebih dahulu jika ukurannya lebih besar. File tidak dikompres otomatis.</p>
                                            {data.file && (
                                                <p className="mt-2 text-sm font-semibold text-siarsip-terracotta">{data.file.name}</p>
                                            )}
                                        </div>
                                        <input 
                                            id="file-upload" 
                                            type="file" 
                                            className="hidden" 
                                            accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png"
                                            onChange={handleFileChange}
                                        />
                                    </label>
                                </div>
                                <InputError message={errors.file} className="mt-2" />
                            </div>

                            <div className="flex items-center justify-end">
                                <PrimaryButton className="ml-4 !bg-siarsip-terracotta hover:!bg-siarsip-terracottaDark focus:!ring-siarsip-terracotta" disabled={processing || archiveYears.length === 0 || Boolean(errors.file)}>
                                    {processing ? 'Mengirim...' : 'Kirim untuk persetujuan'}
                                </PrimaryButton>
                            </div>
                        </form>
                    </div>
                    </div>
                </div>
            </div>
        </>
    );
}
