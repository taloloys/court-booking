<div
    @if ($isOpen) wire:poll.3s.visible @else wire:poll.5s.visible @endif
    class="no-print fixed right-4 bottom-20 z-50 sm:right-6 lg:bottom-6"
>
    @if ($isOpen)
        <div
            class="flex h-[min(560px,78dvh)] w-[min(400px,calc(100vw-2rem))] flex-col overflow-hidden rounded-[24px] border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-float)]"
            role="dialog"
            aria-label="Owner Messages"
        >
            {{-- Header --}}
            <div class="flex items-center justify-between gap-2 bg-myres-ink-deep px-4 py-3 text-white">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="h-2 w-2 shrink-0 rounded-full bg-myres-accent-light"></span>
                        <h3 class="truncate font-display text-sm font-bold">Messages</h3>
                        @if ($unreadCount > 0)
                            <span class="rounded-full bg-red-600 px-2 py-0.5 font-mono text-[10px] font-bold text-white tabular-nums">{{ $unreadCount }}</span>
                        @endif
                    </div>
                    <p class="mt-0.5 truncate text-[11px] text-myres-on-dark-muted">{{ $business->name }}</p>
                </div>
                <div class="flex items-center gap-1">
                    <a href="{{ route('owner.messages') }}" class="rounded-lg px-2 py-1 text-[11px] font-semibold text-myres-accent-light hover:bg-white/10">Full View</a>
                    <button
                        type="button"
                        wire:click="toggleChat"
                        class="inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-xl text-white/80 transition hover:bg-white/10 hover:text-white"
                        aria-label="Minimize chat"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 10h10"/></svg>
                    </button>
                </div>
            </div>

            {{-- Channel Switcher --}}
            <div class="grid grid-cols-2 gap-1 border-b border-myres-border bg-myres-subtle p-1.5">
                <button
                    type="button"
                    wire:click="setTab('customers')"
                    class="min-h-9 cursor-pointer rounded-lg px-2 text-xs font-bold transition {{ $activeTab === 'customers' ? 'bg-myres-accent text-white' : 'text-myres-charcoal hover:text-myres-ink' }}"
                >
                    Customers ({{ $customerThreads->count() }})
                </button>
                <button
                    type="button"
                    wire:click="setTab('admin_support')"
                    class="min-h-9 cursor-pointer rounded-lg px-2 text-xs font-bold transition {{ $activeTab === 'admin_support' ? 'bg-myres-accent text-white' : 'text-myres-charcoal hover:text-myres-ink' }}"
                >
                    Super Admin
                </button>
            </div>

            @if ($activeTab === 'customers' && $customerThreads->isNotEmpty())
                <div class="flex gap-1.5 overflow-x-auto border-b border-myres-border bg-myres-surface px-3 py-2">
                    @foreach ($customerThreads as $t)
                        @php
                            $tLatest = $t->messages->first();
                            $tUnread = $tLatest !== null
                                && ! in_array($tLatest->sender_type, [\App\Models\ChatMessage::SENDER_BUSINESS_OWNER, \App\Models\ChatMessage::SENDER_BUSINESS_STAFF], true)
                                && ($t->owner_last_read_at === null || $t->last_message_at?->greaterThan($t->owner_last_read_at));
                        @endphp
                        <button
                            type="button"
                            wire:key="ow-pill-{{ $t->id }}"
                            wire:click="selectThread({{ $t->id }})"
                            class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-full border px-3 py-1 text-[11px] font-bold transition {{ $selectedThreadId === $t->id ? 'border-myres-accent bg-myres-accent-soft text-myres-accent' : 'border-myres-border bg-myres-subtle text-myres-charcoal' }}"
                        >
                            <span>{{ $t->guest_name ?: 'Guest' }}</span>
                            @if ($tUnread)
                                <span class="h-2 w-2 rounded-full bg-myres-accent"></span>
                            @endif
                        </button>
                    @endforeach
                </div>
            @endif

            {{-- Messages --}}
            <div
                x-data="{ scrollBottom() { this.$el.scrollTop = this.$el.scrollHeight; } }"
                x-init="scrollBottom()"
                x-on:owner-widget-sent.window="setTimeout(() => scrollBottom(), 60)"
                class="flex-1 space-y-2.5 overflow-y-auto bg-myres-canvas p-3.5"
            >
                @if ($activeThread && $messages->isNotEmpty())
                    @foreach ($messages as $msg)
                        @php
                            $isOwn = in_array($msg->sender_type, [\App\Models\ChatMessage::SENDER_BUSINESS_OWNER, \App\Models\ChatMessage::SENDER_BUSINESS_STAFF], true);
                        @endphp
                        <div wire:key="ow-msg-{{ $msg->id }}" class="flex flex-col {{ $isOwn ? 'items-end' : 'items-start' }}">
                            <div class="max-w-[85%] rounded-2xl px-3.5 py-2 text-xs leading-relaxed {{ $isOwn ? 'bg-myres-accent text-white' : 'border border-myres-border bg-myres-surface text-myres-charcoal' }}">
                                <div class="mb-0.5 flex items-center gap-1.5 text-[10px] font-bold {{ $isOwn ? 'text-white/85' : 'text-myres-accent' }}">
                                    <span>{{ $msg->sender_name }}</span>
                                    <span class="font-mono font-normal opacity-75">{{ $msg->created_at?->timezone('Asia/Manila')->format('g:i A') }}</span>
                                </div>
                                <p class="whitespace-pre-wrap break-words">{{ $msg->body }}</p>
                            </div>
                        </div>
                    @endforeach
                @else
                    <div class="rounded-2xl border border-myres-border bg-myres-surface p-4 text-center text-xs text-myres-muted">
                        {{ $activeTab === 'admin_support' ? 'Message Super Admin directly for platform support.' : 'No customer messages yet.' }}
                    </div>
                @endif
            </div>

            {{-- Composer --}}
            @if ($activeThread || $activeTab === 'admin_support')
                <form wire:submit="sendReply" class="border-t border-myres-border bg-myres-surface p-3 space-y-2">
                    @if ($errorMessage)
                        <p class="rounded-xl bg-slot-danger-bg px-3 py-1.5 text-[11px] font-semibold text-slot-danger-fg">{{ $errorMessage }}</p>
                    @endif
                    <div class="flex items-end gap-2">
                        <textarea
                            rows="1"
                            wire:model="replyBody"
                            placeholder="Write a reply..."
                            required
                            maxlength="1000"
                            class="min-h-11 max-h-24 flex-1 resize-none rounded-xl border border-myres-border bg-myres-subtle px-3 py-2.5 text-xs text-myres-charcoal placeholder:text-myres-muted focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                        ></textarea>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="sendReply"
                            class="inline-flex min-h-11 shrink-0 cursor-pointer items-center justify-center rounded-xl bg-myres-accent px-4 text-xs font-bold text-white transition hover:bg-myres-accent-hover disabled:opacity-50"
                        >
                            Send
                        </button>
                    </div>
                </form>
            @endif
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
            <span>Messages</span>
            <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full px-1.5 font-mono text-[10px] font-extrabold tabular-nums {{ $unreadCount > 0 ? 'bg-red-600 text-white shadow-xs' : 'bg-white/20 text-white' }}">
                {{ $unreadCount }}
            </span>
        </button>
    @endif
</div>
