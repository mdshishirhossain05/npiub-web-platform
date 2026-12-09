<script setup lang="ts">
import {ArrowUpRight} from 'lucide-vue-next'
type Publication={title:string;url:string;date?:string;excerpt?:string}
defineProps<{items:Publication[];title:string}>()
</script>
<template>
  <section class="atlas-pad atlas-research" v-if="items.length"><div class="section-top"><div><span class="small-tag">RESEARCH &amp; INNOVATION</span><h2>{{title}}<span class="period">.</span></h2></div><a class="text-link" href="/research">Explore research <ArrowUpRight :size="20"/></a></div><a v-for="r in items" :key="r.url" :href="r.url" class="research-row"><span class="research-date"><small>{{r.date||'Research'}}</small></span><h3>{{r.title}}</h3><p>{{r.excerpt}}</p><ArrowUpRight :size="25"/></a></section>
</template>
