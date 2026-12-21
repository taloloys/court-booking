<div>
    <section class="mx-auto max-w-[1440px] px-4 py-6 pb-24 sm:px-6 lg:px-8">
        {{-- Header --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <span class="font-mono text-xs font-bold tracking-wider text-myres-accent uppercase">Storefront Showcase</span>
                <h1 class="font-display mt-1 text-2xl font-bold tracking-[-0.025em] text-myres-ink sm:text-3xl">
                    Showroom Pictures
                </h1>
                <p class="mt-1 text-sm text-myres-muted">
                    Upload up to <strong>{{ $maxPhotos }} pictures</strong> of {{ $business->name }}. Guests see them as an animated slideshow on the public <a href="{{ route('showroom.index') }}" target="_blank" class="font-semibold text-myres-accent hover:underline">Showroom ↗</a> and your booking page.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="inline-flex min-h-11 items-center rounded-full border border-myres-border bg-myres-surface px-4 font-mono text-xs font-bold text-myres-ink tabular-nums">
                    {{ count($photos) }} / {{ $maxPhotos }} pictures used
                </span>
                <a
                    href="{{ route('showroom.index') }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex min-h-11 items-center gap-1.5 rounded-[12px] border border-myres-border bg-myres-surface px-4 text-xs font-bold text-myres-charcoal transition hover:border-myres-accent hover:text-myres-accent"
                >
                    <span>View Public Showroom</span>
                    <span aria-hidden="true">↗</span>
                </a>
            </div>
        </div>

        @if ($errorMessage)
            <div role="alert" class="mt-5 rounded-2xl border border-slot-danger-fg/30 bg-slot-danger-bg px-4 py-3 text-xs font-semibold text-slot-danger-fg">
                {{ $errorMessage }}
            </div>
        @endif

        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Left Column: Upload Form + Live Slideshow Preview --}}
            <div class="space-y-6 lg:col-span-5">
                {{-- Upload Card --}}
                <div class="rounded-[24px] border border-myres-border bg-myres-surface p-4 shadow-[var(--shadow-myres-card)] sm:p-6">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-display text-base font-bold text-myres-ink">Add Showroom Picture</h2>
                        <span class="rounded-full px-2.5 py-0.5 font-mono text-[10px] font-bold tabular-nums {{ $remainingSlots > 0 ? 'bg-slot-available-bg text-slot-available-fg' : 'bg-slot-waitlist-bg text-slot-waitlist-fg' }}">
                            {{ $remainingSlots > 0 ? "{$remainingSlots} left" : 'Limit reached (5/5)' }}
                        </span>
                    </div>

                    @if ($remainingSlots === 0)
                        <div class="mt-4 rounded-2xl border border-slot-waitlist-border/50 bg-slot-waitlist-bg/60 p-4 text-xs text-slot-waitlist-fg">
                            You have reached the maximum of <strong>{{ $maxPhotos }} showroom pictures</strong>. Delete an existing picture on the right to upload a new one.
                        </div>
                    @else
                        <form wire:submit="uploadPhoto" class="mt-4 space-y-3.5">
                            <div>
                                <label for="owner-sr-upload" class="block text-xs font-bold text-myres-charcoal">
                                    Picture File <span class="text-slot-danger-fg">*</span>
                                </label>
                                <input
                                    id="owner-sr-upload"
                                    type="file"
                                    accept="image/*"
                                    wire:model="photoUpload"
                                    class="mt-1.5 block w-full text-xs text-myres-muted file:mr-3 file:min-h-10 file:cursor-pointer file:rounded-xl file:border-0 file:bg-myres-accent file:px-4 file:text-xs file:font-bold file:text-white hover:file:bg-myres-accent-hover"
                                >
                                @error('photoUpload') <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p> @enderror

                                @if ($photoUpload && method_exists($photoUpload, 'temporaryUrl'))
                                    <div class="mt-2.5 overflow-hidden rounded-2xl border border-myres-border bg-myres-subtle p-1.5">
                                        <img src="{{ $photoUpload->temporaryUrl() }}" alt="Upload preview" class="max-h-44 w-full rounded-xl object-contain">
                                    </div>
                                @endif
                            </div>

                            <div>
                                <label for="owner-sr-caption" class="block text-xs font-bold text-myres-charcoal">
                                    Caption <span class="text-slot-danger-fg">*</span>
                                </label>
                                <input
                                    id="owner-sr-caption"
                                    type="text"
                                    wire:model="caption"
                                    required
                                    placeholder="e.g. Main Court · Indoor air-conditioned lighting"
                                    class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-xs text-myres-charcoal focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                                >
                                @error('caption') <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="owner-sr-category" class="block text-xs font-bold text-myres-charcoal">Space Category</label>
                                    <input
                                        id="owner-sr-category"
                                        type="text"
                                        list="owner-sr-category-list"
                                        wire:model="category"
                                        required
                                        class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs text-myres-charcoal focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                                    >
                                    <datalist id="owner-sr-category-list">
                                        @foreach ($categories as $catOpt)
                                            <option value="{{ $catOpt }}"></option>
                                        @endforeach
                                    </datalist>
                                    @error('category') <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label for="owner-sr-unit" class="block text-xs font-bold text-myres-charcoal">Link to {{ $business->unit_label }} (Optional)</label>
                                    <select
                                        id="owner-sr-unit"
                                        wire:model="unitId"
                                        class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs font-semibold text-myres-charcoal focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                                    >
                                        <option value="">General Facility</option>
                                        @foreach ($unitsById as $u)
                                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <label class="inline-flex min-h-10 cursor-pointer items-center gap-2 text-xs font-semibold text-myres-charcoal">
                                <input type="checkbox" wire:model="isVisible" class="h-4 w-4 accent-myres-accent">
                                <span>Show in public Showroom immediately</span>
                            </label>

                            <x-myres.button type="submit" variant="primary" :arrow="true" class="w-full justify-between" wire:loading.attr="disabled" wire:target="uploadPhoto,photoUpload">
                                <span wire:loading.remove wire:target="uploadPhoto,photoUpload">Upload Picture</span>
                                <span wire:loading wire:target="uploadPhoto,photoUpload">Uploading…</span>
                            </x-myres.button>
                        </form>
                    @endif
                </div>

                {{-- Live Animated Slideshow Preview --}}
                @if (count($visibleSlides) > 0)
                    <div
                        x-data="{
                            slides: @js($visibleSlides),
                            current: 0,
                            timer: null,
                            init() {
                                if (this.slides.length > 1) {
                                    this.timer = setInterval(() => {
                                        this.current = (this.current + 1) % this.slides.length;
                                    }, 3800);
                                }
                            }
                        }"
                        x-effect="slides = @js($visibleSlides); if (current >= slides.length) current = 0;"
                        class="overflow-hidden rounded-[24px] border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-card)]"
                    >
                        <div class="flex items-center justify-between border-b border-myres-border bg-myres-subtle/75 px-5 py-3">
                            <span class="font-display text-xs font-bold text-myres-ink">Live Slideshow Preview</span>
                            <span class="font-mono text-[11px] font-bold text-myres-accent tabular-nums" x-text="(current + 1) + ' / ' + slides.length"></span>
                        </div>
                        <div class="relative aspect-[16/10] w-full overflow-hidden bg-myres-ink-deep">
                            <template x-for="(s, i) in slides" :key="s.id">
                                <div
                                    x-show="current === i"
                                    x-transition:enter="transition duration-500 ease-[cubic-bezier(0.22,1.15,0.36,1)]"
                                    x-transition:enter-start="opacity-0 scale-105"
                                    x-transition:enter-end="opacity-100 scale-100"
                                    x-transition:leave="transition duration-450 ease-in"
                                    x-transition:leave-start="opacity-100 scale-100"
                                    x-transition:leave-end="opacity-0 scale-95"
                                    class="absolute inset-0"
                                >
                                    <img :src="s.url" :alt="s.caption" class="h-full w-full object-cover">
                                    <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/80 to-transparent p-3.5 text-white">
                                        <span class="rounded-full bg-myres-accent px-2 py-0.5 font-mono text-[9px] font-bold uppercase" x-text="s.category"></span>
                                        <p class="mt-1 truncate text-xs font-bold" x-text="s.caption"></p>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Right Column: Uploaded Pictures List (Reorder, Edit, Hide/Show, Delete) --}}
            <div class="lg:col-span-7">
                <div class="rounded-[24px] border border-myres-border bg-myres-surface p-4 shadow-[var(--shadow-myres-card)] sm:p-6">
                    <h2 class="font-display text-base font-bold text-myres-ink">Your Uploaded Showroom Pictures</h2>
                    <p class="mt-0.5 text-xs text-myres-muted">Slide #1 appears first in the public Showroom slideshow. Use arrows to reorder.</p>

                    @if (count($photos) === 0)
                        <div class="mt-5 rounded-2xl border border-dashed border-myres-border bg-myres-subtle p-10 text-center">
                            <p class="font-display text-sm font-bold text-myres-ink">No showroom pictures uploaded yet</p>
                            <p class="mt-1 text-xs text-myres-muted">Upload your first facility photo on the left to appear in the public Showroom slideshow.</p>
                        </div>
                    @else
                        <div class="mt-5 space-y-3.5">
                            @foreach ($photos as $photo)
                                @php $linkedUnit = $photo['bookable_unit_id'] ? ($unitsById[$photo['bookable_unit_id']] ?? null) : null; @endphp
                                <div wire:key="owner-sr-item-{{ $photo['id'] }}" class="rounded-2xl border border-myres-border bg-myres-subtle/60 p-4">
                                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                                        <div class="relative shrink-0">
                                            <img
                                                src="{{ route('businesses.showroom-photo', ['business' => $business->slug, 'photoId' => $photo['id']]) }}"
                                                alt="{{ $photo['caption'] }}"
                                                class="h-24 w-full rounded-xl border border-myres-border object-cover sm:w-36 {{ $photo['is_visible'] ? '' : 'opacity-45 grayscale' }}"
                                            >
                                            <span class="absolute top-1.5 left-1.5 rounded-full bg-myres-ink-deep/85 px-2 py-0.5 font-mono text-[10px] font-bold text-white tabular-nums">
                                                #{{ $loop->iteration }}
                                            </span>
                                        </div>

                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="rounded-full bg-myres-accent-soft px-2.5 py-0.5 font-mono text-[10px] font-bold text-myres-accent">{{ $photo['category'] }}</span>
                                                <span class="rounded-full px-2.5 py-0.5 font-mono text-[10px] font-bold {{ $photo['is_visible'] ? 'bg-slot-available-bg text-slot-available-fg' : 'bg-slot-blocked-bg text-slot-blocked-fg' }}">
                                                    {{ $photo['is_visible'] ? 'Visible' : 'Hidden' }}
                                                </span>
                                            </div>
                                            <p class="mt-1.5 text-sm font-bold text-myres-ink">{{ $photo['caption'] }}</p>
                                            @if ($linkedUnit)
                                                <p class="mt-0.5 font-mono text-[11px] text-myres-muted">Linked {{ $business->unit_label }}: {{ $linkedUnit->name }}</p>
                                            @endif
                                        </div>

                                        <div class="flex shrink-0 flex-wrap items-center gap-1.5">
                                            <button type="button" wire:click="reorder('{{ $photo['id'] }}', 'up')" @disabled($loop->first) class="inline-flex h-10 w-10 cursor-pointer items-center justify-center rounded-xl border border-myres-border bg-myres-surface text-xs font-bold text-myres-charcoal hover:border-myres-accent disabled:opacity-35" title="Move up" aria-label="Move up">↑</button>
                                            <button type="button" wire:click="reorder('{{ $photo['id'] }}', 'down')" @disabled($loop->last) class="inline-flex h-10 w-10 cursor-pointer items-center justify-center rounded-xl border border-myres-border bg-myres-surface text-xs font-bold text-myres-charcoal hover:border-myres-accent disabled:opacity-35" title="Move down" aria-label="Move down">↓</button>
                                            <button type="button" wire:click="startEdit('{{ $photo['id'] }}')" class="min-h-10 cursor-pointer rounded-xl border border-myres-border bg-myres-surface px-3 text-xs font-bold text-myres-charcoal hover:border-myres-accent">Edit</button>
                                            <button type="button" wire:click="toggleVisibility('{{ $photo['id'] }}')" class="min-h-10 cursor-pointer rounded-xl border border-myres-border bg-myres-surface px-3 text-xs font-bold text-myres-charcoal hover:border-myres-accent">
                                                {{ $photo['is_visible'] ? 'Hide' : 'Show' }}
                                            </button>
                                            <button type="button" wire:click="deletePhoto('{{ $photo['id'] }}')" class="min-h-10 cursor-pointer rounded-xl px-3 text-xs font-bold text-slot-danger-fg hover:bg-slot-danger-bg">
                                                Delete
                                            </button>
                                        </div>
                                    </div>

                                    @if ($editingPhotoId === $photo['id'])
                                        <form wire:submit="saveEdit" class="mt-3 space-y-2.5 rounded-xl border border-myres-accent/35 bg-myres-surface p-3.5">
                                            <input type="text" wire:model="editCaption" required placeholder="Caption" class="min-h-10 w-full rounded-lg border border-myres-border bg-myres-subtle px-3 text-xs">
                                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                                <input type="text" list="owner-sr-category-list" wire:model="editCategory" required placeholder="Category" class="min-h-10 w-full rounded-lg border border-myres-border bg-myres-subtle px-3 text-xs">
                                                <select wire:model="editUnitId" class="min-h-10 w-full rounded-lg border border-myres-border bg-myres-subtle px-3 text-xs">
                                                    <option value="">General Facility</option>
                                                    @foreach ($unitsById as $u)
                                                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="flex justify-end gap-2">
                                                <button type="button" wire:click="cancelEdit" class="min-h-9 cursor-pointer rounded-lg border border-myres-border px-3 text-xs font-semibold text-myres-muted">Cancel</button>
                                                <button type="submit" class="min-h-9 cursor-pointer rounded-lg bg-myres-accent px-3.5 text-xs font-bold text-white">Save Changes</button>
                                            </div>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
</div>
