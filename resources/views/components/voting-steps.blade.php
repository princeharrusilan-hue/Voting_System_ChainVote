@props(['current'])
<ol class="voting-steps" aria-label="Voting progress">
    @foreach (['Ballot', 'Review', 'Receipt'] as $step)
        <li @class(['step-current' => $loop->iteration === $current, 'step-complete' => $loop->iteration < $current]) @if($loop->iteration === $current) aria-current="step" @endif>
            <span class="step-number" aria-hidden="true">
                @if ($loop->iteration < $current)<x-ui-icon name="check" :size="12" />@else{{ $loop->iteration }}@endif
            </span>
            {{ $step }}
        </li>
    @endforeach
</ol>
