import { Head } from '@inertiajs/react';
import DeleteUserForm from './Partials/DeleteUserForm';
import UpdatePasswordForm from './Partials/UpdatePasswordForm';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm';

export default function Edit({ status }) {
    return (
        <>
            <Head title="Profil Akun" />

            <div className="py-8">
                <div className="max-w-4xl px-4 sm:px-6 lg:px-8 space-y-6">
                    
                    {/* Header Section */}
                    <div className="mb-8">
                        <h2 className="text-2xl font-semibold tracking-tight text-slate-900">
                            Pengaturan Profil
                        </h2>
                        <p className="mt-2 text-slate-600 leading-relaxed">
                            Kelola informasi akun Anda dan pengaturan keamanan di bawah ini.
                        </p>
                    </div>

                    <div className="bg-white p-6 shadow-sm sm:rounded-xl border border-gray-200 border-t-4 border-t-siarsip-terracotta">
                        <UpdateProfileInformationForm
                            status={status}
                            className="max-w-xl text-gray-700"
                        />
                    </div>

                    <div className="bg-white p-6 shadow-sm sm:rounded-xl border border-gray-200 border-t-4 border-t-siarsip-terracotta">
                        <UpdatePasswordForm className="max-w-xl text-gray-700" />
                    </div>

                    <div className="bg-white p-6 shadow-sm sm:rounded-xl border border-gray-200 border-t-4 border-t-gray-600">
                        <DeleteUserForm className="max-w-xl text-gray-700" />
                    </div>
                </div>
            </div>
        </>
    );
}
