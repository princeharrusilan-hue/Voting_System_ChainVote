@props(['name'])
<span class="party-list">@if (filled($name))<span class="sr-only">Affiliation: </span>{{ $name }}@else{{ 'Party-list not listed' }}@endif</span>
