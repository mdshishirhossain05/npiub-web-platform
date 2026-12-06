import {createApp} from 'vue'
import Studio from './studio/Studio.vue'
const el=document.getElementById('studio-app')
const raw=document.getElementById('studio-data')?.textContent
if(el&&raw){
  const data=JSON.parse(raw)
  const credentials=document.getElementById('studio-credentials')?.innerHTML||''
  const footer=document.getElementById('studio-footer')?.innerHTML||''
  createApp(Studio,{data,credentials,footer}).mount(el)
}
