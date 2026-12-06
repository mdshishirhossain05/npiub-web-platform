<script setup lang="ts">
import { SelectRoot, SelectTrigger, SelectValue, SelectPortal, SelectContent, SelectViewport, SelectItem, SelectItemText, SelectItemIndicator } from 'reka-ui'
import { Check, ChevronDown } from 'lucide-vue-next'
defineProps<{ id: string; options: readonly { value: string; label: string }[] }>()
const model = defineModel<string>({ required: true })
</script>
<template>
  <SelectRoot v-model="model">
    <SelectTrigger :id="id" class="np-control np-select-trigger">
      <SelectValue placeholder="Choose a level" /><ChevronDown :size="18" aria-hidden="true" />
    </SelectTrigger>
    <SelectPortal><SelectContent position="popper" :side-offset="6" class="np-select-menu"><SelectViewport>
      <SelectItem v-for="option in options" :key="option.value" :value="option.value" class="np-select-option">
        <SelectItemText>{{ option.label }}</SelectItemText><SelectItemIndicator><Check :size="16" aria-hidden="true" /></SelectItemIndicator>
      </SelectItem>
    </SelectViewport></SelectContent></SelectPortal>
  </SelectRoot>
</template>
