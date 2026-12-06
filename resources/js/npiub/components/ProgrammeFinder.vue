<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { ArrowUpRight, Search, X } from 'lucide-vue-next'
import InstitutionSelect from './InstitutionSelect.vue'
const props = defineProps<{ action: string; initialTerm: string; initialLevel: string }>()
const emit = defineEmits<{ ready: [] }>()
const term = ref(props.initialTerm)
const levels = [{value:'all',label:'All degree levels'}, ...['undergraduate','graduate','postgraduate','diploma','certificate'].map(value => ({value,label:value.charAt(0).toUpperCase()+value.slice(1)}))]
const level = ref(levels.some(o=>o.value===props.initialLevel)?props.initialLevel:'all')
onMounted(()=>emit('ready'))
</script>
<template>
  <div class="np-finder">
    <div class="np-finder-intro"><div><p class="np-kicker">Academic discovery</p><h2>Find your field of study.</h2></div><p>Explore degree programmes by subject or level.</p></div>
    <form method="get" :action="action" class="np-finder-form" role="search" aria-label="Find academic programmes">
      <div class="np-field"><label for="np-degree-term">Programme or subject</label><div class="np-search-wrap"><Search :size="20" aria-hidden="true"/><input id="np-degree-term" v-model="term" type="search" name="q" maxlength="200" placeholder="Degree, subject or department" autocomplete="off" class="np-control np-search"/><button v-if="term" class="np-clear" type="button" aria-label="Clear search term" @click="term=''"><X :size="18" aria-hidden="true"/></button></div></div>
      <div class="np-field"><label for="np-degree-level">Degree level</label><InstitutionSelect id="np-degree-level" v-model="level" :options="levels"/><input type="hidden" name="level" :value="level==='all'?'':level"/></div>
      <button class="np-submit" type="submit">Find programmes <ArrowUpRight :size="20" aria-hidden="true"/></button>
    </form>
  </div>
</template>
