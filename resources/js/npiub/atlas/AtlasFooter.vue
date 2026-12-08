<script setup lang="ts">
import {ArrowUpRight,ArrowUp,MapPin,Mail,Phone} from 'lucide-vue-next'
import {safeLink,type AtlasChrome} from './chrome'
const {data:d}=defineProps<{data:AtlasChrome}>()
function backToTop(event:MouseEvent){
  event.preventDefault()
  window.scrollTo({top:0,behavior:window.matchMedia('(prefers-reduced-motion: reduce)').matches?'instant':'smooth'})
  const target=document.querySelector<HTMLElement>('.atlas-header a.atlas-brand,.atlas-header a.atlas-brand-full,.atlas-header a')
  target?.focus({preventScroll:true})
}
</script>
<template>
<footer class="atlas-footer atlas-pad atlas-footer-final">
  <div class="footer-wayfinding-new">
    <nav aria-label="University resources"><a href="/navigation/directory">University directory <ArrowUpRight :size="15"/></a><a href="/search">Search the university <ArrowUpRight :size="15"/></a></nav>
    <a href="#main" class="footer-back-top" @click="backToTop">Back to top <span><ArrowUp :size="17"/></span></a>
  </div>
  <div class="footer-top">
    <div class="footer-institution"><a class="atlas-brand footer-brand" :href="d.homeUrl||'/'"><img :src="d.crest" alt="University crest"><div><strong>NPI University of Bangladesh</strong><span>North Pacific International University of Bangladesh</span></div></a><p v-if="d.footerAbout">{{d.footerAbout}}</p><p v-if="d.approval" class="footer-approval">{{d.approval}}</p></div>
    <div v-for="(links,key) in d.footerLinks" :key="key"><h3>{{key==='footer_explore'?'Explore':'Offices'}}</h3><a v-for="l in links" :key="l.label" :href="safeLink(l.url)">{{l.label}}<ArrowUpRight :size="15" aria-hidden="true"/></a></div>
    <div class="footer-contact"><h3>Contact</h3><p v-if="d.contact.address"><MapPin :size="16" aria-hidden="true"/><span>{{d.contact.address}}</span></p><p v-if="d.contact.email"><Mail :size="16" aria-hidden="true"/><a v-if="d.contact.email_url" :href="d.contact.email_url">{{d.contact.email}}</a><span v-else>{{d.contact.email}}</span></p><p v-if="d.contact.phone"><Phone :size="16" aria-hidden="true"/><a v-if="d.contact.phone_url" :href="d.contact.phone_url">{{d.contact.phone}}</a><span v-else>{{d.contact.phone}}</span></p><p v-if="d.contact.phone_alt"><Phone :size="16" aria-hidden="true"/><a v-if="d.contact.phone_alt_url" :href="d.contact.phone_alt_url">{{d.contact.phone_alt}}</a><span v-else>{{d.contact.phone_alt}}</span></p><a href="/contact">Contact us <ArrowUpRight :size="16"/></a></div>
  </div>
  <div class="footer-bottom"><span>© {{d.year}} NPI University of Bangladesh. All rights reserved.</span><nav aria-label="Footer legal and navigation"><a href="/privacy">Privacy</a><a href="/terms">Terms</a><a href="/navigation/pages">All pages</a></nav><span v-if="d.credit.developer">Developed by <a v-if="d.credit.developerUrl" :href="safeLink(d.credit.developerUrl)" rel="author">{{d.credit.developer}}</a><template v-else>{{d.credit.developer}}</template><template v-if="d.credit.studio"> at <a v-if="d.credit.studioUrl" :href="safeLink(d.credit.studioUrl)">{{d.credit.studio}}</a><template v-else>{{d.credit.studio}}</template></template></span></div>
</footer>
</template>
