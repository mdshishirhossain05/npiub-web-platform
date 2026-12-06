@props(['department','scholarships'=>false])
@if(!$scholarships)
@php $rows=collect($department->fee_items??[])->filter(fn($r)=>filled($r['description']??null)); @endphp
@if($rows->isNotEmpty())<div class="atlas-table"><table><thead><tr><th scope="col">Description</th><th scope="col">Cost (BDT)</th></tr></thead><tbody>@foreach($rows as $row)<tr><td>{{ $row['description'] }}</td><td>{{ $row['amount']??'' }}</td></tr>@endforeach</tbody></table></div>@endif
@if(filled($department->fee_structure))<div class="atlas-rich">{!! $department->fee_structure !!}</div>@endif
@else
@foreach($department->scholarship_groups??[] as $group)@php $rows=collect($group['rows']??[])->filter(fn($r)=>filled($r['label']??null)); @endphp
@if($rows->isNotEmpty())@if(filled($group['title']??null))<h3>{{ $group['title'] }}</h3>@endif<div class="atlas-table"><table><thead><tr><th scope="col">Criteria</th><th scope="col">Waiver</th></tr></thead><tbody>@foreach($rows as $row)<tr><td>{{ $row['label'] }}</td><td>{{ $row['value']??'' }}</td></tr>@endforeach</tbody></table></div>@endif @endforeach
@if(filled($department->scholarship_info))<div class="atlas-rich">{!! $department->scholarship_info !!}</div>@endif
@endif