<h1>Briefing</h1>
<div class="buttons">
@foreach ($handouts as $handout)
<button onclick="playSoundAndRedirect('audio2', {{ json_encode($handout['url'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES) }})">{{ $handout['title'] }}</button>
@endforeach
</div>
