<h1>Starships</h1>
@if ($starships->isEmpty())
<p>No starships available.</p>
@else
<div class="buttons">
@foreach ($starships as $starship)
<button onclick="playSoundAndRedirect('audio2', {{ json_encode($starship['url'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES) }})">{{ $starship['name'] }}</button>
@endforeach
</div>
@endif
