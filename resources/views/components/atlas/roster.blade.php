@props(['people'])
@php
$rank=fn($position)=>match(true){str_contains(strtolower((string)$position),'chief')&&(str_contains(strtolower((string)$position),'advisor')||str_contains(strtolower((string)$position),'adviser'))=>0,str_contains(strtolower((string)$position),'chairman')&&!str_contains(strtolower((string)$position),'vice')=>0,str_contains(strtolower((string)$position),'vice')&&str_contains(strtolower((string)$position),'chairman')=>1,str_contains(strtolower((string)$position),'secretary')=>2,str_contains(strtolower((string)$position),'treasurer')=>3,default=>4};
$sorted=$people->sortBy(fn($member)=>$rank($member->position))->values();
$chair=$sorted->first(fn($member)=>$rank($member->position)===0);
$exec=$chair?$sorted->filter(fn($m)=>$rank($m->position)>=1&&$rank($m->position)<4):collect();
$members=$chair?$sorted->reject(fn($m)=>$m->id===$chair->id||$exec->contains('id',$m->id)):$sorted;
@endphp
@if($chair)<div class="atlas-roster-lead profile-roster-lead"><x-atlas.person :person="$chair" :role="$chair->position" :quote="$chair->home_quote" featured eager/></div>@endif
@if($exec->isNotEmpty())<div class="profile-grid">@foreach($exec as $member)<x-atlas.person :person="$member" :role="$member->position"/>@endforeach</div>@endif
@if($members->isNotEmpty())<h3>{{ $sorted->first()?->type===\App\Models\Person::TYPE_ADVISER?'Advisors':'Members' }}</h3><div class="profile-grid">@foreach($members as $member)<x-atlas.person :person="$member" :role="$member->position"/>@endforeach</div>@endif