import { useState } from 'react';
import Checkbox from '@/Components/Checkbox';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Login({ status, canResetPassword }) {
    const [showPassword, setShowPassword] = useState(false);
    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const submit = (e) => {
        e.preventDefault();

        post(route('login'), {
            onFinish: () => reset('password'),
        });
    };

    return (
        <GuestLayout>
            <Head title="Log in" />

            {status && (
                <div className="mb-4 rounded-lg border border-slate-300 bg-slate-100 p-3 text-sm font-medium text-slate-900" role="status">
                    {status}
                </div>
            )}

            <form onSubmit={submit} className="space-y-3">
                <div>
                    <InputLabel htmlFor="email" value="Email atau NRP / NIP" className="font-semibold text-slate-700" />

                    <TextInput
                        id="email"
                        type="text"
                        name="email"
                        value={data.email}
                        placeholder="Email atau NRP / NIP"
                        className="mt-1 block h-12 w-full !rounded-xl border-slate-300 bg-slate-100 px-4 text-base text-slate-900 shadow-sm transition-colors placeholder:text-slate-500 focus:ring-2 focus:!border-siarsip-kemhanBrick focus:!ring-siarsip-kemhanBrick/20 sm:text-sm"
                        autoComplete="username"
                        isFocused={true}
                        onChange={(e) => setData('email', e.target.value)}
                    />

                    <InputError message={errors.email} className="mt-2 font-medium !text-siarsip-terracottaDark" />
                </div>

                <div>
                    <InputLabel htmlFor="password" value="Password" className="font-semibold text-slate-700" />

                    <div className="relative mt-1">
                        <TextInput
                            id="password"
                            type={showPassword ? 'text' : 'password'}
                            name="password"
                            value={data.password}
                            className="block h-12 w-full !rounded-xl border-slate-300 bg-slate-100 px-4 pe-12 text-base text-slate-900 shadow-sm transition-colors placeholder:text-slate-500 focus:ring-2 focus:!border-siarsip-kemhanBrick focus:!ring-siarsip-kemhanBrick/20 sm:text-sm"
                            autoComplete="current-password"
                            onChange={(e) => setData('password', e.target.value)}
                        />
                        <button
                            type="button"
                            onClick={() => setShowPassword((isPasswordVisible) => !isPasswordVisible)}
                            aria-label={showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}
                            aria-pressed={showPassword}
                            className="absolute inset-y-0 end-0 flex w-12 items-center justify-center rounded-e-xl text-slate-500 transition-colors hover:text-siarsip-kemhanBrick focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-siarsip-kemhanBrick/30"
                        >
                            <svg
                                aria-hidden="true"
                                className="h-5 w-5"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="1.75"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                />
                                <circle cx="12" cy="12" r="2.5" />
                                {showPassword && (
                                    <path d="m4 4 16 16" strokeLinecap="round" />
                                )}
                            </svg>
                        </button>
                    </div>

                    <InputError message={errors.password} className="mt-2 font-medium !text-siarsip-terracottaDark" />
                </div>

                <div className="flex items-center justify-between gap-3">
                    <label className="flex items-center gap-2.5">
                        <Checkbox
                            name="remember"
                            checked={data.remember}
                            className="!border-slate-400 !text-siarsip-kemhanBrick focus:!ring-siarsip-kemhanBrick/20 focus:!ring-offset-white"
                            onChange={(e) =>
                                setData('remember', e.target.checked)
                            }
                        />
                        <span className="text-sm font-medium text-slate-700">
                            Remember me
                        </span>
                    </label>

                    {canResetPassword && (
                        <Link
                            href={route('password.request')}
                            className="rounded text-sm font-medium text-siarsip-kemhanBrick transition-colors hover:text-siarsip-kemhanBrickHover hover:underline hover:underline-offset-4 focus:outline-none focus-visible:ring-2 focus-visible:ring-siarsip-kemhanBrick/20 focus-visible:ring-offset-2 focus-visible:ring-offset-white"
                        >
                            Forgot your password?
                        </Link>
                    )}
                </div>

                <PrimaryButton className="w-full !rounded-xl !bg-siarsip-kemhanBrick !text-white !shadow-none transition-transform hover:-translate-y-0.5 hover:!bg-siarsip-kemhanBrick focus:!bg-siarsip-kemhanBrick active:translate-y-0 active:!bg-siarsip-kemhanBrick focus:!ring-slate-500 focus:!ring-offset-white" disabled={processing} loading={processing}>
                    {processing ? 'Memproses...' : 'Log in'}
                </PrimaryButton>
            </form>
        </GuestLayout>
    );
}
