import { createApp, ref, h } from 'vue'
const chrome=document.getElementById('atlas-chrome-data')?.textContent
if(chrome){
 const data=JSON.parse(chrome),dark=ref(false)
 try{dark.value=localStorage.getItem('npiub-theme')==='dark'}catch{}
 const frame=document.querySelector('.atlas-interior')
 function apply(){frame?.classList.toggle('atlas-dark',dark.value)}
 function toggleTheme(){dark.value=!dark.value;try{localStorage.setItem('npiub-theme',dark.value?'dark':'light')}catch{};apply()}
 apply()
 const header=document.getElementById('atlas-header-mount'),footer=document.getElementById('atlas-footer-mount')
 if(header)void import('./atlas/AtlasHeader.vue').then(({default:AtlasHeader})=>createApp({render:()=>h(AtlasHeader,{data,dark:dark.value,onToggleTheme:toggleTheme})}).mount(header)).catch(error=>console.error('Atlas header could not initialize',error))
 if(footer)void import('./atlas/AtlasFooter.vue').then(({default:AtlasFooter})=>createApp(AtlasFooter,{data}).mount(footer)).catch(error=>console.error('Atlas footer could not initialize',error))
 const search=document.getElementById('atlas-search-mount')
 if(search)void import('./atlas/AtlasProgrammeSearch.vue').then(({default:AtlasProgrammeSearch})=>createApp(AtlasProgrammeSearch,{initialTerm:search.dataset.term||'',initialLevel:search.dataset.level||''}).mount(search)).catch(error=>console.error('Atlas programme finder could not initialize',error))
}

/* Shared keyboard-accessible photo viewer, no legacy gallery scripts. */
for(const wall of document.querySelectorAll('[data-atlas-gallery],#department-gallery .atlas-photo-wall')){
 const links=Array.from(wall.querySelectorAll<HTMLAnchorElement>('a[href]'));if(!links.length)continue
 const dialog=document.createElement('dialog');dialog.className='atlas-image-dialog';dialog.setAttribute('aria-label','Image viewer')
 const stage=document.createElement('div');stage.className='atlas-image-stage';const img=document.createElement('img');stage.append(img);dialog.append(stage)
 const foot=document.createElement('footer');const caption=document.createElement('p');foot.append(caption)
 let active=0,zoom=1,trigger:HTMLAnchorElement|undefined
 function render(){const link=links[active];img.src=link.href;img.alt=link.dataset.photoCaption||link.querySelector('img')?.alt||'';caption.textContent=(active+1)+' / '+links.length+' · '+img.alt;zoom=1;img.style.transform='scale(1)'}
 function move(step:number){active=(active+step+links.length)%links.length;render()}
 for(const [label,fn] of [['Previous',()=>move(-1)],['Next',()=>move(1)],['Zoom −',()=>{zoom=Math.max(1,zoom-.25);img.style.transform='scale('+zoom+')'}],['Zoom +',()=>{zoom=Math.min(3,zoom+.25);img.style.transform='scale('+zoom+')'}],['Close',()=>dialog.close()]] as [string,()=>void][]){const button=document.createElement('button');button.type='button';button.textContent=label;button.onclick=fn;foot.append(button)}
 dialog.append(foot);document.body.append(dialog);dialog.addEventListener('close',()=>trigger?.focus());dialog.addEventListener('keydown',e=>{if(e.key==='ArrowLeft')move(-1);if(e.key==='ArrowRight')move(1)})
 links.forEach((link,i)=>link.addEventListener('click',e=>{if(e.ctrlKey||e.metaKey||e.shiftKey)return;e.preventDefault();trigger=link;active=i;render();dialog.showModal()}))
}

// Keep the complete server-rendered roster available without JavaScript.
const directoryControls=document.getElementById('board-directory-controls')
if(directoryControls)import('./atlas/AtlasBoardSearch.vue').then(({default:BoardSearch})=>createApp(BoardSearch).mount(directoryControls))

// Progressive enhancement: the directory links remain available without Vue.
const officeFinder=document.getElementById('office-finder-mount')
if(officeFinder){
 const offices=Array.from(document.querySelectorAll<HTMLAnchorElement>('[data-office-option]')).map(link=>({title:link.dataset.officeTitle||link.textContent?.trim()||'',href:link.getAttribute('href')||'',current:link.getAttribute('aria-current')==='page'}))
 if(offices.length)import('./atlas/AtlasOfficeFinder.vue').then(({default:OfficeFinder})=>createApp(OfficeFinder,{offices}).mount(officeFinder))
}

// The server renders every panel first. Reka enhances only multi-panel pages.
const officeReading=document.getElementById('office-reading-tabs')
if(officeReading){
 const panels=Array.from(officeReading.querySelectorAll<HTMLElement>(':scope > [data-office-tab]')).map(el=>({id:el.dataset.officeTab||'',label:el.dataset.officeLabel||'',html:el.innerHTML}))
 if(panels.length>1)import('./atlas/AtlasOfficeTabs.vue').then(({default:OfficeTabs})=>createApp(OfficeTabs,{panels}).mount(officeReading))
}

// Department-only enhancements. Server markup remains readable without JavaScript.
const deptAlumni=document.getElementById('dept-alumni-mount')
const deptAlumniData=document.getElementById('dept-alumni-data')?.textContent
if(deptAlumni&&deptAlumniData)import('./atlas/AtlasAlumniShowcase.vue').then(({default:Showcase})=>createApp(Showcase,JSON.parse(deptAlumniData)).mount(deptAlumni))
const deptGallery=document.getElementById('dept-gallery-mount')
const deptGalleryData=document.getElementById('dept-gallery-data')?.textContent
if(deptGallery&&deptGalleryData)import('./atlas/AtlasCampusLens.vue').then(({default:Lens})=>createApp(Lens,{...JSON.parse(deptGalleryData),includeArchive:false}).mount(deptGallery))
for(const accordion of document.querySelectorAll<HTMLElement>('[data-dept-accordion]')){
 const panels=Array.from(accordion.querySelectorAll<HTMLElement>(':scope > [data-panel-title]')).map(el=>({title:el.dataset.panelTitle||'',html:el.querySelector('[data-panel-body]')?.innerHTML||''}))
 if(panels.length)import('./atlas/AtlasDepartmentAccordion.vue').then(({default:Accordion})=>createApp(Accordion,{panels}).mount(accordion))
}
for(const directory of document.querySelectorAll('[data-dept-directory]')){
 const control=directory.querySelector('[data-dept-search]')
 const entries=Array.from(directory.querySelectorAll<HTMLElement>('[data-dept-person]'))
 if(control&&entries.length)import('./atlas/AtlasDepartmentSearch.vue').then(({default:Search})=>createApp(Search,{entries}).mount(control))
}
// Close the compact department section menu after a jump.
for(const menu of document.querySelectorAll<HTMLDetailsElement>('.dept-more-nav'))menu.querySelectorAll('a').forEach(link=>link.addEventListener('click',()=>{menu.open=false}))

// CSE section navigation; native fallback retains all links without JavaScript.
const cseSectionMenu=document.getElementById('cse-section-menu')
const cseSectionData=document.getElementById('cse-section-menu-data')?.textContent
if(cseSectionMenu&&cseSectionData)import('./atlas/AtlasCseSectionMenu.vue').then(({default:Menu})=>createApp(Menu,{items:JSON.parse(cseSectionData)}).mount(cseSectionMenu))
