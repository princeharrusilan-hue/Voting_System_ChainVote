<x-layouts.panel title="Background theme">
    <x-page-header :eyebrow="$election->title" title="Platform viewer theme" subtitle="The default background behind every candidate's platform. Individual candidates can override it on their page." />

    <form method="POST" action="{{ route('comelec.theme.election.update', $election) }}" enctype="multipart/form-data" class="mt-8" x-data="{ theme: @js($election->theme()->value) }">
        @csrf
        @method('PUT')
        <fieldset>
            <legend class="label">Choose a theme</legend>
            <div class="mt-2 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($themes as $theme)
                    <label class="choice p-3">
                        <input type="radio" name="background_theme" value="{{ $theme->value }}" class="sr-only" x-model="theme" @checked($election->theme() === $theme)>
                        <span class="{{ $theme->cssClass() }} flex h-28 items-end rounded-lg p-3"
                              @if ($theme === \App\Enums\BackgroundTheme::Custom && $election->customBackgroundUrl()) style="background-image: url('{{ $election->customBackgroundUrl() }}')" @endif
                              @if ($theme === \App\Enums\BackgroundTheme::SchoolColors) style="--school-primary: {{ config('voting.school_colors.primary') }}; --school-secondary: {{ config('voting.school_colors.secondary') }}" @endif>
                            <span class="scrim-{{ $theme->scrim() }} rounded-sm px-2 py-1 text-xs font-semibold">Sample text</span>
                        </span>
                        <span class="mt-3 block px-1 font-semibold text-ink">{{ $theme->label() }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div class="card mt-6" x-show="theme === 'custom'" x-cloak>
            <x-form.file name="background_image" label="Custom background image" hint="JPG, PNG or WEBP, up to {{ config('voting.uploads.background_max_kb') / 1024 }} MB. A dark overlay is added automatically so text stays readable." />
        </div>

        <div class="mt-6 flex flex-wrap gap-3">
            <x-button>Save theme</x-button>
            @if ($sample)
                <x-button type="button" variant="secondary" x-on:click="$dispatch('open-modal', 'platform-{{ $sample->id }}')">Preview with {{ $sample->name }}</x-button>
            @endif
        </div>
        <p class="help">Preview shows the saved theme. Save first to preview a new choice.</p>
    </form>

    @if ($sample)<x-platform-modal :candidate="$sample" />@endif
</x-layouts.panel>
