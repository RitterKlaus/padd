<h1>{{ $starship->name }}</h1>
<p class="space-frame">{{ $starship->space_frame }}</p>
@foreach ($groups as $heading => $rows)
<div class="lcars-text-bar">
<h4>{{ $heading }}</h4>
</div>
<div class="stats">
@foreach ($rows as $row)
@foreach ($row as $stat)
<div class="stat{{ ($level = $starship->statLevel($stat)) ? ' '.$level->cssClass() : '' }}"><span>{{ ucfirst($stat) }}</span><span>{{ str_pad((string) $starship->{$stat}, 2, '0', STR_PAD_LEFT) }}</span></div>
@endforeach
@for ($i = count($row); $i < 3; $i++)
<div></div>
@endfor
@endforeach
</div>
@endforeach
