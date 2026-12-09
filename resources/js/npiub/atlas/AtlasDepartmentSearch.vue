<script setup lang="ts">
import {ref,computed,watchEffect,onBeforeUnmount} from 'vue'
import {Search,X,ChevronDown,Check} from 'lucide-vue-next'
import {DropdownMenuRoot,DropdownMenuTrigger,DropdownMenuContent,DropdownMenuRadioGroup,DropdownMenuRadioItem,DropdownMenuItemIndicator} from 'reka-ui'

const props=withDefaults(defineProps<{entries:HTMLElement[];compact?:boolean}>(),{compact:false})
const query=ref('')
const designation=ref('')
const roles=computed(()=>Array.from(new Set(props.entries.map(el=>el.dataset.designation?.trim()||'').filter(Boolean))).sort((a,b)=>a.localeCompare(b)))
const visible=computed(()=>props.entries.filter(el=>{
  const matchesQuery=(el.dataset.search||'').toLocaleLowerCase().includes(query.value.trim().toLocaleLowerCase())
  return matchesQuery&&(!props.compact||!designation.value||el.dataset.designation?.trim()===designation.value)
}))
const filterValue=computed({get:()=>designation.value ? 'role:'+designation.value : 'all',set:(value:string)=>{designation.value=value==='all'?'':value.slice(5)}})
function reset(){query.value='';designation.value=''}
watchEffect(()=>{const active=new Set(visible.value);for(const entry of props.entries)entry.hidden=!active.has(entry)})
onBeforeUnmount(()=>{for(const entry of props.entries)entry.hidden=false})
</script>
<template>
  <div :class="['dept-directory-toolbar',{'cse-filter-toolbar':compact}]">
    <div :class="compact?'flex flex-wrap items-center gap-2 min-w-0 cse-filter-controls':'dept-search-controls'">
      <div class="dept-directory-input"><Search :size="17" aria-hidden="true"/><input v-model="query" type="search" aria-label="Search faculty members" placeholder="Search by name or designation"><button v-if="query" type="button" aria-label="Clear faculty search" @click="query=''"><X :size="17" aria-hidden="true"/></button></div>
      <DropdownMenuRoot v-if="compact&&roles.length>1">
        <DropdownMenuTrigger class="cse-role-trigger" aria-label="Filter by designation"><span>{{designation||'All designations'}}</span><ChevronDown :size="15" aria-hidden="true"/></DropdownMenuTrigger>
        <DropdownMenuContent class="cse-role-menu" :side-offset="5" align="start">
          <DropdownMenuRadioGroup v-model="filterValue">
            <DropdownMenuRadioItem value="all" class="cse-role-option"><span>All designations</span><DropdownMenuItemIndicator><Check :size="15" aria-hidden="true"/></DropdownMenuItemIndicator></DropdownMenuRadioItem>
            <DropdownMenuRadioItem v-for="role in roles" :key="role" :value="'role:'+role" class="cse-role-option"><span>{{role}}</span><DropdownMenuItemIndicator><Check :size="15" aria-hidden="true"/></DropdownMenuItemIndicator></DropdownMenuRadioItem>
          </DropdownMenuRadioGroup>
        </DropdownMenuContent>
      </DropdownMenuRoot>
      <button v-if="compact&&(query||designation)" class="cse-filter-reset" type="button" @click="reset">Reset</button>
    </div>
    <p role="status">{{visible.length}} of {{props.entries.length}} faculty members</p>
  </div>
  <p v-if="!visible.length" class="dept-empty">No matching faculty members.</p>
</template>
