<script setup lang="ts">
import {computed,ref,onMounted,onUnmounted} from 'vue'
import {ArrowLeft,ArrowRight,ArrowUpRight} from 'lucide-vue-next'
type Photo={title:string;url:string;image?:string}
const props=defineProps<{items:Photo[]}>()
const rail=ref<HTMLElement|null>(null)
const index=ref(0)
const current=computed(()=>props.items[index.value])
let frame=0
function go(i:number){
  const el=rail.value
  if(!el)return
  const next=Math.max(0,Math.min(props.items.length-1,i))
  const item=el.children[next] as HTMLElement|undefined
  if(!item)return
  const left=item.offsetLeft-(el.clientWidth-item.offsetWidth)/2
  el.scrollTo({left,behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'instant':'smooth'})
}
function update(){
  cancelAnimationFrame(frame)
  frame=requestAnimationFrame(()=>{
    const el=rail.value;if(!el)return
    const center=el.scrollLeft+el.clientWidth/2
    let closest=0,distance=Infinity
    Array.from(el.children).forEach((node,i)=>{const item=node as HTMLElement;const delta=Math.abs(item.offsetLeft+item.offsetWidth/2-center);if(delta<distance){distance=delta;closest=i}})
    index.value=closest
  })
}
onMounted(()=>{update()})
onUnmounted(()=>cancelAnimationFrame(frame))
</script>
<template>
<div class="campus-filmstrip" aria-label="Campus photographs">
  <div class="filmstrip-window" ref="rail" @scroll.passive="update" tabindex="0" aria-label="Scrollable campus gallery" @keydown.left.prevent="go(index-1)" @keydown.right.prevent="go(index+1)">
    <a v-for="(g,i) in items" :key="g.image||i" class="filmstrip-frame" :class="{'is-current':index===i}" :href="g.url" :aria-label="'Open album: '+g.title">
      <img :src="g.image" :alt="g.title" loading="lazy" decoding="async"/>
      <span class="filmstrip-number">{{String(i+1).padStart(2,'0')}}</span>
      <span class="filmstrip-overlay">{{g.title}} <ArrowUpRight :size="22"/></span>
    </a>
  </div>
  <div class="filmstrip-caption">
    <div class="filmstrip-current"><span class="small-tag">FROM THE UNIVERSITY GALLERY</span><a :href="current.url">{{current.title}} <ArrowUpRight :size="17"/></a></div>
    <div class="filmstrip-pagination"><span>{{String(index+1).padStart(2,'0')}} / {{String(items.length).padStart(2,'0')}}</span><span class="filmstrip-progress" aria-hidden="true"><i :style="{width:((index+1)/items.length*100)+'%'}"></i></span></div>
    <div v-if="items.length>1" class="filmstrip-buttons"><button type="button" aria-label="Previous campus photograph" :disabled="index===0" @click="go(index-1)"><ArrowLeft :size="20"/></button><button type="button" aria-label="Next campus photograph" :disabled="index===items.length-1" @click="go(index+1)"><ArrowRight :size="20"/></button></div>
  </div>
</div>
</template>
