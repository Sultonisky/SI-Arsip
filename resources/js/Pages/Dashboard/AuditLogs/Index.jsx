import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import TablePagination from '@/Components/Dashboard/TablePagination';
import InputError from '@/Components/InputError';
import Modal from '@/Components/Modal';

const numberFormatter = new Intl.NumberFormat('id-ID');

export default function Index({ logs, totalCount, filters }) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [selectedLog, setSelectedLog] = useState(null);
    const pageErrors = usePage().props.errors ?? {};

    const applyFilters = (event) => {
        event.preventDefault();

        const query = {};
        if (search.trim()) query.search = search.trim();

        router.get(route('audit-logs.index'), query, {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        });
    };

    const clearFilters = () => {
        setSearch('');
        router.get(route('audit-logs.index'), {}, {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        });
    };

    return (
        <>
            <Head title="Audit Logs" />

            <div className="px-4 pt-3 sm:px-6 lg:px-8">
                <h1 className="text-2xl font-semibold leading-tight tracking-tight text-slate-900">
                    Audit Logs
                </h1>
                <p className="mt-1 text-sm text-gray-600">
                    Riwayat aktivitas web dan perubahan data, tanpa menyimpan nilai sensitif.
                </p>
            </div>

            <div className="px-4 pb-8 pt-6 sm:px-6 lg:px-8">
                <div className="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                    <div className="border-b border-gray-200 bg-gray-50 px-6 py-4">
                        <p className="text-sm text-gray-600">Total aktivitas tercatat</p>
                        <p className="mt-1 text-2xl font-bold text-slate-900">
                            {numberFormatter.format(totalCount)}
                        </p>
                        {search.trim() && (
                            <p className="mt-1 text-sm text-gray-600">
                                Hasil pencarian: {numberFormatter.format(logs.total)}
                            </p>
                        )}
                    </div>

                    <div className="p-6 text-gray-700">
                        <form
                            onSubmit={applyFilters}
                            className="mb-6 flex flex-col items-end gap-3 sm:flex-row"
                        >
                            <label htmlFor="audit-search" className="block w-full">
                                <span className="mb-1.5 block text-sm font-medium text-gray-700">
                                    Cari pengguna, aktivitas, atau data
                                </span>
                                <input
                                    id="audit-search"
                                    type="search"
                                    value={search}
                                    onChange={(event) => setSearch(event.target.value)}
                                    maxLength={100}
                                    className="block w-full rounded-md border-gray-300 bg-white text-gray-900 focus:border-siarsip-terracotta focus:ring-siarsip-terracotta"
                                />
                                <InputError message={pageErrors.search} className="mt-1" />
                            </label>
                            <div className="flex shrink-0 gap-2">
                                <button
                                    type="submit"
                                    className="rounded-md bg-siarsip-terracotta px-4 py-2 text-sm font-medium text-white hover:bg-siarsip-terracottaDark"
                                >
                                    Cari
                                </button>
                                <button
                                    type="button"
                                    onClick={clearFilters}
                                    className="rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                                >
                                    Reset
                                </button>
                            </div>
                        </form>

                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[1100px] divide-y divide-gray-200 text-left text-sm">
                                <thead className="bg-gray-50 text-xs uppercase tracking-wide text-gray-600">
                                    <tr>
                                        <th scope="col" className="px-4 py-3">No.</th>
                                        <th scope="col" className="px-4 py-3">Waktu</th>
                                        <th scope="col" className="px-4 py-3">Pengguna</th>
                                        <th scope="col" className="px-4 py-3">Aktivitas</th>
                                        <th scope="col" className="px-4 py-3">Data</th>
                                        <th scope="col" className="px-4 py-3">Alamat IP</th>
                                        <th scope="col" className="px-4 py-3">Status</th>
                                        <th scope="col" className="px-4 py-3">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100">
                                    {logs.data.map((log) => (
                                        <tr key={log.id} className="text-gray-700">
                                            <td className="px-4 py-3 font-semibold text-gray-500">
                                                {numberFormatter.format(log.number)}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3">
                                                {log.created_at}
                                            </td>
                                            <td className="px-4 py-3">
                                                {log.actor_name ?? 'Tamu'}
                                            </td>
                                            <td className="break-all px-4 py-3 font-medium text-gray-900">
                                                {log.action}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3">
                                                {log.subject_type
                                                    ? `${log.subject_type} #${log.subject_id}`
                                                    : '—'}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 font-mono text-xs">
                                                {log.ip_address ?? '—'}
                                            </td>
                                            <td className="px-4 py-3">
                                                <span
                                                    className={`inline-flex rounded-full px-2 py-1 text-xs font-semibold ${
                                                        log.status_code < 400
                                                            ? 'bg-green-50 text-green-700'
                                                            : 'bg-red-50 text-red-700'
                                                    }`}
                                                >
                                                    {log.status_code}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3">
                                                <button
                                                    type="button"
                                                    onClick={() => setSelectedLog(log)}
                                                    className="rounded-md border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-700 transition hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-siarsip-terracotta"
                                                >
                                                    Detail
                                                </button>
                                            </td>
                                        </tr>
                                    ))}
                                    {logs.data.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan="8"
                                                className="px-4 py-10 text-center text-gray-500"
                                            >
                                                Tidak ada aktivitas yang cocok.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <TablePagination pagination={logs} />
                </div>
            </div>

            <Modal
                show={selectedLog !== null}
                onClose={() => setSelectedLog(null)}
                maxWidth="2xl"
            >
                {selectedLog && (
                    <div className="bg-white p-6 text-gray-800">
                        <div className="mb-6 flex items-start justify-between gap-4">
                            <div>
                                <h2 className="text-xl font-semibold text-slate-900">
                                    Detail aktivitas #{selectedLog.id}
                                </h2>
                                <p className="mt-1 text-sm text-gray-600">
                                    Rincian aktivitas yang tercatat di sistem.
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setSelectedLog(null)}
                                aria-label="Tutup detail"
                                className="rounded-md px-2 py-1 text-xl leading-none text-gray-500 hover:bg-gray-100 hover:text-gray-800"
                            >
                                ×
                            </button>
                        </div>

                        <dl className="grid gap-4 sm:grid-cols-2">
                            <div className="rounded-lg border border-gray-200 p-3">
                                <dt className="text-xs font-semibold uppercase text-gray-500">Nomor</dt>
                                <dd className="mt-1 font-medium">#{selectedLog.id}</dd>
                            </div>
                            <div className="rounded-lg border border-gray-200 p-3">
                                <dt className="text-xs font-semibold uppercase text-gray-500">Waktu</dt>
                                <dd className="mt-1 font-medium">{selectedLog.created_at}</dd>
                            </div>
                            <div className="rounded-lg border border-gray-200 p-3">
                                <dt className="text-xs font-semibold uppercase text-gray-500">Pengguna</dt>
                                <dd className="mt-1 font-medium">
                                    {selectedLog.actor_name ?? 'Tamu'}
                                    {selectedLog.user_id ? ` (#${selectedLog.user_id})` : ''}
                                </dd>
                            </div>
                            <div className="rounded-lg border border-gray-200 p-3">
                                <dt className="text-xs font-semibold uppercase text-gray-500">Aktivitas</dt>
                                <dd className="mt-1 break-all font-medium">{selectedLog.action}</dd>
                            </div>
                            <div className="rounded-lg border border-gray-200 p-3">
                                <dt className="text-xs font-semibold uppercase text-gray-500">Metode</dt>
                                <dd className="mt-1 font-medium">{selectedLog.method}</dd>
                            </div>
                            <div className="rounded-lg border border-gray-200 p-3">
                                <dt className="text-xs font-semibold uppercase text-gray-500">Sumber</dt>
                                <dd className="mt-1 font-medium">
                                    {selectedLog.method === 'MODEL' ? 'Perubahan model' : 'Request web'}
                                </dd>
                            </div>
                            <div className="rounded-lg border border-gray-200 p-3">
                                <dt className="text-xs font-semibold uppercase text-gray-500">Status respons</dt>
                                <dd className="mt-1 font-medium">{selectedLog.status_code}</dd>
                            </div>
                            <div className="rounded-lg border border-gray-200 p-3 sm:col-span-2">
                                <dt className="text-xs font-semibold uppercase text-gray-500">Data terkait</dt>
                                <dd className="mt-1 break-all font-medium">
                                    {selectedLog.subject_type
                                        ? `${selectedLog.subject_type} #${selectedLog.subject_id}`
                                        : 'Tidak terkait dengan data tertentu'}
                                </dd>
                            </div>
                            <div className="rounded-lg border border-gray-200 p-3 sm:col-span-2">
                                <dt className="text-xs font-semibold uppercase text-gray-500">Kolom berubah</dt>
                                <dd className="mt-1 break-words font-medium">
                                    {selectedLog.changed_fields?.length
                                        ? selectedLog.changed_fields.join(', ')
                                        : 'Tidak ada rincian perubahan kolom'}
                                </dd>
                            </div>
                            <div className="rounded-lg border border-gray-200 p-3">
                                <dt className="text-xs font-semibold uppercase text-gray-500">Alamat IP</dt>
                                <dd className="mt-1 break-all font-mono text-sm">
                                        {selectedLog.ip_address ?? 'Tidak tersedia'}
                                </dd>
                            </div>
                            <div className="rounded-lg border border-gray-200 p-3">
                                <dt className="text-xs font-semibold uppercase text-gray-500">Browser</dt>
                                <dd className="mt-1 break-words font-medium">
                                        {selectedLog.browser
                                            ? `${selectedLog.browser}${selectedLog.browser_version ? ` ${selectedLog.browser_version}` : ''}`
                                            : 'Tidak terdeteksi'}
                                </dd>
                            </div>
                            <div className="rounded-lg border border-gray-200 p-3">
                                <dt className="text-xs font-semibold uppercase text-gray-500">Platform</dt>
                                <dd className="mt-1 break-words font-medium">
                                        {selectedLog.platform
                                            ? `${selectedLog.platform}${selectedLog.platform_version ? ` ${selectedLog.platform_version}` : ''}`
                                            : 'Tidak terdeteksi'}
                                </dd>
                            </div>
                            <div className="rounded-lg border border-gray-200 p-3">
                                <dt className="text-xs font-semibold uppercase text-gray-500">Jenis perangkat</dt>
                                <dd className="mt-1 font-medium">{selectedLog.device_type ?? 'Tidak terdeteksi'}</dd>
                            </div>
                            <div className="rounded-lg border border-gray-200 p-3">
                                <dt className="text-xs font-semibold uppercase text-gray-500">Host perujuk</dt>
                                <dd className="mt-1 break-all font-medium">
                                        {selectedLog.referrer_host ?? 'Tidak tersedia'}
                                </dd>
                            </div>
                            <div className="rounded-lg border border-gray-200 p-3 sm:col-span-2">
                                <dt className="text-xs font-semibold uppercase text-gray-500">ID request</dt>
                                <dd className="mt-1 break-all font-mono text-sm">
                                        {selectedLog.request_id ?? 'Tidak tersedia'}
                                </dd>
                            </div>
                            <div className="rounded-lg border border-gray-200 p-3 sm:col-span-2">
                                <dt className="text-xs font-semibold uppercase text-gray-500">User agent</dt>
                                <dd className="mt-1 break-all font-mono text-xs">
                                        {selectedLog.user_agent ?? 'Tidak tersedia'}
                                </dd>
                            </div>
                        </dl>

                        <div className="mt-6 flex justify-end">
                            <button
                                type="button"
                                onClick={() => setSelectedLog(null)}
                                className="rounded-md bg-siarsip-terracotta px-4 py-2 text-sm font-medium text-white hover:bg-siarsip-terracottaDark"
                            >
                                Tutup
                            </button>
                        </div>
                    </div>
                )}
            </Modal>
        </>
    );
}
