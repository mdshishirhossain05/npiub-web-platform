import { createApp } from 'vue'
import CampusAtlas from './atlas/CampusAtlas.vue'
const host=document.getElementById('atlas')
const source=document.getElementById('atlas-data')?.textContent
if(host&&source)createApp(CampusAtlas,{data:JSON.parse(source)}).mount(host)

import {ref,h} from 'vue'
import AtlasHeader from './atlas/AtlasHeader.vue'
import AtlasFooter from './atlas/AtlasFooter.vue'
import AtlasProgrammeSearch from './atlas/AtlasProgrammeSearch.vue'
const chrome=document.getElementById('atlas-chrome-data')?.textContent
if(chrome){
 const data=JSON.parse(chrome),dark=ref(localStorage.getItem('npiub-theme')==='dark')
 const frame=document.querySelector('.atlas-interior')
 function apply(){frame?.classList.toggle('atlas-dark',dark.value)}
 function toggleTheme(){dark.value=!dark.value;localStorage.setItem('npiub-theme',dark.value?'dark':'light');apply()}
 apply()
 const header=document.getElementById('atlas-header-mount'),footer=document.getElementById('atlas-footer-mount')
 if(header)createApp({render:()=>h(AtlasHeader,{data,dark:dark.value,onToggleTheme:toggleTheme})}).mount(header)
 if(footer)createApp(AtlasFooter,{data}).mount(footer)
 const search=document.getElementById('atlas-search-mount')
 if(search)createApp(AtlasProgrammeSearch,{initialTerm:search.dataset.term||'',initialLevel:search.dataset.level||''}).mount(search)
}
