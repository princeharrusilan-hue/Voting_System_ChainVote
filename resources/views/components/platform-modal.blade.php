@props(['candidate'])
@php
    ['theme' => $theme, 'image' => $image] = $candidate->resolvedTheme();
    $style = $image ? "background-image: url('".$image."')" : '';
    if ($theme === \App\Enums\BackgroundTheme::SchoolColors) {
        $style = '--school-primary: '.config('voting.school_colors.primary').'; --school-secondary: '.config('voting.school_colors.secondary');
    }
    $tabs = ['platforms' => 'Platform', 'experience' => 'Experience', 'stance' => 'In Favor / Against'];
    $media = $candidate->stanceMedia;
    $id = $candidate->id;
@endphp
<x-modal class="candidate-dialog" :name="'platform-'.$id" :label="$candidate->name.' · Candidate profile'">
    <div class="profile-topbar">
        <span class="text-sm font-medium text-muted">Candidate profile</span>
        <button autofocus type="button" class="close-button" @click="$dispatch('close-modal', 'platform-{{ $id }}')">Close <x-ui-icon name="close" :size="16" /></button>
    </div>
    <div class="profile-scroll" data-dialog-scroll tabindex="0" role="region" aria-label="Candidate details">
    <div class="profile-cover {{ $theme->cssClass() }}" style="{{ $style }}" aria-hidden="true"></div>
    <div class="profile-bio">
        <x-avatar :candidate="$candidate" :size="56" />
        <div class="profile-name">
        <p class="senate-meta">{{ $candidate->position->title }} · No. {{ $candidate->ballot_number }}</p>
        <h2>{{ $candidate->name }}</h2>
        <p><x-party-list :name="$candidate->party_list" />@if ($candidate->course || $candidate->year_level) · @endif{{ collect([$candidate->course, $candidate->year_level ? 'Year '.$candidate->year_level : null])->filter()->implode(' · ') }}</p>
        </div>
    </div>
    <div class="profile-content" x-data="{ active: 'platforms' }">
        <div role="tablist" aria-label="Candidate information" class="profile-tabs"
             @keydown.right.prevent="$focus.wrap().next()" @keydown.left.prevent="$focus.wrap().previous()"
             @keydown.home.prevent="$focus.first()" @keydown.end.prevent="$focus.last()">
            @foreach ($tabs as $key => $label)
                <button id="tab-{{ $id }}-{{ $key }}" type="button" role="tab" aria-controls="panel-{{ $id }}-{{ $key }}"
                        :aria-selected="active === '{{ $key }}'" :tabindex="active === '{{ $key }}' ? 0 : -1"
                        @click="active = '{{ $key }}'" @focus="active = '{{ $key }}'">{{ $label }}</button>
            @endforeach
        </div>
        <section role="tabpanel" tabindex="0" id="panel-{{ $id }}-platforms" aria-labelledby="tab-{{ $id }}-platforms" x-show="active === 'platforms'" class="profile-panel">
            <ul class="profile-list">
                @forelse ($candidate->platforms as $platform)
                    <li><h3>{{ $platform->title }}</h3>@if ($platform->description)<p>{{ $platform->description }}</p>@endif</li>
                @empty<li><p>No platform has been posted.</p></li>@endforelse
            </ul>
        </section>
        <section role="tabpanel" tabindex="0" id="panel-{{ $id }}-experience" aria-labelledby="tab-{{ $id }}-experience" x-show="active === 'experience'" x-cloak class="profile-panel">
            <ul class="profile-list">
                @forelse ($candidate->experiences as $experience)
                    <li><h3>{{ $experience->title }}</h3><p>{{ collect([$experience->organization, $experience->year])->filter()->implode(' · ') }}</p></li>
                @empty<li><p>No experience has been listed.</p></li>@endforelse
            </ul>
        </section>
        <section role="tabpanel" tabindex="0" id="panel-{{ $id }}-stance" aria-labelledby="tab-{{ $id }}-stance" x-show="active === 'stance'" x-cloak class="profile-panel">
            @if ($media?->hasContent())
                <p class="mb-3 text-sm text-muted">Prepared by COMELEC.</p>
                @if ($media->imageUrl())
                    <button type="button" class="block w-full text-left" aria-haspopup="dialog" @click="$dispatch('open-modal', 'material-{{ $id }}')">
                        <img src="{{ $media->imageUrl() }}" alt="COMELEC In Favor / Against material for {{ $candidate->name }}" loading="lazy" class="stance-preview rounded-md border border-hairline">
                        <span class="quiet-link my-2 inline-flex">Enlarge image</span>
                    </button>
                @endif
                @if ($media->favorPoints() || $media->againstPoints())
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach (['In Favor' => $media->favorPoints(), 'Not in Favor' => $media->againstPoints()] as $heading => $points)
                            <section class="stance-panel rounded-md border border-hairline p-4">
                                <h3 class="font-semibold text-ink">{{ $heading }}</h3>
                                <ul class="mt-2 list-disc space-y-2 pl-4 text-sm text-body">
                                    @forelse ($points as $point)<li>{{ $point }}</li>@empty<li>No points listed.</li>@endforelse
                                </ul>
                            </section>
                        @endforeach
                    </div>
                @endif
            @else
                <p class="text-sm text-muted">COMELEC has not posted material for this candidate.</p>
            @endif
        </section>
    </div>
    </div>
</x-modal>
@if ($media?->imageUrl())
    <x-modal class="media-dialog" :name="'material-'.$id" size="full" :label="'Enlarged COMELEC material for '.$candidate->name">
        <div class="media-frame" x-data="{ zoom: 1 }" @open-modal.window="if ($event.detail === 'material-{{ $id }}') zoom = 1">
            <div class="profile-topbar">
                <div class="flex items-center gap-2">
                    <button class="close-button" type="button" @click="zoom -= 0.5" :disabled="zoom <= 1" aria-label="Zoom out">−</button>
                    <output class="mono text-sm" x-text="(zoom * 100) + '%'">100%</output>
                    <button class="close-button" type="button" @click="zoom += 0.5" :disabled="zoom >= 4" aria-label="Zoom in">+</button>
                </div>
                <button autofocus type="button" class="close-button" @click="$dispatch('close-modal', 'material-{{ $id }}')">Close <x-ui-icon name="close" :size="16" /></button>
            </div>
            <div class="media-scroll" data-dialog-scroll tabindex="0" role="region" aria-label="Scrollable enlarged image"><img src="{{ $media->imageUrl() }}" loading="lazy" alt="Enlarged In Favor / Against material for {{ $candidate->name }}" class="max-w-none" :style="{width: (zoom * 100) + '%'}"></div>
        </div>
    </x-modal>
@endif
