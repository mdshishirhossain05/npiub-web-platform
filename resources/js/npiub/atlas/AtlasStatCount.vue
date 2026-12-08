<script setup lang="ts">
import {ref,shallowRef,computed,onMounted,onUnmounted} from 'vue'
const props=defineProps<{value:number|string;suffix?:string;animate:boolean}>()
const host=shallowRef<HTMLElement|null>(null)
const displayed=ref<string|number>(props.value)
const full=computed(()=>String(props.value)+(props.suffix||''))
let observer:IntersectionObserver|undefined
let frame=0
let preference:MediaQueryList|undefined
function finish(){cancelAnimationFrame(frame);observer?.disconnect();displayed.value=props.value}
function run(){
  if(!props.animate||preference?.matches||!/^\d+$/.test(String(props.value)))return
  const target=Number(props.value)
  if(!Number.isSafeInteger(target)||target<=0)return
  const start=performance.now()
  displayed.value=0
  const step=(now:number)=>{
    const t=Math.min(1,(now-start)/1750)
    displayed.value=t===1?props.value:Math.round(target*(1-Math.pow(1-t,3)))
    if(t<1)frame=requestAnimationFrame(step)
  }
  frame=requestAnimationFrame(step)
}
function motionChange(e:MediaQueryListEvent){if(e.matches)finish()}
onMounted(()=>{
  preference=matchMedia('(prefers-reduced-motion: reduce)')
  preference.addEventListener('change',motionChange)
  if(!props.animate||preference.matches||!host.value||!('IntersectionObserver' in window))return
  observer=new IntersectionObserver(entries=>{if(entries.some(e=>e.isIntersecting)){observer?.disconnect();run()}},{threshold:.35})
  observer.observe(host.value)
})
onUnmounted(()=>{finish();preference?.removeEventListener('change',motionChange)})
</script>
<template><strong ref="host" class="atlas-stat-number" :data-count-enabled="animate" :data-final-value="full"><span aria-hidden="true">{{displayed}}{{suffix}}</span><span class="sr-only">{{full}}</span></strong></template>
