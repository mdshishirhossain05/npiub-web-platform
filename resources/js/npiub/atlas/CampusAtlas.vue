<script setup lang="ts">
import {computed,ref,onMounted,onUnmounted} from 'vue'
import AtlasProgrammeSearch from './AtlasProgrammeSearch.vue'
import AtlasNoticeStrip from './AtlasNoticeStrip.vue'
import AtlasHeader from './AtlasHeader.vue'
import AtlasFooter from './AtlasFooter.vue'
import {motion,useReducedMotion} from 'motion-v'
import {DialogRoot,DialogTrigger,DialogPortal,DialogOverlay,DialogContent,DialogTitle,DialogDescription,DialogClose} from 'reka-ui'
import {ArrowUpRight,ArrowRight,ArrowLeft,Menu,Search,X,Pause,Play,ShieldCheck,Sun,Moon,MapPin,GraduationCap,Wallet,CalendarDays,FileDown} from 'lucide-vue-next'
type Link={label?:string;heading?:string;url?:string;target?:string;divider?:boolean;items?:Link[]}
type Story={title:string;url:string;date?:string;image?:string;excerpt?:string;category?:string;important?:boolean}
type Slide={image:string;title:string;subtitle?:string;kicker?:string;label?:string;url?:string;focal?:string;srcset?:string}
type Dept={name:string;url:string;image?:string;programmes:{name:string;url:string}[]}
type Data={crest:string;slides:Slide[];groups:Link[];utilities:Link[];approval:string;faculties:{name:string;url:string;departments:Dept[]}[];stats:{value:string|number;suffix?:string;label:string}[];features:{title:string;description:string}[];welcome:Record<string,string>;leaders:{name:string;position:string;message:string;photo?:string;link:string}[];news:Story[];notices:Story[];events:Story[];research:Story[];alumni:{name:string;role?:string;photo?:string;quote?:string;url:string;batch?:string}[];gallery:Story[];titles:Record<string,string>;contact:Record<string,string>;directory:{loc:string;title:string;group:string}[];credentials:{title:string;note:string}[];credentialsLabel:string;footerLinks:Record<string,Link[]>;footerAbout:string;credit:Record<string,string>;year:number}
const {data:d}=defineProps<{data:Data}>()
const gatewayLinks=[
 {title:'Admissions',description:'Requirements, application & eligibility.',action:'Explore admissions',href:'/admissions',icon:GraduationCap},
 {title:'Tuition & Fees',description:'Programme costs and fee information.',action:'View fees',href:'/tuition-fees',icon:Wallet},
 {title:'Academic Calendar',description:'Academic schedules & important dates.',action:'View calendar',href:'/academic-calendar',icon:CalendarDays},
 {title:'Forms & Downloads',description:'University documents & resources.',action:'View resources',href:'/downloads',icon:FileDown},
]
const index=ref(0),playing=ref(false),open=ref(false),query=ref(''),category=ref(0),dark=ref(false),tab=ref('news')
const reduced=useReducedMotion()
const current=computed(()=>d.slides[index.value])
const selected=computed(()=>d.groups[category.value])
const searchResults=computed(()=>d.directory.filter(x=>x.title.toLowerCase().includes(query.value.trim().toLowerCase())).slice(0,80))
const updates=computed(()=>tab.value==='notices'?d.notices:tab.value==='events'?d.events:d.news)
const groupHref=(g:Link,i:number)=>g.url==='#'?'/navigation/directory#menu-'+(i+1):g.url
function show(i=0){category.value=i;query.value='';open.value=true;playing.value=false}
function turn(step:number){index.value=(index.value+step+d.slides.length)%d.slides.length}
let timer:ReturnType<typeof setInterval>|undefined
onMounted(()=>{dark.value=localStorage.getItem('npiub-theme')==='dark';timer=setInterval(()=>{if(playing.value&&!reduced.value&&!document.hidden&&!open.value)turn(1)},9000)})
onUnmounted(()=>{if(timer)clearInterval(timer)})
function toggleTheme(){dark.value=!dark.value;localStorage.setItem('npiub-theme',dark.value?'dark':'light')}
function safeLink(url?:string){if(!url)return '#';try{const u=new URL(url,location.origin);return ['http:','https:','mailto:','tel:'].includes(u.protocol)?url:'#'}catch{return '#'}}
const shortDate=(date?:string)=>date||''
</script>
<template>
<div class="atlas" :class="{'atlas-dark':dark}">
<a class="skip-link" href="#main">Skip to content</a>
<AtlasHeader :data="d" :dark="dark" @toggle-theme="toggleTheme" @menu-open="playing=false"/>
<main id="main">
<section class="atlas-hero atlas-hero-cinematic" aria-label="Featured university photographs" aria-roledescription="carousel">
<h1 class="sr-only">NPI University of Bangladesh</h1>
<Transition name="atlas-photo-fade"><a v-if="current.url" :key="index" class="hero-photo-link" :href="safeLink(current.url)" :aria-label="[current.title,current.subtitle,current.label].filter(Boolean).join(' — ')"><img class="hero-image" :src="current.image" :srcset="current.srcset||undefined" sizes="100vw" :style="{objectPosition:current.focal||'center'}" :alt="current.title" fetchpriority="high"></a><div v-else :key="'photo-'+index" class="hero-photo-link"><img class="hero-image" :src="current.image" :srcset="current.srcset||undefined" sizes="100vw" :style="{objectPosition:current.focal||'center'}" :alt="current.title" fetchpriority="high"></div></Transition>
<span class="sr-only" :aria-live="playing?'off':'polite'">{{index+1}} of {{d.slides.length}}: {{current.title}} {{current.subtitle}}</span>
<div class="hero-controls" v-if="d.slides.length>1"><button aria-label="Previous featured slide" @click="turn(-1)"><ArrowLeft :size="19"/></button><button :aria-label="playing?'Pause slides':'Play slides'" @click="playing=!playing"><Pause v-if="playing" :size="19"/><Play v-else :size="19"/></button><button aria-label="Next featured slide" @click="turn(1)"><ArrowRight :size="19"/></button></div>
<div class="hero-dots" v-if="d.slides.length>1"><button v-for="(s,i) in d.slides" :key="i" :aria-label="'View '+s.title" :aria-pressed="i===index" @click="index=i;playing=false"><span></span></button></div>
</section>

<AtlasNoticeStrip :notices="d.notices"/>
<section class="atlas-intro atlas-gateway" aria-labelledby="gateway-heading">
  <div class="gateway-heading"><h2 id="gateway-heading">Explore NPIUB</h2></div>
  <div class="gateway-links">
    <a class="gateway-item" v-for="item in gatewayLinks" :key="item.href" :href="item.href">
      <component :is="item.icon" class="gateway-icon" :size="30" :stroke-width="1.6" aria-hidden="true"/>
      <h3>{{item.title}}</h3>
      <p>{{item.description}}</p>
      <span class="gateway-action">{{item.action}} <ArrowUpRight :size="17" aria-hidden="true"/></span>
    </a>
  </div>
</section>
<section class="atlas-pad atlas-academics" v-if="d.faculties.length"><div class="section-top"><div><span class="small-tag">02 / ACADEMICS</span><h2>{{d.titles.academics_title}}<span class="period">.</span></h2></div><a class="text-link" href="/academics">All programmes <ArrowUpRight :size="20"/></a></div><AtlasProgrammeSearch/><div class="faculty-stack"><details v-for="(faculty,i) in d.faculties" :key="faculty.url" :open="i===0"><summary><span class="faculty-num">{{String(i+1).padStart(2,'0')}}</span><span>{{faculty.name}}</span><ArrowUpRight :size="28"/></summary><div class="faculty-content"><article v-for="dept in faculty.departments" :key="dept.url"><img v-if="dept.image" :src="dept.image" :alt="dept.name" loading="lazy"><h3><a :href="dept.url">{{dept.name}} <ArrowUpRight :size="18"/></a></h3><a class="programme-link" v-for="p in dept.programmes" :key="p.url" :href="p.url">{{p.name}}<ArrowRight :size="16"/></a></article><a class="text-link" :href="faculty.url">Faculty overview <ArrowUpRight :size="18"/></a></div></details></div></section>
<section class="atlas-identity"><figure><img :src="'/images/convocation/procession.webp'" alt="NPIUB convocation procession" loading="lazy"><figcaption>From the university archive / Convocation</figcaption></figure><div class="identity-copy"><span class="small-tag">03 / OUR UNIVERSITY</span><h2>{{d.welcome.eyebrow||'Welcome to NPIUB'}}<span class="period">.</span></h2><p>{{d.welcome.body_1}}</p><p>{{d.welcome.body_2}}</p><a href="/about" class="round-link">Our story<span><ArrowUpRight :size="23"/></span></a></div></section>
<section class="atlas-pad atlas-facts"><div class="fact-grid"><div v-for="s in d.stats" :key="s.label"><strong>{{s.value}}{{s.suffix}}</strong><span>{{s.label}}</span></div></div><div class="feature-grid"><article v-for="(f,i) in d.features" :key="f.title"><span class="small-tag">{{String(i+1).padStart(2,'0')}}</span><h3>{{f.title}}</h3><p>{{f.description}}</p></article></div><div v-if="d.credentials.length" class="credential-band"><ShieldCheck :size="38"/><div><span class="small-tag">{{d.credentialsLabel}}</span><div v-for="c in d.credentials" :key="c.title"><h3>{{c.title}}</h3><p>{{c.note}}</p></div></div></div></section>
<section class="atlas-pad atlas-updates" v-if="d.news.length||d.notices.length||d.events.length"><div class="section-top"><div><span class="small-tag">04 / WHAT'S HAPPENING</span><h2>{{d.titles.news_title}}<span class="period">.</span></h2></div><div class="update-tabs" aria-label="Campus updates"><button v-for="t in ['news','notices','events']" :key="t" :aria-pressed="tab===t" @click="tab=t">{{t}}</button></div></div><div class="updates-grid" :class="{'text-updates':tab!=='news'}"><a v-for="(n,i) in updates" :key="n.url" :href="n.url" class="update-card"><img v-if="n.image" :src="n.image" :alt="n.title" loading="lazy"><div class="update-copy"><span class="small-tag">{{n.category||tab}} / {{shortDate(n.date)}}</span><h3>{{n.title}}</h3><p v-if="n.excerpt">{{n.excerpt}}</p><span class="notice-important" v-if="n.important">Important</span><ArrowUpRight :size="25"/></div></a><p v-if="!updates.length">No current {{tab}}.</p></div><a class="text-link" :href="'/'+tab">View all {{tab}} <ArrowUpRight :size="20"/></a></section>
<section class="atlas-pad atlas-leaders" v-if="d.leaders.length"><div class="section-top"><div><span class="small-tag">05 / LEADERSHIP</span><h2>{{d.titles.lead_title}}<span class="period">.</span></h2></div></div><div class="leaders-grid"><article v-for="l in d.leaders" :key="l.link"><img :src="l.photo||d.crest" :alt="l.name" loading="lazy"><div><span class="small-tag">{{l.position}}</span><h3>{{l.name}}</h3><p>{{l.message}}</p><a :href="l.link" class="text-link">Read the message <ArrowUpRight :size="18"/></a></div></article></div></section>
<section class="atlas-pad atlas-research" v-if="d.research.length"><div class="section-top"><div><span class="small-tag">06 / KNOWLEDGE</span><h2>{{d.titles.research_title}}<span class="period">.</span></h2></div><a class="text-link" href="/research">Explore research <ArrowUpRight :size="20"/></a></div><a v-for="(r,i) in d.research" :key="r.url" :href="r.url" class="research-row"><span>{{String(i+1).padStart(2,'0')}}<small>{{r.date}}</small></span><h3>{{r.title}}</h3><p>{{r.excerpt}}</p><ArrowUpRight :size="25"/></a></section>
<section class="atlas-pad atlas-alumni" v-if="d.alumni.length"><div class="section-top"><div><span class="small-tag">07 / OUR GRADUATES</span><h2>{{d.titles.alumni_title}}<span class="period">.</span></h2></div><a class="text-link" href="/alumni">All alumni <ArrowUpRight :size="20"/></a></div><div class="alumni-grid"><a v-for="a in d.alumni" :key="a.url" :href="a.url"><img :src="a.photo||d.crest" :alt="a.name" loading="lazy"><div><h3>{{a.name}}</h3><span>{{a.role}} {{a.batch}}</span><p v-if="a.quote">{{a.quote}}</p><ArrowUpRight :size="19"/></div></a></div></section>
<section class="atlas-pad atlas-gallery" v-if="d.gallery.length"><div class="section-top"><div><span class="small-tag">08 / CAMPUS LIFE</span><h2>{{d.titles.gallery_title}}<span class="period">.</span></h2></div><a class="text-link" href="/galleries">View gallery <ArrowUpRight :size="20"/></a></div><div class="photo-grid"><a v-for="g in d.gallery" :key="g.image" :href="g.url"><img :src="g.image" :alt="g.title" loading="lazy"><span>{{g.title}} <ArrowUpRight :size="18"/></span></a></div></section>
<section class="atlas-pad atlas-end"><svg class="end-mark" viewBox="0 0 160 160" fill="none" aria-hidden="true"><path d="M5 5H53L155 107V155H107L5 53Z" fill="currentColor"/><path d="M82 5H155V78Z" fill="currentColor"/></svg><div><span class="small-tag">Admissions</span><h2>{{d.titles.cta_title}}</h2><p>Explore entry requirements, fees and scholarship information for your programme.</p></div><div><a class="round-link" href="/admissions">Admissions guide<span><ArrowUpRight :size="27"/></span></a><a class="text-link" href="/downloads">Forms &amp; downloads <ArrowUpRight :size="20"/></a></div></section>
</main>
<AtlasFooter :data="d"/>
</div>
</template>
