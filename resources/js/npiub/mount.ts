import { createApp, type Component } from 'vue'
import ProgrammeFinder from './components/ProgrammeFinder.vue'
import NavigationExplorer from './components/NavigationExplorer.vue'
import type { Destination } from './types'
function mount(host:HTMLElement,fallback:HTMLElement,component:Component,props:Record<string,unknown>){
  if(host.dataset.mounted)return
  const restore=()=>{host.hidden=true;fallback.hidden=false;delete host.dataset.mounted}
  const app=createApp(component,{...props,onReady(){host.hidden=false;fallback.hidden=true;host.dataset.mounted='true'}})
  app.config.errorHandler=(e)=>{restore();console.error('NPIUB enhancement failed',e)}
  try{app.mount(host)}catch(e){restore();console.error(e)}
}
export function mountEnhancements(){
  const target=document.querySelector<HTMLElement>('[data-npiub-finder]')
  const form=document.querySelector<HTMLFormElement>('[data-npiub-finder-fallback]')
  const term=form?.querySelector<HTMLInputElement>('input[name=q]')
  const level=form?.querySelector<HTMLSelectElement>('select[name=level]')
  if(target&&form&&term&&level)mount(target,form,ProgrammeFinder,{action:form.action,initialTerm:term.value,initialLevel:level.value})
  const host=document.querySelector<HTMLElement>('[data-npiub-explorer]')
  const fallback=document.querySelector<HTMLAnchorElement>('[data-npiub-explorer-fallback]')
  const search=document.querySelector<HTMLFormElement>('.head-find')
  if(!host||!fallback||!search)return
  const links:Destination[]=[],seen=new Set<string>()
  function add(a:HTMLAnchorElement,group:string){const label=a.textContent?.trim()||'',url=new URL(a.href,document.baseURI),key=group+':'+label+':'+url.href;if(!label||!['http:','https:'].includes(url.protocol)||seen.has(key))return;seen.add(key);links.push({label,url:url.href,group,target:a.target})}
  document.querySelectorAll('.mast-nav > li').forEach(li=>{const a=li.querySelector<HTMLAnchorElement>(':scope > a');if(!a)return;const group=a.textContent?.trim()||'University';add(a,group);li.querySelectorAll<HTMLAnchorElement>('.mast-drop a').forEach(l=>add(l,group))})
  document.querySelectorAll<HTMLAnchorElement>('.u-links a,.nav-iems').forEach(a=>add(a,'University services'))
  if(links.length)mount(host,fallback,NavigationExplorer,{links,directoryUrl:fallback.href,searchUrl:search.action})
}
