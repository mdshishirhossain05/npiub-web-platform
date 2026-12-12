<script setup lang="ts">
import {ref,shallowRef,computed,onMounted,onUnmounted,nextTick} from 'vue'
import {DialogRoot,DialogTrigger,DialogPortal,DialogOverlay,DialogContent,DialogTitle,DialogDescription,DialogClose} from 'reka-ui'
import {ArrowUpRight,ArrowRight,Menu,Search,X,Sun,Moon,ChevronDown} from 'lucide-vue-next'
import {safeLink,type AtlasLink,type AtlasChrome} from './chrome'
const props=defineProps<{data:AtlasChrome;dark:boolean}>()
const emit=defineEmits<{toggleTheme:[];menuOpen:[]}>()
const d=props.data,open=ref(false),query=ref(''),category=ref(0),dropdown=ref<number|null>(null),stuck=ref(false)
const bar=shallowRef<HTMLElement|null>(null),sentinel=shallowRef<HTMLElement|null>(null),searchInput=shallowRef<HTMLInputElement|null>(null)
let observer:IntersectionObserver|undefined
let wordmarkObserver:ResizeObserver|undefined
const wordmarkTitle=shallowRef<HTMLElement|null>(null),wordmarkSubtitle=shallowRef<HTMLElement|null>(null)
function fitWordmark(){
 const title=wordmarkTitle.value,subtitle=wordmarkSubtitle.value
 if(!title||!subtitle)return
 title.style.removeProperty('--atlas-title-fit');subtitle.style.removeProperty('--atlas-subtitle-fit');subtitle.style.removeProperty('--atlas-subtitle-spacing')
 const compact=matchMedia('(max-width:1100px)').matches
 const range=document.createRange()
 const measure=(el:HTMLElement)=>{range.selectNodeContents(el);return range.getBoundingClientRect().width}
 if(compact){
  const available=title.parentElement?.clientWidth||0
  const width=measure(title),size=parseFloat(getComputedStyle(title).fontSize)
  if(available>0&&width>available)title.style.setProperty('--atlas-title-fit',(size*available/width*.995).toFixed(3)+'px')
 }
 if(!compact){
  // Desktop: the expansion is a small tracked line under the name. Its size is a
  // fixed share of the name's; letter-spacing alone stretches it to the same width.
  const target=measure(title),titleSize=parseFloat(getComputedStyle(title).fontSize)
  if(!(target>0&&titleSize>0))return
  subtitle.style.setProperty('--atlas-subtitle-fit',Math.max(11,titleSize*.36).toFixed(3)+'px')
  const natural=measure(subtitle),count=(subtitle.textContent||'').length
  if(natural>target)subtitle.style.setProperty('--atlas-subtitle-fit',(Math.max(11,titleSize*.36)*target/natural*.99).toFixed(3)+'px')
  else if(count>1)subtitle.style.setProperty('--atlas-subtitle-spacing',((target-natural)/(count-1)).toFixed(3)+'px')
  return
 }
 const target=measure(title),natural=measure(subtitle),size=parseFloat(getComputedStyle(subtitle).fontSize)
 if(target>0&&natural>0&&size>0){
  subtitle.style.setProperty('--atlas-subtitle-fit',(size*target/natural*(compact?.97:.89)).toFixed(3)+'px')
  const width=measure(subtitle)
  subtitle.style.setProperty('--atlas-subtitle-spacing',((target-width)/Math.max(1,(subtitle.textContent||'').length)).toFixed(3)+'px')
 }
}
const portal='https://npiub.pipilikasoft.com/'
const path=(url?:string)=>{try{return new URL(url||'#',location.origin).pathname.replace(/\/$/,'')||'/'}catch{return ''}}
const isPortal=(l:AtlasLink)=>{try{return new URL(l.url||'#',location.origin).hostname==='npiub.pipilikasoft.com'}catch{return false}}
const utilities=computed(()=>{
 const list=d.utilities.filter(l=>!isPortal(l))
 const calendar=list.findIndex(l=>path(l.url)==='/academic-calendar')
 const existing=list.find(l=>path(l.url)==='/convocation')
 const entry=d.directory.find(p=>path(p.loc)==='/convocation')
 if(calendar<0||(!entry&&!existing))return list
 const links=list.filter(l=>path(l.url)!=='/convocation')
 links.splice(links.findIndex(l=>path(l.url)==='/academic-calendar'),0,existing||{label:'Convocation',url:entry!.loc})
 return links
})
const mobile=ref(false),mobileExpanded=ref<number|null>(null)
let mobileMedia:MediaQueryList|undefined
function syncMobile(){mobile.value=!!mobileMedia?.matches;if(mobile.value)closeDropdown()}
function toggleMobileGroup(i:number){mobileExpanded.value=mobileExpanded.value===i?null:i}
const selected=computed(()=>d.groups[category.value])
const desktopGroup=computed(()=>dropdown.value===null?undefined:d.groups[dropdown.value])
const searchResults=computed(()=>d.directory.filter(x=>x.title.toLowerCase().includes(query.value.trim().toLowerCase())).slice(0,80))
const groupHref=(g:AtlasLink,i:number)=>g.url==='#'?'/navigation/directory#menu-'+(i+1):g.url
const current=(url?:string)=>!!url&&url!=='#'&&path(url)===path(location.href)&&new URL(url,location.origin).origin===location.origin
function show(i=0,focusSearch=false){dropdown.value=null;category.value=i;mobileExpanded.value=null;query.value='';open.value=true;emit('menuOpen');if(focusSearch)nextTick(()=>searchInput.value?.focus())}
function toggleDropdown(i:number){dropdown.value=dropdown.value===i?null:i;if(dropdown.value!==null)emit('menuOpen')}
function closeDropdown(restore=false){const i=dropdown.value;dropdown.value=null;if(restore&&i!==null)nextTick(()=>bar.value?.querySelector<HTMLButtonElement>('[data-atlas-menu="'+i+'"]')?.focus())}
function outside(e:PointerEvent){if(bar.value&&!bar.value.contains(e.target as Node))closeDropdown()}
function escape(e:KeyboardEvent){if(e.key==='Escape'&&dropdown.value!==null){e.preventDefault();closeDropdown(true)}}
function toggleTheme(){emit('toggleTheme')}
onMounted(()=>{mobileMedia=matchMedia('(max-width:1100px)');syncMobile();mobileMedia.addEventListener('change',syncMobile);fitWordmark();document.fonts.ready.then(fitWordmark);wordmarkObserver=new ResizeObserver(fitWordmark);if(wordmarkTitle.value)wordmarkObserver.observe(wordmarkTitle.value);window.addEventListener('resize',fitWordmark);if(sentinel.value){observer=new IntersectionObserver(([entry])=>{stuck.value=!entry.isIntersecting&&entry.boundingClientRect.top<0},{threshold:0});observer.observe(sentinel.value)}document.addEventListener('pointerdown',outside);document.addEventListener('keydown',escape)})
onUnmounted(()=>{mobileMedia?.removeEventListener('change',syncMobile);observer?.disconnect();wordmarkObserver?.disconnect();window.removeEventListener('resize',fitWordmark);document.removeEventListener('pointerdown',outside);document.removeEventListener('keydown',escape)})
</script>
<template>
<header class="atlas-header atlas-header-refined">
<div class="atlas-utility-strip"><span class="atlas-approval">{{d.approval}}</span><nav class="atlas-utilities" aria-label="Utility navigation"><a v-for="l in utilities" :key="l.url" :href="safeLink(l.url)" :target="l.target||undefined" rel="noopener" :aria-current="current(l.url)?'page':undefined">{{l.label}}</a></nav></div>
<a class="atlas-brand atlas-brand-full" :href="d.homeUrl||'/campus-design'" aria-label="NPI University of Bangladesh — home"><img :src="d.crest" alt="University crest" width="80" height="80"><div><strong ref="wordmarkTitle">NPI University of Bangladesh (NPIUB)</strong><span ref="wordmarkSubtitle" class="atlas-brand-expansion">North Pacific International University of Bangladesh</span></div></a>
<div class="atlas-header-right"><div class="atlas-actions"><button class="icon-button atlas-search-button" aria-label="Search university" @click="show(0,true)"><Search :size="22"/></button><button class="icon-button theme-button" aria-label="Toggle colour theme" :aria-pressed="dark" @click="toggleTheme"><Sun v-if="dark" :size="21"/><Moon v-else :size="21"/></button><a class="apply-button" href="/admissions">Apply <ArrowUpRight :size="20"/></a>
<DialogRoot v-model:open="open" @update:open="value=>{if(value){closeDropdown();mobileExpanded=null;emit('menuOpen')}}"><DialogTrigger as-child><button class="menu-button" aria-label="Open university menu"><Menu :size="24"/><span>Menu</span></button></DialogTrigger><DialogPortal><DialogOverlay class="atlas-overlay"/><DialogContent class="atlas-dialog" :class="{'atlas-dark':dark,'atlas-mobile-dialog':mobile}">
<div class="dialog-top"><div><span class="small-tag">UNIVERSITY DIRECTORY</span><DialogTitle>Explore NPIUB.</DialogTitle><DialogDescription>Find a place, programme, person or service.</DialogDescription></div><DialogClose class="icon-button" aria-label="Close menu"><X :size="26"/></DialogClose></div>
<form class="atlas-search-form" action="/search" method="get"><div class="dialog-search"><Search :size="21"/><input ref="searchInput" name="q" v-model="query" aria-label="Find university pages" placeholder="Search university…"><button class="atlas-search-submit" type="submit" aria-label="Submit search"><ArrowRight :size="21"/></button></div><button type="submit" class="atlas-advanced-search">Advanced search <ArrowUpRight :size="14"/></button></form>
<div v-if="mobile&&!query.trim()" class="atlas-mobile-cta"><a class="apply-button" href="/admissions">Apply for admission <ArrowUpRight :size="18"/></a><a class="atlas-mobile-portal" :href="portal" target="_blank" rel="noopener">i-EMS <ArrowUpRight :size="18"/></a></div>
<div v-if="query.trim()" class="dialog-results"><a v-for="p in searchResults" :key="p.loc" :href="safeLink(p.loc)"><small>{{p.group}}</small>{{p.title}}<ArrowUpRight :size="19"/></a><p v-if="!searchResults.length">No matching pages.</p></div>
<nav v-else-if="mobile" class="atlas-mobile-groups" aria-label="Main navigation"><div v-for="(g,i) in d.groups" :key="i" class="atlas-mobile-group"><button v-if="g.items?.length" :aria-expanded="mobileExpanded===i" :aria-controls="'atlas-mobile-group-'+i" @click="toggleMobileGroup(i)">{{g.label}}<ChevronDown :size="18"/></button><a v-else :href="safeLink(groupHref(g,i))" :target="g.target||undefined" rel="noopener">{{g.label}}<ArrowUpRight :size="17"/></a><div v-if="mobileExpanded===i" :id="'atlas-mobile-group-'+i" class="atlas-mobile-sublinks"><a :href="safeLink(groupHref(g,i))" :target="g.target||undefined" rel="noopener">{{g.label}} overview <ArrowUpRight :size="15"/></a><template v-for="(l,k) in g.items||[]" :key="k"><div v-if="l.divider" class="atlas-menu-divider" aria-hidden="true"/><h3 v-else-if="l.heading&&!l.url">{{l.heading}}</h3><a v-else-if="l.url" :class="{'atlas-menu-heading':l.heading,'atlas-department-link':path(l.url).startsWith('/departments/')}" :href="safeLink(l.url)" :target="l.target||undefined" rel="noopener" :aria-current="current(l.url)?'page':undefined">{{l.label||l.heading}}<ArrowUpRight :size="15"/></a></template></div></div></nav>
<div v-else class="dialog-categories"><nav aria-label="Navigation categories"><button v-for="(g,i) in d.groups" :key="i" :class="{active:category===i}" :aria-pressed="category===i" @click="category=i">{{g.label}}<ArrowRight :size="20"/></button></nav><div class="dialog-results"><a v-if="selected" :href="safeLink(groupHref(selected,category))" :target="selected.target||undefined" rel="noopener">{{selected.label}} overview <ArrowUpRight :size="18"/></a><template v-for="(l,i) in selected?.items||[]" :key="i"><div v-if="l.divider" class="atlas-menu-divider" aria-hidden="true"/><h3 v-else-if="l.heading&&!l.url">{{l.heading}}</h3><a v-else-if="l.url" :class="{'atlas-menu-heading':l.heading}" :href="safeLink(l.url)" :target="l.target||undefined" rel="noopener" :aria-current="current(l.url)?'page':undefined">{{l.label||l.heading}}<ArrowUpRight :size="18"/></a></template></div></div>
<div class="dialog-foot"><a href="/navigation/pages">All pages <ArrowUpRight :size="16"/></a><a href="/navigation/directory">Site directory <ArrowUpRight :size="16"/></a><a v-for="l in utilities" :key="l.url" :href="safeLink(l.url)" :target="l.target||undefined" rel="noopener">{{l.label}}</a><a v-if="!mobile" :href="portal" target="_blank" rel="noopener">i-EMS <ArrowUpRight :size="16"/></a><a v-if="!mobile" href="/admissions">Apply <ArrowUpRight :size="16"/></a><button class="atlas-dialog-theme" @click="toggleTheme"><Sun v-if="dark" :size="17"/><Moon v-else :size="17"/> {{dark?'Light mode':'Dark mode'}}</button></div>
</DialogContent></DialogPortal></DialogRoot></div></div></header>
<div ref="sentinel" class="atlas-nav-sentinel" aria-hidden="true"></div>
<div ref="bar" class="atlas-sticky-nav" :class="{'is-stuck':stuck}" @focusout="e=>{if(e.relatedTarget&&!bar?.contains(e.relatedTarget as Node))closeDropdown()}">
<nav class="atlas-main-nav atlas-main-nav-refined" aria-label="Main navigation"><a v-if="stuck" class="atlas-compact-home" :href="d.homeUrl||'/campus-design'" aria-label="University home"><img :src="d.crest" alt="" width="34" height="34"></a><div class="atlas-nav-track"><template v-for="(g,i) in d.groups" :key="i"><button v-if="g.items?.length" :data-atlas-menu="i" :aria-expanded="dropdown===i" aria-controls="atlas-desktop-mega" :class="{'nav-selected':dropdown===i||current(g.url)||g.items.some(l=>current(l.url))}" @click="toggleDropdown(i)">{{g.label}}<ChevronDown :size="15"/></button><a v-else :href="safeLink(groupHref(g,i))" :target="g.target||undefined" rel="noopener" :aria-current="current(g.url)?'page':undefined">{{g.label}}<ArrowUpRight :size="15"/></a></template></div><a class="atlas-iems-button" :href="portal" target="_blank" rel="noopener">i-EMS <ArrowUpRight :size="16"/></a><button v-if="stuck" class="atlas-compact-menu" aria-label="Open full university menu" @click="show()"><Menu :size="21"/></button></nav>
<section v-if="desktopGroup&&dropdown!==null" id="atlas-desktop-mega" class="atlas-mega-panel" :aria-label="desktopGroup.label+' submenu'"><div class="atlas-mega-intro"><span class="small-tag">Explore NPIUB</span><h2>{{desktopGroup.label}}</h2><a class="text-link" :href="safeLink(groupHref(desktopGroup,dropdown))" :target="desktopGroup.target||undefined" rel="noopener">View overview <ArrowUpRight :size="19"/></a><button class="atlas-mega-close" aria-label="Close submenu" @click="closeDropdown(true)"><X :size="20"/></button></div><div class="atlas-mega-links"><template v-for="(l,i) in desktopGroup.items||[]" :key="i"><div v-if="l.divider" class="atlas-menu-divider" aria-hidden="true"/><h3 v-else-if="l.heading&&!l.url">{{l.heading}}</h3><a v-else-if="l.url" :class="{'atlas-menu-heading':l.heading}" :href="safeLink(l.url)" :target="l.target||undefined" rel="noopener" :aria-current="current(l.url)?'page':undefined">{{l.label||l.heading}}<ArrowUpRight :size="16"/></a></template></div></section>
</div>
</template>
