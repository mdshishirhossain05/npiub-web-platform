<script setup lang="ts">
import {computed,ref} from 'vue'
import {ArrowLeft,ArrowRight,ArrowUpRight,Quote} from 'lucide-vue-next'
type Alumni={name:string;role?:string;photo?:string;quote?:string;url:string;batch?:string;department?:string;featured?:boolean}
const props=defineProps<{items:Alumni[];crest:string}>()
const index=ref(0)
const current=computed(()=>props.items[index.value])
const nearby=computed(()=>props.items.length<2?[]:[1,2].slice(0,props.items.length-1).map(step=>({person:props.items[(index.value+step)%props.items.length],index:(index.value+step)%props.items.length})))
function select(i:number){if(props.items.length)index.value=(i+props.items.length)%props.items.length}
let touchX=0,touchY=0
function touchStart(e:TouchEvent){touchX=e.changedTouches[0].clientX;touchY=e.changedTouches[0].clientY}
function touchEnd(e:TouchEvent){const dx=e.changedTouches[0].clientX-touchX,dy=e.changedTouches[0].clientY-touchY;if(Math.abs(dx)>55&&Math.abs(dx)>Math.abs(dy)*1.4)select(index.value+(dx<0?1:-1))}
</script>
<template>
<div class="alumni-showcase" aria-label="Alumni stories" @touchstart.passive="touchStart" @touchend.passive="touchEnd">
  <div class="alumni-stage" :class="{'alumni-single':!nearby.length}">
    <article class="alumni-featured" :key="current.url" aria-live="polite">
      <a :href="current.url" class="alumni-feature-portrait" :aria-label="'View profile: '+current.name">
        <img :src="current.photo||crest" :alt="current.photo?current.name:'University crest'" :class="{'portrait-fallback':!current.photo}" loading="lazy" decoding="async"/>
        <span class="alumni-portrait-mark">{{String(index+1).padStart(2,'0')}}</span>
      </a>
      <div class="alumni-feature-copy">
        <span class="small-tag">{{current.featured?'FEATURED ALUMNUS':'ALUMNI STORY'}}</span>
        <Quote v-if="current.quote" class="alumni-quote-icon" :size="32" aria-hidden="true"/>
        <blockquote v-if="current.quote">{{current.quote}}</blockquote>
        <h3>{{current.name}}</h3>
        <p v-if="current.role">{{current.role}}</p>
        <p v-if="current.department||current.batch" class="alumni-credentials">{{[current.department,current.batch].filter(Boolean).join(' · ')}}</p>
        <a :href="current.url" class="alumni-story-link">Read profile <ArrowUpRight :size="18"/></a>
      </div>
    </article>
    <div v-if="nearby.length" class="alumni-nearby" aria-label="Other alumni stories">
      <button v-for="(entry,i) in nearby" :key="entry.person.url" class="alumni-preview" type="button" :aria-label="'Feature '+entry.person.name" @click="select(entry.index)">
        <img :src="entry.person.photo||crest" :alt="entry.person.photo?entry.person.name:'University crest'" :class="{'portrait-fallback':!entry.person.photo}" loading="lazy" decoding="async"/>
        <span><strong>{{entry.person.name}}</strong><small v-if="entry.person.role">{{entry.person.role}}</small><small v-if="entry.person.batch">{{entry.person.batch}}</small><span class="alumni-preview-action">View story <ArrowUpRight :size="15"/></span></span>
      </button>
    </div>
  </div>
  <div v-if="items.length>1" class="alumni-navigation">
    <span class="alumni-position" aria-live="polite">{{String(index+1).padStart(2,'0')}} / {{String(items.length).padStart(2,'0')}}</span>
    <div class="alumni-nav-buttons"><button type="button" aria-label="Previous alumnus" @click="select(index-1)"><ArrowLeft :size="20"/></button><button type="button" aria-label="Next alumnus" @click="select(index+1)"><ArrowRight :size="20"/></button></div>
  </div>
</div>
</template>
