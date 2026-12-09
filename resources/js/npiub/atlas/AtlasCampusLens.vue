<script setup lang="ts">
import {computed,ref,nextTick} from 'vue'
import {ArrowUpRight,Maximize2,X,ArrowLeft,ArrowRight} from 'lucide-vue-next'
type Photo={title:string;url:string;image?:string;note?:string;thumbnail?:string;original?:string;full?:string}
const props=withDefaults(defineProps<{items:Photo[];includeArchive?:boolean;department?:string}>(),{includeArchive:true,department:''})
const archive:Photo[]=[
 {title:'Graduates',image:'/images/convocation/graduates.webp',url:'/convocation',note:'First convocation · 2025'},
 {title:'The academic procession',image:'/images/convocation/procession.webp',url:'/convocation',note:'First convocation · 2025'},
 {title:'The ceremony',image:'/images/convocation/ceremony.webp',url:'/convocation',note:'First convocation · 2025'},
]
const photos=computed(()=>[...(props.includeArchive?archive:[]),...props.items.filter(p=>p.image).map(p=>({...p,note:props.includeArchive?'University gallery':(p.note||'Department gallery')}))])
const selected=ref(0)
const current=computed(()=>photos.value[selected.value])
const dialog=ref<HTMLDialogElement|null>(null),open=ref(false)
let opener:HTMLElement|null=null
function select(i:number){selected.value=(i+photos.value.length)%photos.value.length}
async function inspect(e:MouseEvent){opener=e.currentTarget as HTMLElement;open.value=true;await nextTick();dialog.value?.showModal()}
function close(){dialog.value?.close()}
function restore(){open.value=false;opener?.focus({preventScroll:true})}
</script>
<template>
<section id="moments-lens" class="atlas-lens atlas-gallery" aria-labelledby="lens-title">
  <div class="lens-topline"><span class="lens-kicker">{{department ? 'NPIUB / '+department : 'NPIUB / CAMPUS LIFE'}}</span><span class="lens-topline-rule"></span><a href="/galleries">University gallery <ArrowUpRight :size="17" aria-hidden="true"/></a></div>
  <div class="lens-composition">
    <div class="lens-heading">
      <span class="lens-eyebrow">THROUGH OUR LENS</span>
      <h2 id="lens-title">Moments<br><span>{{department ? 'from '+department+'.' : 'from NPIUB.'}}</span></h2>
      <p>{{department ? 'Explore the department through its own photographs.' : 'Explore the university through its own photographs.'}}</p>
      <div class="lens-caption" aria-live="polite">
        <span class="lens-caption-rule"></span>
        <small>{{current.note}}</small>
        <h3>{{current.title}}</h3>
        <a :href="current.url">{{department ? 'View original photograph' : 'Discover the story'}} <ArrowUpRight :size="18" aria-hidden="true"/></a>
      </div>
    </div>
    <div class="lens-photo-field">
      <div class="lens-fold" aria-hidden="true"></div>
      <button class="lens-photo" type="button" @click="inspect" :aria-label="'Enlarge '+current.title">
        <Transition name="lens-image" mode="out-in"><img :key="current.image" :src="current.image" :alt="current.title" loading="lazy" decoding="async"/></Transition>
        <span class="lens-enlarge"><Maximize2 :size="19" aria-hidden="true"/></span>
      </button>
      <div class="lens-index-label">SELECT A PHOTOGRAPH</div>
      <div class="lens-index" aria-label="Photograph selection">
        <button v-for="(p,i) in photos" :key="p.image||i" type="button" :aria-pressed="selected===i" :aria-label="'Select '+p.title" @click="select(i)" class="lens-choice">
          <img :src="p.thumbnail||p.image" alt="" loading="lazy" decoding="async"/><span>{{p.title}}</span>
        </button>
      </div>
    </div>
  </div>
  <div class="lens-bottom"><span>North Pacific International University of Bangladesh</span><a href="/galleries">Explore all moments <ArrowUpRight :size="22" aria-hidden="true"/></a></div>
  <dialog ref="dialog" class="lens-dialog" aria-label="Photograph viewer" @close="restore" @keydown.left.prevent="select(selected-1)" @keydown.right.prevent="select(selected+1)">
    <div class="lens-dialog-top"><span>{{department ? 'Department gallery' : 'University archive'}}</span><button type="button" autofocus @click="close" aria-label="Close photograph"><X :size="23"/></button></div>
    <img v-if="open" :src="current.original||current.full||current.image" :alt="current.title"/>
    <div class="lens-dialog-bottom"><div aria-live="polite"><strong>{{current.title}}</strong><p>{{current.note}}</p><a :href="current.url">{{department ? 'Original photograph' : 'Related page'}} <ArrowUpRight :size="15"/></a></div><div class="lens-dialog-nav"><button type="button" @click="select(selected-1)" aria-label="Previous photograph"><ArrowLeft :size="21"/></button><button type="button" @click="select(selected+1)" aria-label="Next photograph"><ArrowRight :size="21"/></button></div></div>
  </dialog>
</section>
</template>
