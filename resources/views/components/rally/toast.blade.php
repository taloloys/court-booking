{{-- Top-Left SweetAlert-Style Stacked Notification Container with Web Audio Chimes --}}
@php
    $flashedAlert = session('rally_alert');
@endphp
<div
    id="rally-toast-stack"
    data-initial-alert='@json($flashedAlert)'
    role="region"
    aria-label="Notifications"
    aria-live="polite"
    class="no-print pointer-events-none fixed top-4 left-4 z-[100] flex w-[calc(100vw-2rem)] max-w-[380px] flex-col gap-2.5 sm:top-5 sm:left-5"
></div>
