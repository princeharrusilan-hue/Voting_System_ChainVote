<x-layouts.app title="Elections">
    @php
        $open = $featured?->isOpen();
        [$action, $destination] = match (true) {
            auth()->check() && !auth()->user()->isVoter() => ['Open dashboard', route('dashboard')],
            (bool) $entry?->has_voted => ['Verify receipt', route('verify.show')],
            $open && !auth()->check() => ['Sign in to vote', route('ballot.create', $featured)],
            $open && $entry?->is_verified => ['Vote', route('ballot.create', $featured)],
            auth()->check() => ['My elections', route('voter.dashboard')],
            default => ['View results', route('results.index')],
        };
        $deadline = $featured ? ($open ? $featured->end_at : $featured->start_at)->toImmutable()->setTimezone('Asia/Manila') : null;
        $canRegister = config('voting.self_registration');
        $blocks = ['block-sky', 'block-aqua', 'block-periwinkle', 'block-ice'];
    @endphp

    <section class="mesh home-hero">
        <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 py-16 sm:px-6 md:py-24 lg:grid-cols-[1.1fr_1fr]">
            <div class="home-intro">
                <p class="eyebrow">{{ config('voting.organization') }} elections · {{ config('voting.commission') }}</p>
                <h1 class="mt-4 text-[40px] leading-[1.05] font-normal tracking-[-1px] text-ink sm:text-display-xl">Vote privately. Verify publicly.</h1>
                <p class="mt-6 max-w-lg text-lg text-ink-secondary">Your ballot is stored without your name and sealed into a hash-linked chain. Your receipt lets you check that your ballot was recorded and verify the block that holds it.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <x-button :href="$destination" size="lg">{{ $action }}</x-button>
                    @guest
                        @if ($canRegister)<x-button :href="route('register')" variant="white" size="lg">Create account</x-button>@endif
                    @endguest
                </div>
                @unless ($entry?->has_voted)
                    <a href="{{ route('verify.show') }}" class="btn-text mt-5">Already voted? Verify your receipt →</a>
                @endunless
            </div>

            <div class="relative">
                @if ($featured)
                    <div class="election-backplate absolute -top-6 -right-2 hidden h-40 w-72 rotate-[4deg] rounded-xl bg-surface-dark-elevated opacity-70 lg:block" aria-hidden="true"></div>
                    <article class="home-election relative rounded-xl bg-canvas p-6 shadow-modal sm:p-8" x-data="countdown({{ $deadline->getTimestampMs() }}, {{ now()->getTimestampMs() }})">
                        <header class="election-card-heading">
                            <x-election-status :election="$featured" />
                            <div class="election-card-title">
                                @if ($featured->description)
                                    <details class="group">
                                        <summary class="flex cursor-pointer list-none items-center justify-between gap-2">
                                            <h2 class="text-title-md font-semibold">{{ $featured->title }}</h2>
                                            <x-ui-icon name="down" :size="15" class="shrink-0 text-muted group-open:rotate-180" />
                                        </summary>
                                        <p class="mt-2 text-sm text-body">{{ $featured->description }}</p>
                                    </details>
                                @else
                                    <h2 class="text-title-md font-semibold">{{ $featured->title }}</h2>
                                @endif
                            </div>
                            <p class="election-deadline text-sm text-muted">
                                <span class="sr-only">{{ $open ? 'Voting closes' : 'Voting opens' }}</span>
                                <span aria-hidden="true">{{ $open ? 'Closes' : 'Opens' }}</span>
                                <time datetime="{{ $deadline->toIso8601String() }}">{{ $deadline->format('M j, g:i A') }} PHT</time>
                            </p>
                        </header>
                        <div class="mt-6 grid grid-cols-4 gap-2 text-center" role="timer" aria-label="{{ $open ? 'Time left to vote' : 'Time until voting opens' }}">
                            @foreach (['days' => 'Days', 'hours' => 'Hours', 'minutes' => 'Min', 'seconds' => 'Sec'] as $unit => $label)
                                <div class="rounded-md bg-primary-tint py-3">
                                    <p class="mono text-[26px] leading-none text-primary" x-text="{{ $unit }}">--</p>
                                    <p class="mt-1 text-xs text-muted">{{ $label }}</p>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-6 flex flex-wrap gap-2">
                            @foreach ($featured->positions as $position)
                                <span class="badge">{{ $position->title }}@if ($position->seats > 1) · {{ $position->seats }}@endif</span>
                            @endforeach
                        </div>
                        <x-button :href="$destination" :aria-label="$open && auth()->guest() ? 'Vote now — Sign in to vote' : $action" class="mt-6 w-full">{{ $open && auth()->guest() ? 'Vote now' : $action }}</x-button>
                        @if ($featured->resultsReleased())
                            <a href="{{ route('results.show', $featured) }}" class="btn-text mt-3">View live results</a>
                        @endif
                    </article>
                @else
                    <article class="rounded-xl bg-surface-dark p-7 text-white shadow-modal">
                        <p class="eyebrow text-on-dark-soft">Election schedule</p>
                        <h2 class="mt-6 text-display-sm font-normal text-white">No election is open right now.</h2>
                        <p class="mt-2 text-on-dark-soft">COMELEC will announce the next voting schedule. Past results stay verifiable on the chain.</p>
                        <x-button :href="route('results.index')" variant="white" class="mt-6">See past results</x-button>
                    </article>
                @endif
            </div>
        </div>
    </section>

    <section class="border-b border-hairline">
        <div class="mx-auto grid max-w-6xl gap-4 px-4 py-10 sm:grid-cols-3 sm:px-6">
            <x-stat label="Registered voters" :value="number_format($stats['voters'])" tone="sky" />
            <x-stat label="Blocks sealed" :value="number_format($stats['blocks'])" tone="aqua" />
            <x-stat label="Elections completed" :value="number_format($stats['elections'])" tone="periwinkle" />
        </div>
    </section>

    @if ($otherElections->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 pt-10 sm:px-6">
            <h2 class="text-display-sm">Other elections</h2>
            @foreach ($otherElections as $election)
                <div class="other-election">
                    <strong>{{ $election->title }}</strong>
                    <x-election-status :election="$election" />
                    <span class="text-sm text-muted"><x-election-schedule :election="$election" /></span>
                    @if ($election->isOpen() && (auth()->guest() || auth()->user()->isVoter()))
                        <a class="quiet-link" href="{{ route('ballot.create', $election) }}">{{ auth()->guest() ? 'Sign in to vote' : 'Open ballot' }}</a>
                    @endif
                    @if ($election->resultsReleased())<a class="quiet-link" href="{{ route('results.show', $election) }}">View results</a>@endif
                </div>
            @endforeach
        </section>
    @endif

    <section id="how-it-works" class="mx-auto max-w-6xl scroll-mt-16 px-4 py-16 sm:px-6 md:py-24">
        <x-page-header level="2" eyebrow="How to vote" title="Four steps, about two minutes" />
        <ol data-reveal-tiles class="mt-10 grid gap-4 md:grid-cols-4">
            @foreach ([
                ['Sign in', $canRegister ? 'Use your student ID. First time? Create an account if you are on the COMELEC whitelist.' : 'Use your student ID or school email and the password from COMELEC.'],
                ['Choose', 'Pick one candidate per position, or several where a position has more than one winner. You can abstain where the ballot offers it.'],
                ['Review and cast', 'Check every choice on the review page, then cast. A cast ballot cannot be changed.'],
                ['Keep your receipt', 'Save the 64-character receipt. Use it on the Verify page to confirm your ballot is in the chain.'],
            ] as $i => [$heading, $text])
                <li class="block-tile {{ $blocks[$i] }} p-6">
                    <span class="mono inline-flex h-9 w-9 items-center justify-center rounded-full bg-canvas text-sm text-primary">{{ $i + 1 }}</span>
                    <h3 class="mt-4 text-title-md font-semibold">{{ $heading }}</h3>
                    <p class="mt-2 text-sm text-body">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    @if ($featured && $featured->positions->isNotEmpty())
        <section class="border-y border-hairline bg-surface-soft" x-data="{ browsing: false, office: '' }" aria-label="Candidate directory">
            <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6 md:py-24">
                <x-page-header level="2" eyebrow="Candidates" :title="'Who is running: '.$featured->title" subtitle="Listed in ballot-number order. Select a name to see the candidate’s platform, experience, and In Favor / Against material from COMELEC.">
                    <x-slot:actions>
                        <button type="button" class="btn btn-secondary" aria-controls="directory-filter" :aria-expanded="browsing"
                                @click="browsing = !browsing; office = ''; if (browsing) $nextTick(() => $refs.officeFilter.focus())"><span x-text="browsing ? 'Close platforms' : 'View full platforms'">View full platforms</span></button>
                    </x-slot:actions>
                </x-page-header>
                <div id="directory-filter" class="mt-5 flex flex-wrap items-center gap-3" x-show="browsing" x-cloak>
                    <label class="text-sm font-semibold text-ink" for="directory-office">Browse by office</label>
                    <select class="input w-auto max-w-full pr-10" id="directory-office" x-model="office" x-ref="officeFilter">
                        <option value="">All offices</option>
                        @foreach ($featured->positions as $position)<option value="{{ $position->id }}">{{ $position->title }}</option>@endforeach
                    </select>
                </div>
                <div class="mt-10 grid gap-6 lg:grid-cols-2">
                    @foreach ($featured->positions as $position)
                        <article class="card" x-show="!office || office === '{{ $position->id }}'">
                            <div class="flex flex-wrap items-baseline justify-between gap-2">
                                <h3 class="text-title-md font-semibold">{{ $position->title }}</h3>
                                <span class="text-sm text-muted">{{ $position->seats > 1 ? $position->seats.' winners · choose up to '.$position->seats : '1 winner' }}</span>
                            </div>
                            <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                                @forelse ($position->candidates as $candidate)
                                    <li class="min-w-0">
                                        <button type="button" class="home-candidate" aria-haspopup="dialog"
                                                aria-label="View candidate profile for {{ $candidate->name }}"
                                                @click="$dispatch('open-modal', 'platform-{{ $candidate->id }}')">
                                            <x-avatar :candidate="$candidate" :size="40" />
                                            <span class="min-w-0">
                                                <span class="block font-semibold text-ink">{{ $candidate->name }}</span>
                                                <span class="block text-sm text-muted"><span class="mono">No. {{ $candidate->ballot_number }}</span>@if($candidate->course || $candidate->year_level) · {{ trim($candidate->course.' '.$candidate->year_level) }}@endif</span>
                                            </span>
                                        </button>
                                        <div class="mt-2 border-l border-hairline pl-3 text-sm text-body" x-show="browsing" x-cloak>
                                            @forelse ($candidate->platforms as $platform)
                                                <div class="mb-3">
                                                    <p class="font-semibold text-ink">{{ $platform->title }}</p>
                                                    @if ($platform->description)<p class="mt-1">{{ $platform->description }}</p>@endif
                                                </div>
                                            @empty
                                                <p>No platform has been posted.</p>
                                            @endforelse
                                        </div>
                                    </li>
                                @empty
                                    <li class="text-sm text-muted">No candidates are listed for this office.</li>
                                @endforelse
                            </ul>
                        </article>
                        @foreach ($position->candidates as $candidate)<x-platform-modal :candidate="$candidate" />@endforeach
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($faqs->isNotEmpty())
        <section class="border-t border-hairline bg-surface-soft">
            <div class="mx-auto grid max-w-6xl gap-10 px-4 py-16 sm:px-6 md:py-24 lg:grid-cols-[1fr_1.6fr]">
                <div>
                    <p class="eyebrow">Questions</p>
                    <h2 class="mt-2 text-display-sm font-normal">Frequently asked</h2>
                    <p class="mt-3 text-body">Official answers from COMELEC. Open Election Help if you have another question.</p>
                </div>
                <div class="divide-y divide-hairline rounded-xl border border-hairline bg-canvas">
                    @foreach ($faqs as $faq)
                        <details class="group px-6 py-5" @if ($faq->question === 'What is my vote receipt?') open @endif>
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-ink">
                                {{ $faq->question }}
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary-tint text-primary transition-transform group-open:rotate-45" aria-hidden="true">+</span>
                            </summary>
                            <p class="mt-3 text-sm leading-relaxed whitespace-pre-line text-body">{{ $faq->answer }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="mesh-dark text-white">
        <div class="mx-auto flex max-w-6xl flex-col items-start gap-8 px-4 py-16 sm:px-6 md:flex-row md:items-center md:justify-between md:py-20">
            <div>
                <h2 class="text-[32px] leading-tight font-normal tracking-[-0.6px] text-white sm:text-display-lg">Your vote. Your receipt.</h2>
                <p class="mt-3 max-w-xl text-on-dark-soft">Check that a ballot you cast is sealed in the chain.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                @auth
                    <x-button :href="$destination" variant="white" size="lg">{{ $action }}</x-button>
                @else
                    <x-button :href="route('login')" variant="white" size="lg">Sign in</x-button>
                @endauth
                <x-button :href="route('verify.show')" variant="outline-dark" size="lg">Verify a receipt</x-button>
            </div>
        </div>
    </section>
</x-layouts.app>
