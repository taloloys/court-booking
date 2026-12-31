@props([
    'account' => null,
    'method',
    'businessName' => null,
    'qrUrl' => null,
    'compact' => false,
])

@php
    $channelLabel = trim((string) ($account['channel_label'] ?? $method->shortLabel()));
    $bankName = trim((string) ($account['bank_name'] ?? ''));
    $accountName = trim((string) ($account['account_name'] ?? ''));
    $accountNumber = trim((string) ($account['account_number'] ?? ''));
    $copyNumber = preg_replace('/\D+/', '', $accountNumber) ?: $accountNumber;
    $cleanBusinessName = trim((string) ($businessName ?? ''));
    $hasQr = is_string($qrUrl) && trim($qrUrl) !== '';
    $hasAnyDetail = $bankName !== '' || $accountName !== '' || $accountNumber !== '' || $hasQr;
    $nameDiffersFromStore = $accountName !== ''
        && $cleanBusinessName !== ''
        && mb_strtolower($accountName) !== mb_strtolower($cleanBusinessName);
    $numberLabel = $method->usesBankAccountNumber() ? 'Account / Mobile #' : 'Mobile #';
@endphp

@if ($hasAnyDetail)
    <div {{ $attributes->merge([
        'class' => $compact
            ? 'rounded-xl border border-myres-border bg-myres-subtle p-3.5'
            : 'rounded-xl border border-myres-border bg-myres-surface p-4 sm:p-5',
    ]) }}>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="{{ $compact ? 'text-[11px] font-bold tracking-wide text-myres-muted uppercase' : 'text-xs font-bold tracking-wide text-myres-muted uppercase' }}">
                Send {{ $channelLabel }} Payment To
            </div>
            @if ($bankName !== '')
                <span class="inline-flex items-center rounded-full bg-myres-accent-soft px-2.5 py-0.5 text-[11px] font-bold text-myres-accent">
                    {{ $bankName }}
                </span>
            @endif
        </div>

        <dl class="{{ $compact ? 'mt-2 space-y-2' : 'mt-3 space-y-2.5' }}">
            @if ($bankName !== '')
                <div>
                    <dt class="text-[11px] font-semibold text-myres-muted">Bank</dt>
                    <dd class="{{ $compact ? 'text-xs font-bold text-myres-ink' : 'text-sm font-bold text-myres-ink' }}">
                        {{ $bankName }}
                    </dd>
                </div>
            @endif

            @if ($accountName !== '')
                <div>
                    <dt class="text-[11px] font-semibold text-myres-muted">Registered Account Name</dt>
                    <dd class="{{ $compact ? 'text-sm font-bold text-myres-ink' : 'text-base font-bold text-myres-ink sm:text-lg' }}">
                        {{ $accountName }}
                    </dd>
                </div>
            @endif

            @if ($accountNumber !== '')
                <div>
                    <dt class="text-[11px] font-semibold text-myres-muted">{{ $numberLabel }}</dt>
                    <dd class="mt-0.5 flex flex-wrap items-center justify-between gap-2">
                        <span class="{{ $compact ? 'font-mono text-sm font-bold tracking-wide text-myres-accent tabular-nums' : 'font-mono text-base font-bold tracking-wide text-myres-accent tabular-nums sm:text-lg' }}">
                            {{ $accountNumber }}
                        </span>
                        <button
                            type="button"
                            data-copy-text="{{ $copyNumber }}"
                            data-copy-message="Account number copied!"
                            class="no-print inline-flex {{ $compact ? 'min-h-10 px-3 text-[11px]' : 'min-h-11 px-3.5 text-xs' }} shrink-0 cursor-pointer items-center rounded-lg border border-myres-border bg-myres-surface font-bold text-myres-ink transition hover:border-myres-accent hover:text-myres-accent"
                        >
                            {{ $compact ? 'Copy' : 'Copy Number' }}
                        </button>
                    </dd>
                </div>
            @endif
        </dl>

        @if ($nameDiffersFromStore)
            <p class="{{ $compact ? 'mt-2.5 text-[11px]' : 'mt-3 text-xs' }} rounded-lg border border-myres-border/70 bg-myres-surface/80 px-2.5 py-2 leading-relaxed text-myres-muted">
                Registered account holder for <strong class="font-semibold text-myres-charcoal">{{ $cleanBusinessName }}</strong>. Verify this name in your {{ $method->shortLabel() }} app before sending.
            </p>
        @endif

        @if ($hasQr)
            <div class="mt-3.5 flex flex-col items-center rounded-xl border border-myres-border bg-myres-subtle p-3">
                <img
                    src="{{ $qrUrl }}"
                    alt="{{ $method->shortLabel() }} payment QR for {{ $cleanBusinessName !== '' ? $cleanBusinessName : $channelLabel }}"
                    class="max-h-56 w-auto rounded-lg object-contain"
                    loading="lazy"
                >
                <span class="mt-1.5 text-[11px] font-medium text-myres-muted">
                    Scan this {{ $method->shortLabel() }} QR directly in your app
                </span>
            </div>
        @endif

        @if (trim((string) $slot) !== '')
            <div class="mt-3">
                {{ $slot }}
            </div>
        @endif
    </div>
@endif
