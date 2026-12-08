<script setup lang="ts">
import {computed} from 'vue'
import {ArrowUpRight} from 'lucide-vue-next'
type Photo={title:string;url:string;image?:string}
const props=defineProps<{items:Photo[]}>()
const primary=computed(()=>props.items.slice(0,3))
const supporting=computed(()=>props.items.slice(3))
</script>
<template>
<div class="campus-editorial" aria-label="Campus photographs">
  <div class="campus-editorial-stage" :class="'moments-count-'+primary.length">
    <a v-for="(photo,i) in primary" :key="photo.image||i" :href="photo.url" class="moment-frame" :class="{'moment-lead':i===0}">
      <img :src="photo.image" :alt="photo.title" loading="lazy" decoding="async"/>
      <span class="moment-index" aria-hidden="true">{{String(i+1).padStart(2,'0')}}</span>
      <span class="moment-caption"><span><small v-if="i===0">FROM THE UNIVERSITY GALLERY</small><strong>{{photo.title}}</strong></span><span class="moment-arrow"><ArrowUpRight :size="21" aria-hidden="true"/></span></span>
    </a>
  </div>
  <div v-if="supporting.length" class="moments-contact-sheet">
    <div class="moments-sheet-heading"><span class="small-tag">MORE MOMENTS</span><span>{{String(items.length).padStart(2,'0')}} photographs</span></div>
    <div class="moments-sheet-grid" :style="{'--moment-columns':Math.min(supporting.length,5)}">
      <a v-for="(photo,i) in supporting" :key="photo.image||i" :href="photo.url" class="moment-thumbnail">
        <div class="moment-thumb-image"><img :src="photo.image" :alt="photo.title" loading="lazy" decoding="async"/><span class="moment-index" aria-hidden="true">{{String(i+4).padStart(2,'0')}}</span></div>
        <span class="moment-thumb-caption"><strong>{{photo.title}}</strong><ArrowUpRight :size="17" aria-hidden="true"/></span>
      </a>
    </div>
  </div>
  <div class="moments-footer"><span>Life, learning and community at NPIUB.</span><a href="/galleries">Explore the full gallery <ArrowUpRight :size="19" aria-hidden="true"/></a></div>
</div>
</template>
