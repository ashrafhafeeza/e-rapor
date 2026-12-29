@props(['context' => []])

<section class="academic-period-indicator" aria-label="Periode akademik aktif">
    <span class="academic-period-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none">
            <rect x="3.5" y="5" width="17" height="15.5" rx="2.5"></rect>
            <path d="M7.5 3.5v3M16.5 3.5v3M3.5 9.5h17M8 13h3m2 0h3m-8 3.5h3"></path>
        </svg>
    </span>
    <div class="academic-period-value-group">
        <span class="academic-period-label">Tahun ajaran</span>
        <span class="academic-period-value">{{ $context['tahun_ajaran'] ?? 'Belum aktif' }}</span>
    </div>
    <span class="academic-period-divider" aria-hidden="true"></span>
    <div class="academic-period-value-group">
        <span class="academic-period-label">Semester</span>
        <span class="academic-period-value">{{ $context['semester'] ?? 'Belum aktif' }}</span>
    </div>
    @if ($context['has_multiple'] ?? false)
        <span class="academic-period-note">Menyesuaikan sekolah</span>
    @endif
</section>