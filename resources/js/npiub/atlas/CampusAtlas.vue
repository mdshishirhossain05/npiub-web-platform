<script setup lang="ts">
import processionSmall from '../../../images/procession-960.webp'
import processionTiny from '../../../images/procession-640.webp'
import {computed,ref,onMounted,onUnmounted} from 'vue'
import AtlasResearchShowcase from './AtlasResearchShowcase.vue'
import AtlasProgrammeSearch from './AtlasProgrammeSearch.vue'
import AtlasNoticeStrip from './AtlasNoticeStrip.vue'
import AtlasAlumniShowcase from './AtlasAlumniShowcase.vue'
import AtlasCampusExhibition from './AtlasCampusExhibition.vue'
import AtlasCampusLens from './AtlasCampusLens.vue'
import AtlasStatCount from './AtlasStatCount.vue'
import AtlasHeader from './AtlasHeader.vue'
import AtlasFooter from './AtlasFooter.vue'
import {motion,useReducedMotion} from 'motion-v'
import {DialogRoot,DialogTrigger,DialogPortal,DialogOverlay,DialogContent,DialogTitle,DialogDescription,DialogClose} from 'reka-ui'
import {ArrowUpRight,ArrowRight,ArrowLeft,Menu,Search,X,Pause,Play,ShieldCheck,Sun,Moon,MapPin,GraduationCap,Wallet,CalendarDays,FileDown,ChevronDown} from 'lucide-vue-next'
type Link={label?:string;heading?:string;url?:string;target?:string;divider?:boolean;items?:Link[]}
type Story={title:string;url:string;date?:string;image?:string;excerpt?:string;category?:string;important?:boolean}
type Slide={image:string;title:string;subtitle?:string;kicker?:string;label?:string;url?:string;focal?:string;srcset?:string;portraitSrcset?:string;ratio?:number}
type Dept={name:string;url:string;image?:string;programmes:{name:string;url:string}[]}
type Data={crest:string;slides:Slide[];groups:Link[];utilities:Link[];approval:string;faculties:{name:string;url:string;departments:Dept[]}[];stats:{value:string|number;suffix?:string;label:string;count?:boolean}[];features:{title:string;description:string}[];welcome:Record<string,string>;leaders:{name:string;position:string;message:string;photo?:string;photoSrcset?:string|null;link:string}[];news:Story[];notices:Story[];events:Story[];research:Story[];alumni:{name:string;role?:string;photo?:string;quote?:string;url:string;batch?:string;department?:string;featured?:boolean}[];gallery:Story[];exhibitionPreview?:boolean;lensPreview?:boolean;titles:Record<string,string>;contact:Record<string,string>;directory:{loc:string;title:string;group:string}[];credentials:{title:string;note:string}[];credentialsLabel:string;footerLinks:Record<string,Link[]>;footerAbout:string;credit:Record<string,string>;year:number}
const {data:d}=defineProps<{data:Data}>()
const gatewayLinks=[
 {title:'Admissions',description:'Requirements, application & eligibility.',action:'Explore admissions',href:'/admissions',icon:GraduationCap},
 {title:'Tuition & Fees',description:'Programme costs and fee information.',action:'View fees',href:'/tuition-fees',icon:Wallet},
 {title:'Academic Calendar',description:'Academic schedules & important dates.',action:'View calendar',href:'/academic-calendar',icon:CalendarDays},
 {title:'Forms & Downloads',description:'University documents & resources.',action:'View resources',href:'/downloads',icon:FileDown},
]
const index=ref(0),playing=ref(true),open=ref(false),query=ref(''),category=ref(0),dark=ref(false),tab=ref('news')
const reduced=useReducedMotion()
const current=computed(()=>d.slides[index.value])
const selected=computed(()=>d.groups[category.value])
const searchResults=computed(()=>d.directory.filter(x=>x.title.toLowerCase().includes(query.value.trim().toLowerCase())).slice(0,80))
const updates=computed(()=>tab.value==='notices'?d.notices:tab.value==='events'?d.events:d.news)
const groupHref=(g:Link,i:number)=>g.url==='#'?'/navigation/directory#menu-'+(i+1):g.url
function show(i=0){category.value=i;query.value='';open.value=true;playing.value=false}
function turn(step:number){index.value=(index.value+step+d.slides.length)%d.slides.length}
let timer:ReturnType<typeof setInterval>|undefined
onMounted(()=>{dark.value=localStorage.getItem('npiub-theme')==='dark';if(reduced.value)playing.value=false;timer=setInterval(()=>{if(playing.value&&!reduced.value&&!document.hidden&&!open.value)turn(1)},9000)})
onUnmounted(()=>{if(timer)clearInterval(timer)})
function toggleTheme(){dark.value=!dark.value;localStorage.setItem('npiub-theme',dark.value?'dark':'light')}
function safeLink(url?:string){if(!url)return '#';try{const u=new URL(url,location.origin);return ['http:','https:','mailto:','tel:'].includes(u.protocol)?url:'#'}catch{return '#'}}
const shortDate=(date?:string)=>date||''
// A cover-fitted hero is drawn wider than the viewport whenever the photo is
// wider than the frame, so the width it needs is the larger of the viewport
// and the photo's ratio times the frame height (~the viewport height).
const heroSizes=(s:Slide)=>s.ratio&&s.ratio>0?`max(100vw, calc((100svh - 128px) * ${s.ratio}))`:'100vw'
const heading=(value?:string)=>String(value||'').trim().replace(/[.]+$/,'')
</script>
<template>
<div class="atlas atlas-home" :class="{'atlas-dark':dark}">
<a class="skip-link" href="#main">Skip to content</a>
<AtlasHeader :data="d" :dark="dark" @toggle-theme="toggleTheme" @menu-open="playing=false"/>
<main id="main">
<section class="atlas-hero atlas-hero-cinematic" aria-label="Featured university photographs" aria-roledescription="carousel">
<h1 class="sr-only">NPI University of Bangladesh</h1>
<Transition name="atlas-photo-fade"><a v-if="current.url" :key="index" class="hero-photo-link" :href="safeLink(current.url)" :aria-label="[current.title,current.subtitle,current.label].filter(Boolean).join(' — ')"><picture><source v-if="current.portraitSrcset" media="(max-aspect-ratio: 3/4)" :srcset="current.portraitSrcset" sizes="max(100vw, 60svh)"><img class="hero-image" :src="current.image" :srcset="current.srcset||undefined" :sizes="heroSizes(current)" :style="{objectPosition:current.focal||'center'}" :alt="current.title||''" fetchpriority="high"></picture></a><div v-else :key="'photo-'+index" class="hero-photo-link"><picture><source v-if="current.portraitSrcset" media="(max-aspect-ratio: 3/4)" :srcset="current.portraitSrcset" sizes="max(100vw, 60svh)"><img class="hero-image" :src="current.image" :srcset="current.srcset||undefined" :sizes="heroSizes(current)" :style="{objectPosition:current.focal||'center'}" :alt="current.title||''" fetchpriority="high"></picture></div></Transition>
<span class="sr-only" :aria-live="playing?'off':'polite'">{{index+1}} of {{d.slides.length}}: {{current.title}} {{current.subtitle}}</span>
<div class="hero-controls" v-if="d.slides.length>1"><button aria-label="Previous featured slide" @click="turn(-1)"><ArrowLeft :size="19"/></button><button :aria-label="playing?'Pause slides':'Play slides'" @click="playing=!playing"><Pause v-if="playing" :size="19"/><Play v-else :size="19"/></button><button aria-label="Next featured slide" @click="turn(1)"><ArrowRight :size="19"/></button></div>
<div class="hero-dots" v-if="d.slides.length>1"><button v-for="(s,i) in d.slides" :key="i" :aria-label="'View '+s.title" :aria-pressed="i===index" @click="index=i;playing=false"><span></span></button></div>
</section>

<AtlasNoticeStrip :notices="d.notices"/>
<section class="atlas-intro atlas-gateway" aria-labelledby="gateway-heading">
  <div class="gateway-heading"><span class="small-tag">YOUR UNIVERSITY</span><h2 id="gateway-heading">Explore NPIUB<span class="period">.</span></h2><p>Find the information and services you need.</p></div>
  <div class="gateway-links">
    <a class="gateway-item" v-for="(item,i) in gatewayLinks" :key="item.href" :href="item.href" :class="{'gateway-primary':i===0}">
      <component :is="item.icon" class="gateway-icon" :size="30" :stroke-width="1.6" aria-hidden="true"/>
      <h3>{{item.title}}</h3>
      <p>{{item.description}}</p>
      <span class="gateway-action">{{item.action}} <ArrowUpRight :size="17" aria-hidden="true"/></span>
    </a>
  </div>
</section>
<section class="atlas-identity"><figure><img :src="'/images/convocation/procession.webp'" :srcset="processionTiny+' 640w, '+processionSmall+' 960w, /images/convocation/procession.webp 1640w'" sizes="(max-width: 760px) 100vw, 55vw" alt="NPIUB convocation procession" loading="lazy"><figcaption>From the university archive / Convocation</figcaption></figure><div class="identity-copy"><span class="small-tag">OUR UNIVERSITY</span><h2>{{heading(d.welcome.eyebrow||'Welcome to NPIUB')}}<span class="period">.</span></h2><p v-if="d.welcome.lead" class="identity-lead">{{d.welcome.lead}}</p><p v-if="d.welcome.body_1">{{d.welcome.body_1}}</p><p v-if="d.welcome.body_2">{{d.welcome.body_2}}</p><a href="/about" class="round-link">Our story<span><ArrowUpRight :size="23"/></span></a></div></section>
<section class="atlas-pad atlas-leaders" v-if="d.leaders.length"><div class="section-top"><div><span class="small-tag">UNIVERSITY LEADERSHIP</span><h2>{{heading(d.titles.lead_title)}}<span class="period">.</span></h2></div></div><div class="leaders-grid"><article v-for="l in d.leaders" :key="l.link"><div class="leader-portrait"><img :src="l.photo||d.crest" :srcset="l.photo&&l.photoSrcset?l.photoSrcset:undefined" sizes="(max-width: 760px) 34vw, 18vw" :alt="l.photo?l.name:'University crest'" :class="{'portrait-fallback':!l.photo}" loading="lazy" decoding="async"></div><div><span class="small-tag">{{l.position}}</span><h3>{{l.name}}</h3><p>{{l.message}}</p><a :href="l.link" class="text-link">Read the message <ArrowUpRight :size="18"/></a></div></article></div></section>
<section class="atlas-pad atlas-academics" v-if="d.faculties.length"><div class="section-top"><div><span class="small-tag">ACADEMIC DISCOVERY</span><h2>{{heading(d.titles.academics_title)}}<span class="period">.</span></h2></div><a class="text-link" href="/academics">All programmes <ArrowUpRight :size="20"/></a></div><AtlasProgrammeSearch/><div class="faculty-stack"><details v-for="(faculty,i) in d.faculties" :key="faculty.url" :open="i===0"><summary><span class="faculty-num">{{String(i+1).padStart(2,'0')}}</span><span>{{faculty.name}}</span><ChevronDown :size="24" aria-hidden="true"/></summary><div class="faculty-content"><article v-for="dept in faculty.departments" :key="dept.url"><img v-if="dept.image" :src="dept.image" :alt="dept.name" loading="lazy"><h3><a :href="dept.url">{{dept.name}} <ArrowUpRight :size="18"/></a></h3><a class="programme-link" v-for="p in dept.programmes" :key="p.url" :href="p.url">{{p.name}}<ArrowRight :size="16"/></a></article><a class="text-link faculty-overview-link" :href="faculty.url">Faculty overview <ArrowUpRight :size="18"/></a></div></details></div></section>
<section class="atlas-pad atlas-facts" v-if="d.stats.length||d.features.length||d.credentials.length"><div class="section-top"><div><span class="small-tag">AT A GLANCE</span><h2>NPIUB in Focus<span class="period">.</span></h2></div></div><div class="fact-grid" v-if="d.stats.length"><div v-for="s in d.stats" :key="s.label"><AtlasStatCount :value="s.value" :suffix="s.suffix" :animate="s.count === true && !/found|establish|year/i.test(s.label)"/><span>{{s.label}}</span></div></div><div class="feature-grid" v-if="d.features.length"><article v-for="(f,i) in d.features" :key="f.title"><span class="small-tag">{{String(i+1).padStart(2,'0')}}</span><h3>{{f.title}}</h3><p>{{f.description}}</p></article></div><div v-if="d.credentials.length" class="credential-band"><ShieldCheck :size="38"/><div><span class="small-tag">{{d.credentialsLabel}}</span><div v-for="c in d.credentials" :key="c.title"><h3>{{c.title}}</h3><p>{{c.note}}</p></div></div></div></section>
<section class="atlas-pad atlas-updates" v-if="d.news.length||d.notices.length||d.events.length"><div class="section-top"><div><span class="small-tag">CAMPUS UPDATES</span><h2>{{heading(d.titles.news_title)}}<span class="period">.</span></h2></div><div class="update-tabs" role="group" aria-label="Campus updates"><button v-for="t in ['news','notices','events']" :key="t" :aria-pressed="tab===t" @click="tab=t">{{t}}</button></div></div><div class="updates-grid" :class="{'text-updates':tab!=='news'}" aria-live="polite"><a v-for="(n,i) in updates" :key="n.url" :href="n.url" class="update-card"><img v-if="n.image" :src="n.image" :alt="n.title" loading="lazy" decoding="async"><div class="update-copy"><span class="small-tag">{{n.category||tab}}<template v-if="n.date"> / {{shortDate(n.date)}}</template></span><h3>{{n.title}}</h3><p v-if="n.excerpt">{{n.excerpt}}</p><span class="notice-important" v-if="n.important">Important</span><ArrowUpRight :size="25"/></div></a><p v-if="!updates.length">No current {{tab}}.</p></div><a class="text-link" :href="'/'+tab">View all {{tab}} <ArrowUpRight :size="20"/></a></section>

<AtlasResearchShowcase :items="d.research" :title="heading(d.titles.research_title)"/>
<section class="atlas-pad atlas-alumni" v-if="d.alumni.length"><div class="section-top"><div><span class="small-tag">OUR GRADUATES</span><h2>{{heading(d.titles.alumni_title)}}<span class="period">.</span></h2></div><a class="text-link" href="/alumni">All alumni <ArrowUpRight :size="20"/></a></div><AtlasAlumniShowcase :items="d.alumni" :crest="d.crest"/></section>
<AtlasCampusExhibition v-if="d.exhibitionPreview" :items="d.gallery"/>
<AtlasCampusLens v-else-if="d.gallery.length||d.lensPreview" :items="d.gallery"/>

<section class="atlas-pad atlas-end"><div><span class="small-tag">Admissions</span><h2>{{d.titles.cta_title}}</h2><p>Explore entry requirements, fees and scholarship information for your programme.</p></div><div><a class="round-link" href="/admissions">Admissions guide<span><ArrowUpRight :size="27"/></span></a><a class="text-link" href="/downloads">Forms &amp; downloads <ArrowUpRight :size="20"/></a></div></section>
</main>
<AtlasFooter :data="d"/>
</div>
</template>
