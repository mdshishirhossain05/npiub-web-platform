<script setup lang="ts">
import { TabsRoot, TabsList, TabsTrigger, TabsContent } from 'reka-ui'
import { BookOpen, MessageSquareText } from 'lucide-vue-next'
type Panel={id:string; label:string; html:string}
const props=defineProps<{panels:Panel[]}>()
</script>
<template>
  <TabsRoot :default-value="props.panels[0]?.id" class="office-reading-tabs">
    <TabsList class="office-tab-list" aria-label="Office information">
      <TabsTrigger v-for="panel in props.panels" :key="panel.id" :value="panel.id" class="office-tab-trigger">
        <component :is="panel.id==='overview'?BookOpen:MessageSquareText" :size="17" aria-hidden="true"/>
        {{ panel.label }}
      </TabsTrigger>
    </TabsList>
    <TabsContent v-for="panel in props.panels" :key="panel.id" :value="panel.id" class="office-tab-panel">
      <!-- The HTML is existing server-rendered CMS markup, not user input. -->
      <div v-html="panel.html"/>
    </TabsContent>
  </TabsRoot>
</template>
