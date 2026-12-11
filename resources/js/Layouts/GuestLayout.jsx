import { Link } from '@inertiajs/react';
import OfflineIndicator from '@/Components/OfflineIndicator';

export default function GuestLayout({ children }) {
    return (
        <div className="relative isolate flex min-h-screen flex-col items-center bg-siarsip-kemhanBrick px-4 py-4">
            <div aria-hidden="true" className="pointer-events-none absolute inset-0 overflow-hidden">
                <div className="absolute -left-32 -top-36 h-80 w-80 rounded-full border border-white/10" />
                <div className="absolute -left-16 -top-20 h-48 w-48 rounded-full border border-white/10" />
                <div className="absolute -bottom-48 -right-32 h-[28rem] w-[28rem] rounded-full border border-white/10" />
                <div className="absolute -bottom-32 -right-16 h-56 w-56 rounded-full border border-white/10" />
            </div>
            <OfflineIndicator />
            <main className="relative z-10 flex w-full flex-1 items-center justify-center">
                <section aria-labelledby="login-heading" className="w-full max-w-md rounded-3xl border border-slate-200 bg-white p-5 shadow-2xl shadow-black/20 sm:p-6">
                    <header className="mb-4 text-center">
                        <Link href="/" className="inline-flex rounded-full focus:outline-none focus-visible:ring-4 focus-visible:ring-siarsip-kemhanBrick/20">
                            <img src="/images/kemenhan.png" alt="Logo Kementerian Pertahanan RI" width="256" height="256" decoding="async" className="h-16 w-auto drop-shadow-sm sm:h-20" />
                        </Link>
                        <p className="mt-3 text-[11px] font-bold uppercase tracking-[0.12em] text-siarsip-kemhanBrick">
                            Kementerian Pertahanan RI
                        </p>
                        <h1 id="login-heading" className="mt-1 text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl">
                            Sistem Informasi Arsip
                        </h1>
                    </header>

                    {children}
                </section>
            </main>
            <div className="relative z-10 mt-4 w-full max-w-md shrink-0 text-center text-xs font-medium text-slate-300 sm:text-sm">
                &copy; {new Date().getFullYear()} Kementerian Pertahanan Republik Indonesia
            </div>
        </div>
    );
}
