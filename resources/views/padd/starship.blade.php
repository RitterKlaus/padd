<h1>{{ $starship->name }}</h1>
<p>Space frame: {{ $starship->space_frame }}</p>
@foreach ($groups as $heading => $rows)
<div class="lcars-text-bar">
<h4>{{ $heading }}</h4>
</div>
<div class="buttons">
@foreach ($rows as $row)
@if (! $loop->first)
<div style="flex-basis: 100%; height: 0"></div>
@endif
@foreach ($row as $stat)
<button type="button"@if ($level = $starship->statLevel($stat)) class="{{ $level->cssClass() }}"@endif>{{ ucfirst($stat) }} {{ $starship->{$stat} }}</button>
@endforeach
@endforeach
</div>
@endforeach
