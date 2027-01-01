<div
    @if ($isOpen) wire:poll.3s.visible @else wire:poll.5s.visible @endif
    class="{{ $inline ? 'w-full' : 'no-print fixed right-4 bottom-20 z-50 sm:right-6 lg:bottom-6' }}"
>
    @if ($isOpen)
        <div
            class="flex flex-col overflow-hidden rounded-[20px] border border-myres-border bg-myres-surface {{ $inline ? 'h-[350px] w-full' : 'h-[min(520px,80dvh)] w-[min(370px,calc(100vw-2rem))] rounded-[24px] shadow-[var(--shadow-myres-float)]' }}"
            role="{{ $inline ? 'region' : 'dialog' }}"
            aria-label="Chat with {{ $businessName }}"
        >
            {{-- Header --}}
            <div class="flex items-center justify-between gap-3 bg-myres-ink-deep px-4 py-3 text-white">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="h-2 w-2 shrink-0 rounded-full bg-myres-accent-light"></span>
                        <h3 class="truncate font-display text-sm font-bold">{{ $inline ? 'Direct Chat' : $businessName }}</h3>
                    </div>
                    <p class="mt-0.5 text-[11px] text-myres-on-dark-muted">Direct chat with owner &amp; staff</p>
                </div>
                @if (! $inline)
                    <button
                        type="button"
                        wire:click="toggleChat"
                        class="inline-flex h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-xl text-white/80 transition hover:bg-white/10 hover:text-white"
                        aria-label="Minimize chat"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 10h10"/></svg>
                    </button>
                @endif
            </div>

            {{-- Messages --}}
            <div
                id="public-chat-scroll-{{ $businessId }}"
                x-data="{ scrollBottom() { this.$el.scrollTop = this.$el.scrollHeight; } }"
                x-init="scrollBottom()"
                x-on:chat-message-sent.window="setTimeout(() => scrollBottom(), 60)"
                class="flex-1 space-y-2.5 overflow-y-auto bg-myres-canvas p-3.5"
            >
                @if ($messages->isEmpty())
                    <div class="rounded-2xl border border-myres-border bg-myres-surface p-4 text-center">
                        <p class="text-xs font-bold text-myres-ink">Ask {{ $businessName }} anything</p>
                        <p class="mt-1 text-[11px] leading-relaxed text-myres-muted">
                            Inquire about court availability, equipment rentals, or payment verification.
                        </p>
                    </div>
                @else
                    @foreach ($messages as $msg)
                        @php $isStaff = $msg->isFromStaffOrAdmin(); @endphp
                        <div wire:key="pub-msg-{{ $msg->id }}" class="flex flex-col {{ $isStaff ? 'items-start' : 'items-end' }}">
                            <div class="max-w-[85%] rounded-2xl px-3.5 py-2.5 text-xs leading-relaxed {{ $isStaff ? 'border border-myres-border bg-myres-surface text-myres-charcoal' : 'bg-myres-accent text-white' }}">
                                <div class="mb-0.5 flex items-center gap-1.5 text-[10px] font-bold {{ $isStaff ? 'text-myres-accent' : 'text-white/85' }}">
                                    <span>{{ $isStaff ? $msg->sender_name : 'You' }}</span>
                                    <span class="font-mono font-normal opacity-75">{{ $msg->created_at?->timezone('Asia/Manila')->format('g:i A') }}</span>
                                </div>
                                <p class="whitespace-pre-wrap break-words">{{ $msg->body }}</p>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>

            {{-- Composer --}}
            <form wire:submit="sendMessage" class="border-t border-myres-border bg-myres-surface p-3 space-y-2">
                @if ($chatError)
                    <p class="rounded-xl bg-slot-danger-bg px-3 py-1.5 text-[11px] font-semibold text-slot-danger-fg">{{ $chatError }}</p>
                @endif

                @if ($thread === null)
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <input
                                type="text"
                                wire:model="guestName"
                                placeholder="Your Name *"
                                required
                                maxlength="120"
                                class="min-h-10 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs text-myres-charcoal placeholder:text-myres-muted focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                            >
                            @error('guestName') <p class="mt-0.5 text-[10px] font-semibold text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <input
                                type="tel"
                                inputmode="numeric"
                                wire:model="guestPhone"
                                placeholder="09XXXXXXXXX *"
                                required
                                maxlength="20"
                                class="min-h-10 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-xs text-myres-charcoal placeholder:text-myres-muted focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                            >
                            @error('guestPhone') <p class="mt-0.5 text-[10px] font-semibold text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @endif

                <div class="flex items-end gap-2">
                    <textarea
                        rows="1"
                        wire:model="messageBody"
                        placeholder="Type your message..."
                        required
                        maxlength="1000"
                        class="min-h-11 max-h-24 flex-1 resize-none rounded-xl border border-myres-border bg-myres-subtle px-3 py-2.5 text-xs text-myres-charcoal placeholder:text-myres-muted focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                    ></textarea>
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:target="sendMessage"
                        class="inline-flex min-h-11 shrink-0 cursor-pointer items-center justify-center rounded-xl bg-myres-accent px-4 text-xs font-bold text-white transition hover:bg-myres-accent-hover disabled:opacity-50"
                    >
                        Send
                    </button>
                </div>
                @error('messageBody') <p class="text-[10px] font-semibold text-slot-danger-fg">{{ $message }}</p> @enderror
            </form>
        </div>
    @else
        <button
            type="button"
            wire:click="toggleChat"
            class="inline-flex min-h-12 cursor-pointer items-center gap-2.5 rounded-full bg-myres-accent px-5 py-3 text-xs font-bold text-white shadow-[var(--shadow-myres-float)] transition hover:bg-myres-accent-hover active:scale-[0.98] {{ $unreadCount > 0 ? 'myres-chat-attention ring-4 ring-myres-accent/35' : '' }}"
        >
            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
            </svg>
            <span>Chat with Us</span>
            <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full px-1.5 font-mono text-[10px] font-extrabold tabular-nums {{ $unreadCount > 0 ? 'bg-red-600 text-white shadow-xs' : 'bg-white/20 text-white' }}">
                {{ $unreadCount }}
            </span>
        </button>
    @endif
</div>
