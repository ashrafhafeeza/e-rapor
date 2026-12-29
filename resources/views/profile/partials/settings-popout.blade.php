@php
    $profilePhotoUrl = $user->foto_profil
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($user->foto_profil)
        : null;
    $profileErrors = $errors->hasAny(['nama', 'email', 'foto_profil']);
    $passwordErrors = $errors->getBag('updatePassword')->isNotEmpty();
    $deletionErrors = $errors->getBag('userDeletion')->isNotEmpty();
    $activeTab = $deletionErrors
        ? 'delete'
        : ($passwordErrors || session('status') === 'password-updated' ? 'password' : 'profile');
    $shouldAutoOpen = $profileErrors
        || $passwordErrors
        || $deletionErrors;
@endphp

<div
    class="modal fade"
    id="profileSettingsModal"
    tabindex="-1"
    aria-labelledby="profileSettingsModalLabel"
    aria-hidden="true"
    data-auto-open="{{ $shouldAutoOpen ? 'true' : 'false' }}"
>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header align-items-start border-0 px-4 pb-0 pt-4">
                <div>
                    <h2 class="modal-title fs-5 fw-semibold" id="profileSettingsModalLabel">Pengaturan akun</h2>
                    <p class="mb-0 mt-1 small text-secondary">Kelola profil, keamanan, dan akun Anda.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body px-4 py-4">
                <ul class="nav nav-tabs mb-4" id="profileSettingsTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button
                            class="nav-link {{ $activeTab === 'profile' ? 'active' : '' }}"
                            id="profile-settings-profile-tab"
                            data-bs-toggle="tab"
                            data-bs-target="#profile-settings-profile"
                            type="button"
                            role="tab"
                            aria-controls="profile-settings-profile"
                            aria-selected="{{ $activeTab === 'profile' ? 'true' : 'false' }}"
                        >Profil</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button
                            class="nav-link {{ $activeTab === 'password' ? 'active' : '' }}"
                            id="profile-settings-password-tab"
                            data-bs-toggle="tab"
                            data-bs-target="#profile-settings-password"
                            type="button"
                            role="tab"
                            aria-controls="profile-settings-password"
                            aria-selected="{{ $activeTab === 'password' ? 'true' : 'false' }}"
                        >Ganti password</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button
                            class="nav-link {{ $activeTab === 'delete' ? 'active' : '' }}"
                            id="profile-settings-delete-tab"
                            data-bs-toggle="tab"
                            data-bs-target="#profile-settings-delete"
                            type="button"
                            role="tab"
                            aria-controls="profile-settings-delete"
                            aria-selected="{{ $activeTab === 'delete' ? 'true' : 'false' }}"
                        >Hapus akun</button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div
                        class="tab-pane fade {{ $activeTab === 'profile' ? 'show active' : '' }}"
                        id="profile-settings-profile"
                        role="tabpanel"
                        aria-labelledby="profile-settings-profile-tab"
                        tabindex="0"
                    >
                        @include('profile.partials.update-profile-information-form', [
                            'bootstrapModal' => true,
                            'compact' => true,
                            'profilePhotoUrl' => $profilePhotoUrl,
                            'user' => $user,
                        ])
                    </div>
                    <div
                        class="tab-pane fade {{ $activeTab === 'password' ? 'show active' : '' }}"
                        id="profile-settings-password"
                        role="tabpanel"
                        aria-labelledby="profile-settings-password-tab"
                        tabindex="0"
                    >
                        @include('profile.partials.update-password-form', ['bootstrapModal' => true])
                    </div>
                    <div
                        class="tab-pane fade {{ $activeTab === 'delete' ? 'show active' : '' }}"
                        id="profile-settings-delete"
                        role="tabpanel"
                        aria-labelledby="profile-settings-delete-tab"
                        tabindex="0"
                    >
                        @include('profile.partials.delete-user-form', ['bootstrapModal' => true])
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
