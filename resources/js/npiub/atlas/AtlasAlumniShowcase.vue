<script setup lang="ts">
import {computed,ref,onMounted,onUnmounted} from 'vue'
import {ArrowLeft,ArrowRight,ArrowUpRight,Quote,Pause,Play} from 'lucide-vue-next'
type Alumni={name:string;role?:string;photo?:string;quote?:string;url:string;batch?:string;department?:string;featured?:boolean}
const props=defineProps<{items:Alumni[];crest:string}>()
const page=ref(0),perPage=ref(2),playing=ref(true),hovered=ref(false),focused=ref(false)
let timer:ReturnType<typeof setInterval>|undefined
let reduced:MediaQueryList|undefined
const pages=computed(()=>Math.max(1,Math.ceil(props.items.length/perPage.value)))
const start=computed(()=>Math.min(page.value*perPage.value,Math.max(0,props.items.length-perPage.value)))
const visible=computed(()=>props.items.slice(start.value,start.value+perPage.value))
let media:MediaQueryList|undefined
function resize(){const oldStart=start.value;perPage.value=media?.matches?1:2;page.value=Math.min(pages.value-1,Math.floor(oldStart/perPage.value))}
function turn(step:number){page.value=(page.value+step+pages.value)%pages.value}
function manual(step:number){playing.value=false;turn(step)}
function focusOut(e:FocusEvent){if(!(e.currentTarget as HTMLElement).contains(e.relatedTarget as Node|null))focused.value=false}
onMounted(()=>{media=matchMedia('(max-width:767px)');resize();media.addEventListener('change',resize);reduced=matchMedia('(prefers-reduced-motion: reduce)');if(reduced.matches)playing.value=false;timer=setInterval(()=>{if(playing.value&&!hovered.value&&!focused.value&&!document.hidden&&!reduced?.matches&&pages.value>1)turn(1)},10000)})
onUnmounted(()=>{media?.removeEventListener('change',resize);if(timer)clearInterval(timer)})
let touchX=0,touchY=0
function touchStart(e:TouchEvent){touchX=e.changedTouches[0].clientX;touchY=e.changedTouches[0].clientY}
function touchEnd(e:TouchEvent){const dx=e.changedTouches[0].clientX-touchX,dy=e.changedTouches[0].clientY-touchY;if(Math.abs(dx)>55&&Math.abs(dx)>Math.abs(dy)*1.4&&pages.value>1)manual(dx<0?1:-1)}
</script>
<template>
<div class="alumni-showcase" aria-label="Alumni stories" @mouseenter="hovered=true" @mouseleave="hovered=false" @focusin="focused=true" @focusout="focusOut" @touchstart.passive="touchStart" @touchend.passive="touchEnd">
  <div class="alumni-stage alumni-duet" :class="{'alumni-single':visible.length===1}">
    <article v-for="(person,i) in visible" :key="person.url" class="alumni-featured alumni-story-card">
      <a :href="person.url" class="alumni-feature-portrait" :aria-label="'View profile: '+person.name">
        <img :src="person.photo||crest" :alt="person.photo?person.name:'University crest'" :class="{'portrait-fallback':!person.photo}" loading="lazy" decoding="async"/>
        
      </a>
      <div class="alumni-feature-copy">
        
        <Quote v-if="person.quote" class="alumni-quote-icon" :size="27" aria-hidden="true"/>
        <blockquote v-if="person.quote">{{person.quote}}</blockquote>
        <div class="alumni-person">
          <h3>{{person.name}}</h3>
          <p v-if="person.role">{{person.role}}</p>
          <p v-if="person.department||person.batch" class="alumni-credentials">{{[person.department,person.batch].filter(Boolean).join(' · ')}}</p>
        </div>
        <a :href="person.url" class="alumni-story-link">Read profile <ArrowUpRight :size="18" aria-hidden="true"/></a>
      </div>
    </article>
  </div>
  <div v-if="pages>1" class="alumni-navigation">
    
    <div class="alumni-nav-buttons"><button type="button" aria-label="Previous alumnus" @click="manual(-1)"><ArrowLeft :size="20"/></button><button type="button" :aria-label="playing?'Pause alumni rotation':'Play alumni rotation'" @click="playing=!playing"><Pause v-if="playing" :size="18"/><Play v-else :size="18"/></button><button type="button" aria-label="Next alumnus" @click="manual(1)"><ArrowRight :size="20"/></button></div>
  </div>
</div>
</template>
