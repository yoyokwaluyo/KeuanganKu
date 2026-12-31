<x-filament-panels::page.simple heading="" subheading="">
    <style>
        /* Reset container luar bawaan Filament */
        .fi-simple-header {
            display: none !important;
        }

        .fi-simple-main-ctn {
            width: 100% !important;
            min-height: 100vh !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            padding: 16px !important;
            box-sizing: border-box !important;
        }

        .fi-simple-main {
            max-width: 980px !important;
            width: 100% !important;
            padding: 0 !important;
            margin: 0 auto !important;
            background: transparent !important;
            box-shadow: none !important;
            border: none !important;
            --tw-ring-shadow: none !important;
        }

        /* Card Wrapper */
        .mc-login-wrapper {
            width: 100%;
            max-width: 440px;
            margin: 0 auto;
            overflow: hidden;
            border-radius: 18px;
            border: 1px solid #e5e7eb;
            background: #ffffff;
            box-shadow: 0 20px 45px -15px rgba(15, 23, 42, 0.14);
            box-sizing: border-box;
            transition: background-color 0.2s ease, border-color 0.2s ease;
        }

        .dark .mc-login-wrapper {
            border-color: rgba(255, 255, 255, 0.1);
            background: #18181b;
            box-shadow: 0 24px 50px -15px rgba(0, 0, 0, 0.55);
        }

        .mc-login-grid {
            display: grid;
            grid-template-columns: 1fr;
        }

        /* Panel Branding (Tersembunyi di HP) */
        .mc-brand-panel {
            position: relative;
            display: none;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            padding: 36px 40px;
            color: #ffffff;
            background: linear-gradient(145deg, #f59e0b 0%, #d97706 48%, #b45309 100%);
        }

        .dark .mc-brand-panel {
            background: linear-gradient(145deg, #d97706 0%, #b45309 50%, #78350f 100%);
        }

        .mc-circle-top {
            position: absolute;
            right: -75px;
            top: -75px;
            width: 260px;
            height: 260px;
            border-radius: 9999px;
            border: 36px solid rgba(255, 255, 255, 0.10);
            pointer-events: none;
        }

        .mc-circle-bottom {
            position: absolute;
            left: -85px;
            bottom: -95px;
            width: 290px;
            height: 290px;
            border-radius: 9999px;
            border: 40px solid rgba(255, 255, 255, 0.10);
            pointer-events: none;
        }

        .mc-feature-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 14px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.10);
            border: 1px solid rgba(255, 255, 255, 0.14);
            backdrop-filter: blur(6px);
        }

        .dark .mc-feature-item {
            background: rgba(0, 0, 0, 0.18);
            border-color: rgba(255, 255, 255, 0.12);
        }

        .mc-feature-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            flex-shrink: 0;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.18);
            color: #ffffff;
        }

        /* Panel Form */
        .mc-form-panel {
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 28px 22px;
            background: #ffffff;
            transition: background-color 0.2s ease;
        }

        .dark .mc-form-panel {
            background: #18181b;
        }

        .mc-mobile-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 18px;
        }

        .mc-mobile-brand-name {
            font-size: 16px;
            font-weight: 700;
            color: #b45309;
            letter-spacing: -0.01em;
        }

        .dark .mc-mobile-brand-name {
            color: #fbbf24;
        }

        .mc-form-title {
            margin: 0;
            font-size: 26px;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: #111827;
        }

        .dark .mc-form-title {
            color: #f4f4f5;
        }

        .mc-form-subtitle {
            margin: 8px 0 0 0;
            font-size: 14px;
            line-height: 1.5;
            color: #6b7280;
        }

        .dark .mc-form-subtitle {
            color: #a1a1aa;
        }

        .mc-form-footer {
            margin-top: 32px;
            border-top: 1px solid #f3f4f6;
            padding-top: 18px;
            text-align: center;
        }

        .dark .mc-form-footer {
            border-top-color: rgba(255, 255, 255, 0.08);
        }

        .mc-form-footer p {
            margin: 0;
            font-size: 12px;
            color: #9ca3af;
        }

        .dark .mc-form-footer p {
            color: #71717a;
        }

        /* Tablet kecil / HP landscape */
        @media (min-width: 480px) {
            .mc-form-panel {
                padding: 36px 32px;
            }
        }

        /* Desktop & Tablet Besar (2 Kolom) */
        @media (min-width: 768px) {
            html,
            body {
                height: 100vh !important;
                overflow: hidden !important;
            }

            .fi-simple-layout {
                height: 100vh !important;
                overflow: hidden !important;
            }

            .mc-login-wrapper {
                max-width: 980px;
                border-radius: 20px;
            }

            .mc-login-grid {
                grid-template-columns: 1.05fr 0.95fr;
                min-height: 520px;
                max-height: calc(100vh - 32px);
            }

            .mc-brand-panel {
                display: flex;
            }

            .mc-form-panel {
                padding: 40px 44px;
            }

            .mc-mobile-brand {
                display: none;
            }
        }
    </style>

    <div class="mc-login-wrapper">
        <div class="mc-login-grid">

            {{-- LEFT: BRANDING --}}
            <div class="mc-brand-panel">
                <div class="mc-circle-top"></div>
                <div class="mc-circle-bottom"></div>

                <div style="position: relative; z-index: 2;">
                    <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 36px;">
                        <div style="display: flex; align-items: center; justify-content: center; width: 48px; height: 48px; border-radius: 14px; background: rgba(255, 255, 255, 0.22); font-size: 24px; font-weight: 800; box-shadow: 0 4px 12px rgba(0,0,0,0.08);">
                            K
                        </div>
                        <div>
                            <div style="font-size: 22px; font-weight: 700; letter-spacing: -0.02em; line-height: 1.2;">
                                KeuanganKu
                            </div>
                            <div style="font-size: 12px; color: #fef3c7;">
                                Household Finance Management
                            </div>
                        </div>
                    </div>

                    <h1 style="margin: 0; max-width: 360px; font-size: 32px; font-weight: 800; line-height: 1.22; letter-spacing: -0.02em;">
                        Kelola Keuangan Rumah Tangga dengan Lebih Mudah.
                    </h1>

                    <p style="margin: 16px 0 0 0; max-width: 360px; font-size: 14px; line-height: 1.65; color: #fffbeb;">
                        Pantau pemasukan, pengeluaran, anggaran bulanan, rekening, dan target tabungan keluarga dalam satu aplikasi.
                    </p>
                </div>

                <div style="position: relative; z-index: 2; display: flex; flex-direction: column; gap: 12px; margin: 32px 0;">
                    <div class="mc-feature-item">
                        <div class="mc-feature-icon">
                            <x-filament::icon icon="heroicon-o-chart-pie" style="width: 20px; height: 20px;" />
                        </div>
                        <div>
                            <div style="font-size: 14px; font-weight: 600;">Financial Overview</div>
                            <div style="font-size: 12px; color: #fef3c7;">Pantau arus kas & saldo secara menyeluruh.</div>
                        </div>
                    </div>

                    <div class="mc-feature-item">
                        <div class="mc-feature-icon">
                            <x-filament::icon icon="heroicon-o-wallet" style="width: 20px; height: 20px;" />
                        </div>
                        <div>
                            <div style="font-size: 14px; font-weight: 600;">Budget Management</div>
                            <div style="font-size: 12px; color: #fef3c7;">Atur batas anggaran dan realisasi bulanan.</div>
                        </div>
                    </div>

                    <div class="mc-feature-item">
                        <div class="mc-feature-icon">
                            <x-filament::icon icon="heroicon-o-sparkles" style="width: 20px; height: 20px;" />
                        </div>
                        <div>
                            <div style="font-size: 14px; font-weight: 600;">Savings Goals</div>
                            <div style="font-size: 12px; color: #fef3c7;">Rencanakan dan pantau progres target tabungan.</div>
                        </div>
                    </div>
                </div>

                <div style="position: relative; z-index: 2; border-top: 1px solid rgba(255, 255, 255, 0.22); padding-top: 16px; font-size: 12px; color: #fef3c7;">
                    KeuanganKu © {{ date('Y') }}. All rights reserved.
                </div>
            </div>

            {{-- RIGHT: LOGIN FORM --}}
            <div class="mc-form-panel">
                <div style="margin-bottom: 28px;">
                    <div class="mc-mobile-brand">
                        <div style="display: flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 10px; background: #d97706; color: #ffffff; font-weight: 800; font-size: 16px;">
                            K
                        </div>
                        <span class="mc-mobile-brand-name">
                            KeuanganKu
                        </span>
                    </div>

                    <h2 class="mc-form-title">
                        Selamat Datang
                    </h2>
                    <p class="mc-form-subtitle">
                        Silakan masuk menggunakan email dan password Anda.
                    </p>
                </div>

                <form wire:submit="authenticate" style="display: flex; flex-direction: column; gap: 22px;">
                    {{ $this->form }}

                    <x-filament::button
                        type="submit"
                        color="primary"
                        size="lg"
                        style="width: 100%; margin-top: 6px;"
                        icon="heroicon-m-arrow-right"
                        icon-position="after"
                    >
                        Masuk ke KeuanganKu
                    </x-filament::button>
                </form>

                <div class="mc-form-footer">
                    <p>
                        Akses keuangan rumah tangga Anda, dalam satu aplikasi.
                    </p>
                </div>
            </div>

        </div>
    </div>
</x-filament-panels::page.simple>