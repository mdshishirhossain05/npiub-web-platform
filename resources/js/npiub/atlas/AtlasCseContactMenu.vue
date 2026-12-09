<script setup lang="ts">
import {DropdownMenuRoot,DropdownMenuTrigger,DropdownMenuContent,DropdownMenuItem,TooltipProvider,TooltipRoot,TooltipTrigger,TooltipContent} from 'reka-ui'
import {Mail,Phone,Linkedin,Ellipsis,ArrowUpRight} from 'lucide-vue-next'
defineProps<{name:string;links:{label:string;href:string;kind:string;external:boolean}[]}>()
const icons={email:Mail,call:Phone,linkedin:Linkedin} as const
function icon(kind:string){return icons[kind as keyof typeof icons]||ArrowUpRight}
</script>
<template>
  <DropdownMenuRoot>
    <TooltipProvider :delay-duration="350">
      <TooltipRoot>
        <TooltipTrigger as-child>
          <DropdownMenuTrigger class="cse-card-contact-trigger" :aria-label="'Contact options: '+name"><Ellipsis :size="19" aria-hidden="true"/></DropdownMenuTrigger>
        </TooltipTrigger>
        <TooltipContent class="cse-contact-tooltip" :side-offset="5">Contact options</TooltipContent>
      </TooltipRoot>
    </TooltipProvider>
    <DropdownMenuContent class="cse-role-menu cse-contact-menu" :side-offset="6" align="end">
      <DropdownMenuItem v-for="link in links" :key="link.kind" class="cse-role-option" as-child>
        <a :href="link.href" :target="link.external?'_blank':undefined" :rel="link.external?'noopener noreferrer':undefined"><span class="flex items-center gap-2"><component :is="icon(link.kind)" :size="16" aria-hidden="true"/>{{link.label}}</span><ArrowUpRight v-if="link.external" :size="14" aria-hidden="true"/></a>
      </DropdownMenuItem>
    </DropdownMenuContent>
  </DropdownMenuRoot>
</template>
