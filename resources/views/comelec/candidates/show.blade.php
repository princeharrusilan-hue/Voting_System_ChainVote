<x-layouts.panel :title="$candidate->name">
    @php
        $media = $candidate->stanceMedia;
        $current = $candidate->viewSetting?->background_theme ?? 'inherit';
        $themeOptions = ['inherit' => 'Use election default ('.$election->theme()->label().')'] + collect($themes)->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all();
    @endphp
    <x-page-header :eyebrow="$election->title.' · '.$candidate->position->title" :title="$candidate->name" :subtitle="collect([$candidate->party_list, trim($candidate->course.' '.$candidate->year_level), 'Ballot no. '.$candidate->ballot_number])->filter()->implode(' · ')">
        <x-slot:actions>
            @if (auth()->user()->isAdmin())
                <x-button :href="route('admin.elections.show', $election)" variant="secondary" size="sm">Manage election</x-button>
            @endif
            <x-button type="button" variant="secondary" size="sm" x-data x-on:click="$dispatch('open-modal', 'platform-{{ $candidate->id }}')">Preview candidate profile</x-button>
            <x-button :href="route('comelec.candidates.index', $election)" variant="secondary" size="sm">All candidates</x-button>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" enctype="multipart/form-data" action="{{ route('comelec.candidates.profile.update',$candidate) }}" class="mt-6 max-w-3xl space-y-4" x-data="{ ready: false, theme: @js(old('background_theme', $current)) }" x-init="ready = true">
        @csrf @method('PUT')
        <input type="hidden" name="revision" value="{{ old('revision', $candidate->profileRevision()) }}">
        @if ($errors->any())<div class="card" role="alert"><strong>Check your changes</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @foreach (['platforms' => ['title'=>'Platform title', 'description'=>'Description'], 'experiences' => ['title'=>'Role or title','organization'=>'Organization','year'=>'Year']] as $kind => $fields)
            @php
                $single = $kind === 'platforms' ? 'platform' : 'experience';
                $rows = old('complete') ? old($kind, []) : $candidate->{$kind}->map(fn ($item) => $item->only(['id', ...array_keys($fields)]))->all();
            @endphp
            <section class="card" x-data="profileRows(@js(array_values($rows)))">
                <h2 class="section-title">{{ $kind === 'platforms' ? 'Platform' : 'Experience' }}</h2>
                <template x-for="(row,index) in rows" :key="row.key">
                    <div class="my-3 space-y-2 border-b border-hairline pb-3">
                        <input type="hidden" :name="'{{ $kind }}['+index+'][id]'" :value="row.id || ''">
                        @foreach ($fields as $field => $label)
                            <label class="block"><span class="label">{{ $label }}</span>
                                @if ($field === 'description')
                                    <textarea class="input" rows="2" maxlength="1000" :name="'{{ $kind }}['+index+'][description]'" x-model="row.description"></textarea>
                                @else
                                    <input class="input" :name="'{{ $kind }}['+index+'][{{ $field }}]'" {{ $field === 'title' ? 'required' : '' }} maxlength="{{ $field === 'year' ? 20 : 150 }}" x-model="row.{{ $field }}">
                                @endif
                            </label>
                        @endforeach
                        <button type="button" class="quiet-link min-h-11" @click="rows.splice(index,1)">Remove {{ $single }}</button>
                    </div>
                </template>
                <button type="button" class="btn btn-secondary btn-sm mt-3" @click="add(); $nextTick(() => $el.parentElement.querySelectorAll('input[required]')[rows.length-1]?.focus())">Add {{ $single }}</button>
            </section>
        @endforeach
        <section class="card space-y-3"><h2 class="section-title">In Favor / Against</h2>
            <x-form.textarea name="favor_text" label="In Favor (one point per line)" :value="$media?->favor_text" maxlength="2000" rows="3" />
            <x-form.textarea name="against_text" label="Against (one point per line)" :value="$media?->against_text" maxlength="2000" rows="3" />
            @if ($media?->imageUrl())<img src="{{ $media->imageUrl() }}" class="max-h-32 rounded-md" alt="Current stance material">
                <label class="block"><input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))> Remove current image</label>@endif
            <x-form.file name="image" label="Stance image (optional)" hint="JPG, PNG or WEBP." />
        </section>
        <section class="card space-y-3"><h2 class="section-title">Profile background</h2>
            <x-form.select name="background_theme" label="Theme" :options="$themeOptions" :value="$current" x-model="theme" />
            <div x-show="theme === 'custom'" x-cloak><x-form.file name="background_image" label="Custom image" /></div>
        </section>
        <input type="hidden" name="complete" :value="ready ? '1' : ''">
        <noscript><p>Enable JavaScript to edit this profile.</p></noscript>
        <button class="btn btn-primary" disabled :disabled="!ready">Save changes</button>
    </form>
    <x-platform-modal :candidate="$candidate" />
</x-layouts.panel>
