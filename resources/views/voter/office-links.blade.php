<ul class="office-links">
    @foreach ($election->positions as $office)
        <li><a href="#office-{{ $office->id }}" @if($mobile ?? false) @click="$refs.mobileOffices.open = false" @endif>
            <span class="min-w-0 break-words">{{ $office->title }}</span>
            <span :class="choices[{{ $office->id }}].length ? 'text-primary' : 'text-muted'" x-text="status({{ $office->id }})">Unanswered</span>
        </a></li>
    @endforeach
</ul>
