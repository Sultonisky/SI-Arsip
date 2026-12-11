import { Link } from '@inertiajs/react';

export default function TablePagination({ pagination }) {
    if (!pagination || pagination.total === 0) {
        return null;
    }

    return (
        <div className="flex flex-col gap-3 border-t border-gray-200 px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
            <p className="text-sm text-gray-600" role="status">
                Menampilkan {pagination.from}–{pagination.to} dari {pagination.total} data
            </p>
            <nav className="flex items-center gap-2" aria-label="Paginasi tabel">
                {pagination.previous_page_url ? (
                    <Link
                        href={pagination.previous_page_url}
                        preserveScroll
                        preserveState
                        className="rounded-md border border-gray-300 px-3 py-1.5 text-sm text-gray-700 transition hover:bg-gray-100"
                    >
                        Sebelumnya
                    </Link>
                ) : (
                    <span
                        aria-disabled="true"
                        className="rounded-md border border-gray-200 px-3 py-1.5 text-sm text-gray-400"
                    >
                        Sebelumnya
                    </span>
                )}
                <span className="whitespace-nowrap px-2 text-sm text-gray-600">
                    Halaman {pagination.current_page} dari {pagination.last_page}
                </span>
                {pagination.next_page_url ? (
                    <Link
                        href={pagination.next_page_url}
                        preserveScroll
                        preserveState
                        className="rounded-md border border-gray-300 px-3 py-1.5 text-sm text-gray-700 transition hover:bg-gray-100"
                    >
                        Berikutnya
                    </Link>
                ) : (
                    <span
                        aria-disabled="true"
                        className="rounded-md border border-gray-200 px-3 py-1.5 text-sm text-gray-400"
                    >
                        Berikutnya
                    </span>
                )}
            </nav>
        </div>
    );
}
