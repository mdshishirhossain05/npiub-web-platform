<script setup lang="ts">
import {computed,ref,watchEffect,onBeforeUnmount} from 'vue'
import {DropdownMenuRoot,DropdownMenuTrigger,DropdownMenuContent,DropdownMenuRadioGroup,DropdownMenuRadioItem,DropdownMenuItemIndicator} from 'reka-ui'
import {Search,X,ChevronDown,Check} from 'lucide-vue-next'
type Term={id:string;label:string;element:HTMLElement;events:HTMLElement[]}
const props=defineProps<{terms:Term[]}>()
const query=ref(''),selected=ref('all')
const activeLabel=computed(()=>props.terms.find(t=>t.id===selected.value)?.label||'All terms')
const matches=computed(()=>props.terms.flatMap(t=>(selected.value==='all'||selected.value===t.id)?t.events.filter(e=>(e.textContent||'').toLowerCase().includes(query.value.trim().toLowerCase())):[]))
watchEffect(()=>{const visible=new Set(matches.value);for(const term of props.terms){const chosen=selected.value==='all'||selected.value===term.id;term.element.hidden=!chosen||!!query.value.trim()&&!term.events.some(e=>visible.has(e));for(const event of term.events)event.hidden=!visible.has(event)}})
onBeforeUnmount(()=>{for(const term of props.terms){term.element.hidden=false;for(const e of term.events)e.hidden=false}})
function reset(){query.value='';selected.value='all'}
</script>
<template>
 <div class="academic-calendar-toolbar">
  <div class="academic-calendar-search"><Search :size="18" aria-hidden="true"/><input v-model="query" type="search" aria-label="Search academic events" placeholder="Search events or dates"><button v-if="query" type="button" aria-label="Clear event search" @click="query=''"><X :size="17" aria-hidden="true"/></button></div>
  <DropdownMenuRoot v-if="terms.length>1"><DropdownMenuTrigger class="academic-calendar-filter" aria-label="Filter academic term">{{activeLabel}} <ChevronDown :size="16" aria-hidden="true"/></DropdownMenuTrigger><DropdownMenuContent class="academic-calendar-menu" :side-offset="5" align="start"><DropdownMenuRadioGroup v-model="selected"><DropdownMenuRadioItem class="academic-calendar-option" value="all"><span>All terms</span><DropdownMenuItemIndicator><Check :size="16" aria-hidden="true"/></DropdownMenuItemIndicator></DropdownMenuRadioItem><DropdownMenuRadioItem v-for="term in terms" :key="term.id" :value="term.id" class="academic-calendar-option"><span>{{term.label}}</span><DropdownMenuItemIndicator><Check :size="16" aria-hidden="true"/></DropdownMenuItemIndicator></DropdownMenuRadioItem></DropdownMenuRadioGroup></DropdownMenuContent></DropdownMenuRoot>
  <button v-if="query||selected!=='all'" type="button" class="academic-calendar-reset" @click="reset">Reset</button>
  <p role="status">{{matches.length}} {{matches.length===1?'event':'events'}}</p>
 </div>
 <p v-if="query.trim()&&!matches.length" class="academic-empty-state">No matching academic events.</p>
</template>