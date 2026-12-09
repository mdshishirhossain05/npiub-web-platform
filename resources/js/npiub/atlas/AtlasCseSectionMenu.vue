<script setup lang="ts">
import { DropdownMenuRoot, DropdownMenuTrigger, DropdownMenuContent, DropdownMenuItem } from 'reka-ui'
import { ChevronDown, ArrowUpRight } from 'lucide-vue-next'
defineProps<{items:{title:string;href:string}[]}>()
</script>
<template>
  <DropdownMenuRoot>
    <DropdownMenuTrigger class="cse-more-trigger">More sections <ChevronDown :size="16" aria-hidden="true"/></DropdownMenuTrigger>
    <DropdownMenuContent class="cse-more-content" :side-offset="7" align="end">
      <DropdownMenuItem v-for="item in items" :key="item.href" as-child>
        <a :href="item.href"><span>{{item.title}}</span><ArrowUpRight :size="15" aria-hidden="true"/></a>
      </DropdownMenuItem>
    </DropdownMenuContent>
  </DropdownMenuRoot>
</template>
