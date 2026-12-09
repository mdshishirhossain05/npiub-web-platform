<script setup lang="ts">
import {ref,computed,watchEffect,onBeforeUnmount} from 'vue'
import {Search,X} from 'lucide-vue-next'
const props=defineProps<{entries:HTMLElement[]}>()
const query=ref('')
const visible=computed(()=>props.entries.filter(el=>(el.dataset.search||'').toLocaleLowerCase().includes(query.value.trim().toLocaleLowerCase())))
watchEffect(()=>{const active=new Set(visible.value);for(const entry of props.entries)entry.hidden=!active.has(entry)})
onBeforeUnmount(()=>{for(const entry of props.entries)entry.hidden=false})
</script>
<template><div class="dept-directory-toolbar"><div class="dept-directory-input"><Search :size="19" aria-hidden="true"/><input v-model="query" type="search" aria-label="Search faculty members" placeholder="Search by name or designation"><button v-if="query" type="button" aria-label="Clear faculty search" @click="query=''"><X :size="18"/></button></div><p role="status">{{visible.length}} of {{props.entries.length}} faculty members</p></div><p v-if="!visible.length" class="dept-empty">No matching faculty members.</p></template>
