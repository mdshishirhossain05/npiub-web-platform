<script setup lang="ts">
import {ref} from 'vue'
import {TabsRoot,TabsList,TabsTrigger,TabsContent} from 'reka-ui'
import {ArrowRight,ArrowUpRight,FlaskConical,Monitor,Network,BookOpen,Building2} from 'lucide-vue-next'
type Facility={title:string;html:string}
const props=defineProps<{facilities:Facility[]}>()
const active=ref('facility-0')
const key=(i:number)=>'facility-'+i
function icon(title:string){
 const t=title.toLowerCase()
 if(/network|security/.test(t))return Network
 if(/computer|software|programming|data|\bai\b/.test(t))return Monitor
 if(/library|reading/.test(t))return BookOpen
 if(/lab|chemistry|science/.test(t))return FlaskConical
 return Building2
}
function next(index:number){active.value=key((index+1)%props.facilities.length)}
</script>
<template>
  <TabsRoot v-model="active" class="cse-facility-explorer" orientation="vertical" activation-mode="automatic">
    <TabsList class="cse-facility-index" aria-label="Department facilities">
      <TabsTrigger v-for="(facility,i) in facilities" :key="key(i)" :value="key(i)" class="cse-facility-option">
        <span class="cse-facility-index-number">{{String(i+1).padStart(2,'0')}}</span>
        <span class="cse-facility-option-title">{{facility.title}}</span>
        <ArrowUpRight :size="18" aria-hidden="true"/>
      </TabsTrigger>
    </TabsList>
    <TabsContent v-for="(facility,i) in facilities" :key="key(i)" :value="key(i)" class="cse-facility-detail">
      <div class="cse-facility-detail-top">
        <span class="cse-facility-symbol"><component :is="icon(facility.title)" :size="28" :stroke-width="1.5" aria-hidden="true"/></span>
        <span class="cse-facility-position">{{String(i+1).padStart(2,'0')}} / {{String(facilities.length).padStart(2,'0')}}</span>
      </div>
      <h3>{{facility.title}}</h3>
      <div v-if="facility.html.trim()" class="atlas-rich cse-facility-reading" v-html="facility.html"/>
      <button v-if="facilities.length>1" type="button" class="cse-facility-next" @click="next(i)">Next facility <ArrowRight :size="18" aria-hidden="true"/></button>
    </TabsContent>
  </TabsRoot>
</template>
