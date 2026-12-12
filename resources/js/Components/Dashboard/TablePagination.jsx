import { router } from '@inertiajs/react';
import { Pagination } from '@mui/material';

export default function TablePagination({ pagination }) {
    if (!pagination || pagination.total === 0) {
        return null;
    }

    const goToPage = (_event, page) => {
        const url = new URL(window.location.href);
        url.searchParams.set('page', String(page));

        router.visit(url.toString(), {
            preserveScroll: true,
            preserveState: true,
        });
    };

    return (
        <div className="flex flex-col gap-3 border-t border-gray-200 px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
            <p className="text-sm text-gray-600" role="status">
                Menampilkan {pagination.from}–{pagination.to} dari {pagination.total} data
            </p>
            <Pagination
                count={pagination.last_page}
                page={pagination.current_page}
                onChange={goToPage}
                size="small"
                color="primary"
                shape="rounded"
                showFirstButton
                showLastButton
                aria-label="Paginasi tabel"
            />
        </div>
    );
}
