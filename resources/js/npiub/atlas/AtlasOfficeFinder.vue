<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { DialogRoot, DialogTrigger, DialogPortal, DialogOverlay, DialogContent, DialogTitle, DialogDescription, DialogClose } from 'reka-ui'
import { Search, X, ArrowUpRight, Building2, Check } from 'lucide-vue-next'

type Office = { title: string; href: string; current: boolean }
const props=defineProps<{ offices: Office[] }>()
const open=ref(false)
const query=ref('')
const filtered=computed(()=>props.offices.filter(office=>office.title.toLocaleLowerCase().includes(query.value.trim().toLocaleLowerCase())))
watch(open, value=>{if(!value)query.value=''})
</script>

<template>
  <DialogRoot v-model:open="open">
    <DialogTrigger class="office-finder-trigger"><Search :size="17" aria-hidden="true"/> Find an office <span aria-hidden="true">↗</span></DialogTrigger>
    <DialogPortal to="#office-dialog-root">
      <DialogOverlay class="office-finder-overlay"/>
      <DialogContent class="office-finder-panel">
        <div class="office-finder-heading">
          <div><DialogTitle>University offices</DialogTitle><DialogDescription>Find the office you need.</DialogDescription></div>
          <DialogClose class="office-finder-close" aria-label="Close office finder"><X :size="21" aria-hidden="true"/></DialogClose>
        </div>
        <div class="office-finder-search"><Search :size="19" aria-hidden="true"/><label class="sr-only" for="office-finder-input">Search offices</label><input id="office-finder-input" v-model="query" type="search" placeholder="Search by office name" autocomplete="off" /></div>
        <p role="status" class="office-finder-count">{{ filtered.length }} {{ filtered.length === 1 ? 'office' : 'offices' }}</p>
        <div class="office-finder-results">
          <a v-for="office in filtered" :key="office.href" :href="office.href" :aria-current="office.current ? 'page' : undefined"><Building2 :size="18" aria-hidden="true"/><span>{{ office.title }}</span><Check v-if="office.current" :size="17" aria-hidden="true"/><ArrowUpRight v-else :size="17" aria-hidden="true"/></a>
          <p v-if="!filtered.length" class="office-finder-empty">No matching offices. Try another search.</p>
        </div>
        <a class="office-finder-all" href="/offices">View full office directory <ArrowUpRight :size="16" aria-hidden="true"/></a>
      </DialogContent>
    </DialogPortal>
  </DialogRoot>
</template>
