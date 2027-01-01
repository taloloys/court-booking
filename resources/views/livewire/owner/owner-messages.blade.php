<div wire:poll.3s.visible class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold tracking-tight text-myres-ink sm:text-3xl">Messages</h1>
            <p class="mt-0.5 text-sm text-myres-muted">{{ $business->name }} · Real-time customer inquiries &amp; Super Admin support</p>
        </div>

        <div class="inline-flex rounded-xl border border-myres-border bg-myres-surface p-1">
            <button
                type="button"
                wire:click="setTab('customers')"
                class="min-h-10 cursor-pointer rounded-lg px-4 text-xs font-bold transition {{ $activeTab === 'customers' ? 'bg-myres-accent text-white' : 'text-myres-charcoal hover:text-myres-ink' }}"
            >
                Customer Chats ({{ $customerThreads->count() }})
            </button>
            <button
                type="button"
                wire:click="setTab('admin_support')"
                class="min-h-10 cursor-pointer rounded-lg px-4 text-xs font-bold transition {{ $activeTab === 'admin_support' ? 'bg-myres-accent text-white' : 'text-myres-charcoal hover:text-myres-ink' }}"
            >
                Super Admin Support
            </button>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-5 lg:grid-cols-12">
        @if ($activeTab === 'customers')
            <div class="overflow-hidden rounded-[24px] border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-card)] lg:col-span-4">
                <div class="border-b border-myres-border bg-myres-subtle/75 px-4 py-3">
                    <h2 class="font-display text-sm font-bold text-myres-ink">Customer Conversations</h2>
                </div>
                <div class="max-h-[540px] divide-y divide-myres-border overflow-y-auto">
                    @forelse ($customerThreads as $threadItem)
                        @php
                            $latest = $threadItem->messages->first();
                            $isUnread = $latest !== null
                                && ! in_array($latest->sender_type, [\App\Models\ChatMessage::SENDER_BUSINESS_OWNER, \App\Models\ChatMessage::SENDER_BUSINESS_STAFF], true)
                                && ($threadItem->owner_last_read_at === null || $threadItem->last_message_at?->greaterThan($threadItem->owner_last_read_at));
                        @endphp
                        <button
                            type="button"
                            wire:key="owner-thread-{{ $threadItem->id }}"
                            wire:click="selectThread({{ $threadItem->id }})"
                            class="flex w-full cursor-pointer flex-col gap-1 px-4 py-3.5 text-left transition {{ $selectedThreadId === $threadItem->id ? 'bg-myres-accent-soft/75' : 'hover:bg-myres-subtle/60' }}"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="truncate text-sm font-bold text-myres-ink">{{ $threadItem->guest_name ?: 'Guest' }}</span>
                                @if ($isUnread)
                                    <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-myres-accent" title="Unread"></span>
                                @endif
                            </div>
                            <div class="flex items-center justify-between gap-2 font-mono text-[11px] text-myres-muted">
                                <span>{{ $threadItem->guest_phone ?: 'No phone' }}</span>
                                @if ($threadItem->booking)
                                    <span class="rounded bg-myres-subtle px-1.5 py-0.5 text-[10px] font-bold text-myres-accent">{{ $threadItem->booking->booking_code }}</span>
                                @endif
                            </div>
                            @if ($latest)
                                <p class="truncate text-xs text-myres-muted">{{ $latest->body }}</p>
                            @endif
                        </button>
                    @empty
                        <div class="p-6 text-center text-xs text-myres-muted">
                            No customer messages yet. When guests or clients chat from your venue page or booking pass, they will appear here.
                        </div>
                    @endforelse
                </div>
            </div>
        @endif

        <div class="flex h-[580px] flex-col overflow-hidden rounded-[24px] border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-card)] {{ $activeTab === 'customers' ? 'lg:col-span-8' : 'lg:col-span-12' }}">
            @if ($activeThread)
                <div class="flex items-center justify-between gap-3 border-b border-myres-border bg-myres-subtle/75 px-5 py-3.5">
                    <div>
                        <h3 class="font-display text-base font-bold text-myres-ink">
                            @if ($activeTab === 'admin_support')
                                Super Admin Support
                            @else
                                {{ $activeThread->guest_name ?: 'Guest' }}
                            @endif
                        </h3>
                        <p class="font-mono text-[11px] text-myres-muted">
                            @if ($activeTab === 'admin_support')
                                Direct support channel for {{ $business->name }}
                            @else
                                {{ $activeThread->guest_phone ?: 'Guest' }}@if ($activeThread->booking) · Pass {{ $activeThread->booking->booking_code }}@endif
                            @endif
                        </p>
                    </div>
                </div>

                <div
                    x-data="{ scrollBottom() { this.$el.scrollTop = this.$el.scrollHeight; } }"
                    x-init="scrollBottom()"
                    x-on:owner-chat-sent.window="setTimeout(() => scrollBottom(), 60)"
                    class="flex-1 space-y-3 overflow-y-auto bg-myres-canvas p-4 sm:p-5"
                >
                    @forelse ($messages as $msg)
                        @php
                            $isOwnSide = in_array($msg->sender_type, [\App\Models\ChatMessage::SENDER_BUSINESS_OWNER, \App\Models\ChatMessage::SENDER_BUSINESS_STAFF], true);
                        @endphp
                        <div wire:key="owner-msg-{{ $msg->id }}" class="flex flex-col {{ $isOwnSide ? 'items-end' : 'items-start' }}">
                            <div class="max-w-[80%] rounded-2xl px-4 py-2.5 text-sm leading-relaxed {{ $isOwnSide ? 'bg-myres-accent text-white' : 'border border-myres-border bg-myres-surface text-myres-charcoal' }}">
                                <div class="mb-0.5 flex items-center gap-2 text-[11px] font-bold {{ $isOwnSide ? 'text-white/85' : 'text-myres-accent' }}">
                                    <span>{{ $msg->sender_name }}</span>
                                    <span class="font-mono font-normal opacity-75">{{ $msg->created_at?->timezone('Asia/Manila')->format('M j, g:i A') }}</span>
                                </div>
                                <p class="whitespace-pre-wrap break-words">{{ $msg->body }}</p>
                            </div>
                        </div>
                    @empty
                        <div class="rounded-2xl border border-myres-border bg-myres-surface p-6 text-center text-xs text-myres-muted">
                            No messages in this thread yet. Send a message below to start the conversation.
                        </div>
                    @endforelse
                </div>

                <form wire:submit="sendReply" class="border-t border-myres-border bg-myres-surface p-4">
                    @if ($errorMessage)
                        <p class="mb-2 rounded-xl bg-slot-danger-bg px-3 py-2 text-xs font-semibold text-slot-danger-fg">{{ $errorMessage }}</p>
                    @endif
                    <div class="flex items-end gap-2.5">
                        <textarea
                            rows="2"
                            wire:model="replyBody"
                            placeholder="Write your reply..."
                            required
                            maxlength="1000"
                            class="min-h-11 flex-1 rounded-xl border border-myres-border bg-myres-subtle px-3.5 py-2.5 text-sm text-myres-charcoal placeholder:text-myres-muted focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                        ></textarea>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="sendReply"
                            class="inline-flex min-h-11 shrink-0 cursor-pointer items-center justify-center rounded-xl bg-myres-accent px-5 text-xs font-bold text-white transition hover:bg-myres-accent-hover disabled:opacity-50"
                        >
                            Send Reply
                        </button>
                    </div>
                    @error('replyBody') <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p> @enderror
                </form>
            @else
                <div class="flex flex-1 items-center justify-center p-8 text-center text-sm text-myres-muted">
                    Select a conversation on the left to read and reply.
                </div>
            @endif
        </div>
    </div>
</div>
