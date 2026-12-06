<script setup lang="ts">
import { computed, ref, onMounted } from 'vue'
import { ArrowUpRight, Search, X, Compass } from 'lucide-vue-next'
import { DialogRoot, DialogTrigger, DialogPortal, DialogOverlay, DialogContent, DialogTitle, DialogDescription, DialogClose } from 'reka-ui'
import type { Destination } from '../types'
const props = defineProps<{links:Destination[];directoryUrl:string;searchUrl:string}>()
const emit=defineEmits<{ready:[]}>()
const open=ref(false), query=ref('')
const matches=computed(()=>props.links.filter(i=>!query.value.trim()||(i.label+' '+i.group).toLocaleLowerCase().includes(query.value.trim().toLocaleLowerCase())))
const groups=computed(()=>[...new Set(matches.value.map(i=>i.group))].map(name=>({name,items:matches.value.filter(i=>i.group===name)})))
onMounted(()=>emit('ready'))
</script>
<template>
  <DialogRoot v-model:open="open" @update:open="value=>{if(!value)query=''}">
    <DialogTrigger class="np-explore-trigger" aria-label="Explore NPIUB"><Compass :size="18" aria-hidden="true"/> Explore NPIUB</DialogTrigger>
    <DialogPortal><DialogOverlay class="np-explore-overlay"/><DialogContent class="np-explore-dialog">
      <header class="np-explore-head"><div><p class="np-kicker">NPI University of Bangladesh</p><DialogTitle class="np-explore-title">Explore the university.</DialogTitle><DialogDescription>Find academic programmes, university offices, people and campus resources.</DialogDescription></div><DialogClose class="np-explore-close" aria-label="Close university explorer"><X :size="24" aria-hidden="true"/></DialogClose></header>
      <form :action="searchUrl" method="get" class="np-explore-search"><Search :size="20" aria-hidden="true"/><label for="np-explore-q" class="sr-only">Filter links or search the whole site</label><input id="np-explore-q" v-model="query" name="q" maxlength="200" type="search" placeholder="Find a page, service or department"/><button type="submit">Search site <ArrowUpRight :size="17" aria-hidden="true"/></button></form>
      <div class="np-explore-results" tabindex="0" aria-label="University destinations"><p v-if="query.trim()" role="status">{{matches.length}} matching navigation links</p><p v-if="!matches.length">No matching links. Use Search site to find published content.</p><section v-for="group in groups" :key="group.name" class="np-explore-group"><h3>{{group.name}}</h3><ul><li v-for="item in group.items" :key="item.url+item.label"><a :href="item.url" :target="item.target||undefined" :rel="item.target==='_blank'?'noopener noreferrer':undefined">{{item.label}}<ArrowUpRight :size="15" aria-hidden="true"/></a></li></ul></section></div>
      <footer class="np-explore-footer"><a :href="directoryUrl">View complete site directory <ArrowUpRight :size="16" aria-hidden="true"/></a></footer>
    </DialogContent></DialogPortal>
  </DialogRoot>
</template>
