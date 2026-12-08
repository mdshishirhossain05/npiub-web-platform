<script setup lang="ts">
import {computed, onMounted, ref, shallowRef, watch} from 'vue'
import {Search, X} from 'lucide-vue-next'

const term=ref('')
const entries=shallowRef<HTMLElement[]>([])
const normalized=computed(()=>term.value.trim().toLocaleLowerCase())
const matches=(entry:HTMLElement)=>!normalized.value||(entry.dataset.memberSearch||'').toLocaleLowerCase().includes(normalized.value)
const count=computed(()=>entries.value.filter(matches).length)
function update(){for(const entry of entries.value)entry.hidden=!matches(entry)}
onMounted(()=>{entries.value=Array.from(document.querySelectorAll<HTMLElement>('#board-members [data-member-search]'));update()})
watch(normalized,update)
</script>

<template>
  <div class="board-directory-tools">
    <div class="board-search-field">
      <Search :size="18" aria-hidden="true"/>
      <label class="sr-only" for="board-member-search">Search members</label>
      <input id="board-member-search" v-model="term" type="search" placeholder="Find a member by name or role" autocomplete="off" aria-controls="board-member-directory">
      <button v-if="term" type="button" aria-label="Clear member search" @click="term=''"><X :size="17" aria-hidden="true"/></button>
    </div>
    <p role="status" class="board-search-status">{{ count }} of {{ entries.length }} {{ entries.length===1?'directory member':'directory members' }} shown</p>
  </div>
  <p v-if="!count && entries.length" class="board-no-results">No matching members. Try another name or role.</p>
</template>
