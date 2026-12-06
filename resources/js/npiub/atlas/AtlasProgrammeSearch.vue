<script setup lang="ts">
import {ref} from 'vue'
import {SelectRoot,SelectTrigger,SelectValue,SelectPortal,SelectContent,SelectViewport,SelectItem,SelectItemText,SelectItemIndicator} from 'reka-ui'
import {Search,ChevronDown,Check,ArrowUpRight} from 'lucide-vue-next'
const props=withDefaults(defineProps<{initialTerm?:string;initialLevel?:string}>(),{initialTerm:'',initialLevel:''})
const term=ref(props.initialTerm),level=ref(props.initialLevel||'all')
const levels=[{value:'all',label:'All levels'},{value:'undergraduate',label:'Undergraduate'},{value:'graduate',label:'Graduate'},{value:'postgraduate',label:'Postgraduate'},{value:'diploma',label:'Diploma'},{value:'certificate',label:'Certificate'}]
</script>
<template>
<form class="atlas-programme-search" action="/academics" method="get" aria-label="Find a degree programme">
<div class="programme-intro"><span class="small-tag">Find your programme</span><h3>Follow your curiosity.</h3></div>
<div class="programme-field"><label for="atlas-degree-query">Programme or subject</label><div class="programme-input"><Search :size="21"/><input id="atlas-degree-query" v-model="term" type="search" name="q" maxlength="200" placeholder="e.g. Engineering, Business"/></div></div>
<div class="programme-field"><label for="atlas-degree-level">Degree level</label><SelectRoot v-model="level"><SelectTrigger id="atlas-degree-level" class="atlas-select-trigger"><SelectValue/><ChevronDown :size="18"/></SelectTrigger><SelectPortal><SelectContent class="atlas-select-content" position="popper" :side-offset="6"><SelectViewport><SelectItem v-for="option in levels" :key="option.value" :value="option.value" class="atlas-select-item"><SelectItemText>{{option.label}}</SelectItemText><SelectItemIndicator><Check :size="17"/></SelectItemIndicator></SelectItem></SelectViewport></SelectContent></SelectPortal></SelectRoot><input type="hidden" name="level" :value="level==='all'?'':level"/></div>
<button type="submit" class="programme-submit">Find programmes <ArrowUpRight :size="20"/></button>
</form>
</template>
