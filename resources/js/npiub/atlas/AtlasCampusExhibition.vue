<script setup lang="ts">
import {computed,ref,nextTick} from 'vue'
import {ArrowUpRight,ArrowRight,Maximize2,X} from 'lucide-vue-next'
type Photo={title:string;url:string;image?:string}
const props=defineProps<{items:Photo[]}>()
const archive=[
 {title:'Graduates',image:'/images/convocation/graduates.webp',url:'/convocation',note:'The first convocation · 2025'},
 {title:'The academic procession',image:'/images/convocation/procession.webp',url:'/convocation',note:'The first convocation · 2025'},
 {title:'The ceremony',image:'/images/convocation/ceremony.webp',url:'/convocation',note:'The first convocation · 2025'},
]
const collection=computed(()=>[...archive,...props.items.filter(p=>p.image).map(p=>({...p,note:'University gallery'}))])
const selected=ref(0)
const dialog=ref<HTMLDialogElement|null>(null)
const isOpen=ref(false)
let opener:HTMLElement|null=null
const current=computed(()=>collection.value[selected.value])
async function openPhoto(i:number,event:MouseEvent){selected.value=i;isOpen.value=true;opener=event.currentTarget as HTMLElement;await nextTick();dialog.value?.showModal()}
function closePhoto(){dialog.value?.close()}
function restore(){isOpen.value=false;opener?.focus({preventScroll:true})}
function move(step:number){selected.value=(selected.value+step+collection.value.length)%collection.value.length}
</script>
<template>
<section id="moments-exhibition" class="atlas-exhibition" aria-labelledby="exhibition-heading">
  <header class="exhibition-masthead">
    <div class="exhibition-mast-copy"><span class="small-tag">THE UNIVERSITY IN PHOTOGRAPHS</span><h2 id="exhibition-heading">Moments<br><span>from NPIUB.</span></h2></div>
    <div class="exhibition-mast-aside"><p>University life, seen through the photographs of our own archive.</p><a href="/galleries">Explore the gallery <ArrowUpRight :size="18" aria-hidden="true"/></a></div>
  </header>
  <div class="exhibition-wall">
    <figure class="exhibition-hero">
      <button type="button" class="exhibition-photo" @click="openPhoto(0,$event)" aria-label="View graduates photograph">
        <img :src="archive[0].image" alt="Graduates at NPIUB's first convocation" loading="lazy" decoding="async"/>
        <span class="exhibition-enlarge"><Maximize2 :size="19" aria-hidden="true"/></span>
      </button>
      <figcaption><span>Graduates</span><small>The first convocation, 2025</small></figcaption>
    </figure>
    <div class="exhibition-margin"><span>THE FIRST CONVOCATION</span><span class="exhibition-rule"></span><span>2025</span></div>
    <div class="exhibition-pair">
      <figure class="exhibition-procession">
        <button type="button" class="exhibition-photo" @click="openPhoto(1,$event)" aria-label="View academic procession photograph"><img :src="archive[1].image" alt="Academic procession at NPIUB's first convocation" loading="lazy" decoding="async"/><span class="exhibition-enlarge"><Maximize2 :size="19" aria-hidden="true"/></span></button>
        <figcaption><span>The academic procession</span><small>University archive</small></figcaption>
      </figure>
      <div class="exhibition-side">
        <div class="exhibition-edition"><span>From the archive</span><h3>Our first<br>convocation.</h3><a href="/convocation">Discover the event <ArrowUpRight :size="18" aria-hidden="true"/></a></div>
        <figure class="exhibition-ceremony"><button type="button" class="exhibition-photo" @click="openPhoto(2,$event)" aria-label="View ceremony photograph"><img :src="archive[2].image" alt="NPIUB's first convocation ceremony" loading="lazy" decoding="async"/><span class="exhibition-enlarge"><Maximize2 :size="19" aria-hidden="true"/></span></button><figcaption><span>The ceremony</span></figcaption></figure>
      </div>
    </div>
  </div>
  <footer class="exhibition-bottom"><span>North Pacific International University of Bangladesh</span><a href="/galleries">Enter the university gallery <ArrowRight :size="22" aria-hidden="true"/></a></footer>
  <dialog ref="dialog" class="exhibition-dialog" aria-label="University photograph viewer" @close="restore" @keydown.left.prevent="move(-1)" @keydown.right.prevent="move(1)">
    <div class="exhibition-dialog-head"><span>University archive</span><button type="button" @click="closePhoto" aria-label="Close photograph" autofocus><X :size="24"/></button></div>
    <img :src="isOpen?current.image:undefined" :alt="current.title" class="exhibition-dialog-photo"/>
    <div class="exhibition-dialog-foot"><div aria-live="polite"><strong>{{current.title}}</strong><p>{{current.note}}</p><a :href="current.url">View related page <ArrowUpRight :size="15" aria-hidden="true"/></a></div><div class="exhibition-viewer-nav"><button type="button" @click="move(-1)" aria-label="Previous photograph"><ArrowRight :size="21" style="transform:rotate(180deg)"/></button><button type="button" @click="move(1)" aria-label="Next photograph"><ArrowRight :size="21"/></button></div></div>
  </dialog>
</section>
</template>
