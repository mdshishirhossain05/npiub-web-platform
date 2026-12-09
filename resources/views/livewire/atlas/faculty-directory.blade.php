<div>
@if($role==='deans')
<div class="academic-dean-toolbar">
    <p role="status">{{ $deans->count() }} {{ \Illuminate\Support\Str::plural('dean',$deans->count()) }}</p>
    <div class="academic-dean-search" role="search">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
        <input type="search" id="atlas-people-query" wire:model.live.debounce.400ms="search" aria-label="Search deans by name" placeholder="Find a dean">
        @if(filled($search))<button type="button" wire:click="$set('search', '')" aria-label="Clear dean search"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>@endif
    </div>
</div>
@else
<div class="atlas-archive-filter"><div><label for="atlas-people-query">Find a person</label><input id="atlas-people-query" type="search" wire:model.live.debounce.400ms="search" placeholder="Name or designation"></div>
@if($role==='staff')<div><label for="atlas-people-scope">Office or department</label><select id="atlas-people-scope" wire:model.live="scope"><option value="">All</option>@foreach($scopeOptions as $group=>$options)@if(count($options))<optgroup label="{{ ucfirst($group) }}">@foreach($options as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</optgroup>@endif @endforeach</select></div>
@elseif($role!=='deans')<div><label for="atlas-people-dept">Department</label><select id="atlas-people-dept" wire:model.live="department"><option value="">All departments</option>@foreach($departments as $dept)<option value="{{ $dept->slug }}">{{ $dept->name }}</option>@endforeach</select></div>@endif</div>
@endif
<div wire:loading.class="opacity-40" wire:target="search,department,scope,previousPage,nextPage,gotoPage">
@if($role==='deans')<div class="academic-dean-grid">@forelse($deans as $faculty)<div wire:key="dean-{{ $faculty->id }}"><x-atlas.academic-dean-directory-card :faculty="$faculty"/></div>@empty<p class="academic-empty-state">No deans match your search.</p>@endforelse</div>
@elseif($role==='staff')
@foreach(['Office Holders'=>$officeHolders,'Officers & Staff'=>$officeStaff] as $heading=>$members)@if($members->isNotEmpty())<section class="atlas-directory-group"><h2>{{ $heading }}</h2><div class="atlas-person-grid atlas-directory-people">@foreach($members as $member)<div wire:key="staff-{{ $member->id }}"><x-atlas.person :person="$member" :role="$member->officePage?->title"/></div>@endforeach</div></section>@endif @endforeach
@if($departmentGroups->isNotEmpty())<section class="atlas-directory-group"><h2>Departmental Officers</h2>@foreach($departmentGroups as $deptName=>$members)<h3>{{ $deptName }}</h3>@if($dept=$members->first()->department)<a class="text-link" href="{{ url('/departments/'.$dept->slug) }}">Visit department ↗</a>@endif<div class="atlas-person-grid atlas-directory-people">@foreach($members as $member)<div wire:key="dept-staff-{{ $member->id }}"><x-atlas.person :person="$member"/></div>@endforeach</div>@endforeach</section>@endif
@if($unplaced->isNotEmpty())<section class="atlas-directory-group"><h2>Other Officers</h2><div class="atlas-person-grid atlas-directory-people">@foreach($unplaced as $member)<div wire:key="other-{{ $member->id }}"><x-atlas.person :person="$member"/></div>@endforeach</div></section>@endif @if($total===0)<p>No matching officers.</p>@endif
@else<div class="atlas-person-grid atlas-directory-people">@forelse($people as $person)<div wire:key="faculty-{{ $person->id }}"><x-atlas.person :person="$person" :role="$person->department?->name"/></div>@empty<p>No matching faculty members.</p>@endforelse</div>{{ $people->links() }}@endif
</div></div>