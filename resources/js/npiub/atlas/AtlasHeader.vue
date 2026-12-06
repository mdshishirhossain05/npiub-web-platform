<script setup lang="ts">
import {ref,computed} from 'vue'
import {DialogRoot,DialogTrigger,DialogPortal,DialogOverlay,DialogContent,DialogTitle,DialogDescription,DialogClose} from 'reka-ui'
import {ArrowUpRight,ArrowRight,Menu,Search,X,Sun,Moon} from 'lucide-vue-next'
import {safeLink,type AtlasLink,type AtlasChrome} from './chrome'
const props=defineProps<{data:AtlasChrome;dark:boolean}>()
const emit=defineEmits<{toggleTheme:[];menuOpen:[]}>()
const d=props.data,open=ref(false),query=ref(''),category=ref(0)
const selected=computed(()=>d.groups[category.value])
const searchResults=computed(()=>d.directory.filter(x=>x.title.toLowerCase().includes(query.value.trim().toLowerCase())).slice(0,80))
const groupHref=(g:AtlasLink,i:number)=>g.url==='#'?'/navigation/directory#menu-'+(i+1):g.url
function show(i=0){category.value=i;query.value='';open.value=true;emit('menuOpen')}
function toggleTheme(){emit('toggleTheme')}
</script>
<template>
<header class="atlas-header">
<a class="atlas-brand" :href="d.homeUrl||'/campus-design'"><img :src="d.crest" alt="University crest" width="53" height="53"><div><strong>NPI UNIVERSITY</strong><span>OF BANGLADESH</span></div></a>
<div class="atlas-header-right"><nav class="atlas-utilities" aria-label="Utility navigation"><a v-for="l in d.utilities" :key="l.label" :href="safeLink(l.url)" :target="l.target||undefined" rel="noopener">{{l.label}}</a><a href="https://npiub.pipilikasoft.com/" target="_blank" rel="noopener">i-EMS <ArrowUpRight :size="13"/></a></nav><div class="atlas-actions"><button class="icon-button" aria-label="Search university" @click="show()"><Search :size="23"/></button><button class="icon-button theme-button" aria-label="Toggle colour theme" @click="toggleTheme"><Sun v-if="dark" :size="21"/><Moon v-else :size="21"/></button><a class="apply-button" href="/admissions">Apply <ArrowUpRight :size="20"/></a>
<DialogRoot v-model:open="open" @update:open="value=>{if(value)emit('menuOpen')}"><DialogTrigger as-child><button class="menu-button" aria-label="Open university menu"><Menu :size="24"/><span>Menu</span></button></DialogTrigger><DialogPortal><DialogOverlay class="atlas-overlay"/><DialogContent class="atlas-dialog" :class="{'atlas-dark':dark}">
<div class="dialog-top"><div><span class="small-tag">UNIVERSITY DIRECTORY</span><DialogTitle>Explore NPIUB.</DialogTitle><DialogDescription>Find a place, programme, person or service.</DialogDescription></div><DialogClose class="icon-button" aria-label="Close menu"><X :size="26"/></DialogClose></div>
<div class="dialog-search"><Search :size="24"/><input v-model="query" aria-label="Find university pages" placeholder="Search all published pages…"><a href="/search">Advanced search <ArrowUpRight :size="16"/></a></div>
<div v-if="query.trim()" class="dialog-results"><a v-for="p in searchResults" :key="p.loc" :href="safeLink(p.loc)"><small>{{p.group}}</small>{{p.title}}<ArrowUpRight :size="19"/></a><p v-if="!searchResults.length">No matching pages.</p></div>
<div v-else class="dialog-categories"><nav aria-label="Navigation categories"><button v-for="(g,i) in d.groups" :key="i" :class="{active:category===i}" @click="category=i">{{g.label}}<ArrowRight :size="20"/></button></nav><div class="dialog-results"><a v-if="selected" :href="safeLink(groupHref(selected,category))">{{selected.label}} overview <ArrowUpRight :size="18"/></a><template v-for="(l,i) in selected?.items||[]" :key="i"><h3 v-if="l.heading&&!l.url">{{l.heading}}</h3><a v-else-if="l.url" :href="safeLink(l.url)" :target="l.target||undefined" rel="noopener">{{l.label||l.heading}}<ArrowUpRight :size="18"/></a></template></div></div>
<div class="dialog-foot"><a href="/navigation/pages">All pages <ArrowUpRight :size="16"/></a><a href="/navigation/directory">Site directory <ArrowUpRight :size="16"/></a><a v-for="l in d.utilities" :key="l.label" :href="safeLink(l.url)">{{l.label}}</a></div>
</DialogContent></DialogPortal></DialogRoot></div></div></header>
<nav class="atlas-main-nav" aria-label="Main navigation"><template v-for="(g,i) in d.groups" :key="i"><button v-if="g.items?.length" @click="show(i)">{{g.label}}<ArrowUpRight :size="15"/></button><a v-else :href="safeLink(groupHref(g,i))" :target="g.target||undefined" rel="noopener">{{g.label}}<ArrowUpRight :size="15"/></a></template></nav>

</template>