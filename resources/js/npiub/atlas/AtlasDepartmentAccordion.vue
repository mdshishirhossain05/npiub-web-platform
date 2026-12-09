<script setup lang="ts">
import {AccordionRoot,AccordionItem,AccordionHeader,AccordionTrigger,AccordionContent} from 'reka-ui'
import {ChevronDown} from 'lucide-vue-next'
type Panel={title:string;html:string}
const props=defineProps<{panels:Panel[]}>()
</script>
<template>
 <AccordionRoot type="multiple" :default-value="['panel-0']" class="dept-accordion-root">
  <AccordionItem v-for="(panel,i) in props.panels" :key="i" :value="'panel-'+i" class="dept-accordion-item">
   <AccordionHeader as="h3"><AccordionTrigger class="dept-accordion-trigger"><span class="dept-accordion-num">{{String(i+1).padStart(2,'0')}}</span><span>{{panel.title}}</span><ChevronDown :size="22" aria-hidden="true"/></AccordionTrigger></AccordionHeader>
   <AccordionContent class="dept-accordion-content"><div v-html="panel.html"/></AccordionContent>
  </AccordionItem>
 </AccordionRoot>
</template>
