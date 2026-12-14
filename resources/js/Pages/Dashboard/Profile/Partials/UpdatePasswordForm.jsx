import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import VisibilityOffRoundedIcon from '@mui/icons-material/VisibilityOffRounded';
import VisibilityRoundedIcon from '@mui/icons-material/VisibilityRounded';
import { Transition } from '@headlessui/react';
import { useForm } from '@inertiajs/react';
import { useRef, useState } from 'react';

export default function UpdatePasswordForm({ className = '' }) {
    const passwordInput = useRef();
    const currentPasswordInput = useRef();
    const [visiblePasswords, setVisiblePasswords] = useState({
        current_password: false,
        password: false,
        password_confirmation: false,
    });

    const {
        data,
        setData,
        errors,
        put,
        reset,
        processing,
        recentlySuccessful,
    } = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const updatePassword = (e) => {
        e.preventDefault();

        put(route('password.update'), {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                setVisiblePasswords({
                    current_password: false,
                    password: false,
                    password_confirmation: false,
                });
            },
            onError: (errors) => {
                if (errors.password) {
                    reset('password', 'password_confirmation');
                    passwordInput.current.focus();
                }

                if (errors.current_password) {
                    reset('current_password');
                    currentPasswordInput.current.focus();
                }

                setVisiblePasswords({
                    current_password: false,
                    password: false,
                    password_confirmation: false,
                });
            },
        });
    };

    const togglePasswordVisibility = (field) => {
        setVisiblePasswords((currentVisibility) => ({
            ...currentVisibility,
            [field]: !currentVisibility[field],
        }));
    };

    const passwordFields = [
        {
            key: 'current_password',
            label: 'Current Password',
            autoComplete: 'current-password',
            inputRef: currentPasswordInput,
        },
        {
            key: 'password',
            label: 'New Password',
            autoComplete: 'new-password',
            inputRef: passwordInput,
        },
        {
            key: 'password_confirmation',
            label: 'Confirm Password',
            autoComplete: 'new-password',
        },
    ];

    return (
        <section className={className}>
            <header>
                <h2 className="text-lg font-medium text-gray-900">
                    Update Password
                </h2>

                <p className="mt-1 text-sm text-gray-600">
                    Ensure your account is using a long, random password to stay
                    secure.
                </p>
            </header>

            <form onSubmit={updatePassword} className="mt-6 space-y-6">
                {passwordFields.map(({ key, label, autoComplete, inputRef }) => (
                    <div key={key}>
                        <InputLabel htmlFor={key} value={label} />

                        <div className="relative mt-1">
                            <TextInput
                                id={key}
                                ref={inputRef}
                                value={data[key]}
                                onChange={(event) => setData(key, event.target.value)}
                                type={visiblePasswords[key] ? 'text' : 'password'}
                                className="block w-full pr-11"
                                autoComplete={autoComplete}
                            />
                            <button
                                type="button"
                                onClick={() => togglePasswordVisibility(key)}
                                aria-label={visiblePasswords[key] ? 'Hide password' : 'Show password'}
                                aria-pressed={visiblePasswords[key]}
                                className="absolute inset-y-0 right-0 flex w-10 items-center justify-center rounded-r-md text-gray-500 transition-colors hover:text-siarsip-terracotta focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-siarsip-terracotta"
                            >
                                {visiblePasswords[key]
                                    ? <VisibilityOffRoundedIcon fontSize="small" aria-hidden="true" />
                                    : <VisibilityRoundedIcon fontSize="small" aria-hidden="true" />}
                            </button>
                        </div>

                        <InputError message={errors[key]} className="mt-2" />
                    </div>
                ))}

                <div className="flex items-center gap-4">
                    <PrimaryButton disabled={processing}>Save</PrimaryButton>

                    <Transition
                        show={recentlySuccessful}
                        enter="transition ease-in-out"
                        enterFrom="opacity-0"
                        leave="transition ease-in-out"
                        leaveTo="opacity-0"
                    >
                        <p className="text-sm text-gray-600">
                            Saved.
                        </p>
                    </Transition>
                </div>
            </form>
        </section>
    );
}
