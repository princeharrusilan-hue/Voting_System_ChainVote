@php
    $themes = collect(\App\Enums\BackgroundTheme::prebuilt())->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all();
    if ($election->background_theme === \App\Enums\BackgroundTheme::Custom) $themes['custom'] = 'Current custom image';
    $locked = $election->exists && $election->isActive();
@endphp
<div class="card space-y-6">
    <x-form.input name="title" label="Title" :value="$election->title" required maxlength="150" />
    <x-form.textarea name="description" label="Description" :value="$election->description" rows="3" hint="Shown to voters and used by the chatbot." />
    <div class="grid gap-6 sm:grid-cols-2">
        <x-form.input name="start_at" type="datetime-local" label="Voting starts" :value="$election->start_at?->format('Y-m-d\TH:i')" required :readonly="$locked"
            :hint="$locked ? 'Voting has started; the start time is fixed.' : null" />
        <x-form.input name="end_at" type="datetime-local" label="Voting ends" :value="$election->end_at?->format('Y-m-d\TH:i')" required />
    </div>
    <x-form.select name="background_theme" label="Platform viewer theme" :options="$themes" :value="$election->background_theme?->value ?? 'minimal-light'"
        hint="COMELEC can change this later, upload a custom image, or override it per candidate." />
</div>
