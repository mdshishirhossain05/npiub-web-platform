<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { ArrowLeft, ArrowRight, ArrowUpRight, Megaphone } from 'lucide-vue-next'

type Notice = { title: string; url: string; date?: string; important?: boolean }
const props = defineProps<{ notices: Notice[] }>()
// CMS supplies active pinned notices first, then most recent published notices.
const items = computed(() => props.notices.slice(0, 5))
const index = ref(0)
const playing = ref(false)
const hovered = ref(false)
const focused = ref(false)
const hidden = ref(false)
const current = computed(() => items.value[index.value])
const rotating = computed(() => playing.value && !hovered.value && !focused.value && !hidden.value && items.value.length > 1)
let timer: ReturnType<typeof setTimeout> | undefined
let preference: MediaQueryList | undefined

function clearTimer() {
  if (timer !== undefined) clearTimeout(timer)
  timer = undefined
}
function schedule() {
  clearTimer()
  if (rotating.value) timer = setTimeout(() => {
    timer = undefined
    index.value = (index.value + 1) % items.value.length
  }, 5000)
}
function select(i: number) {
  if (items.value.length < 2) return
  playing.value = false
  index.value = (i + items.value.length) % items.value.length
}
function visibility() { hidden.value = document.hidden }
function focusOut(event: FocusEvent) {
  if (!(event.currentTarget as HTMLElement).contains(event.relatedTarget as Node | null)) focused.value = false
}
function motionChange(event: MediaQueryListEvent) {
  if (event.matches) playing.value = false
}
watch([index, rotating], schedule, { flush: 'post' })
watch(() => items.value.length, (count) => {
  if (index.value >= count) index.value = 0
  schedule()
})
onMounted(() => {
  preference = window.matchMedia('(prefers-reduced-motion: reduce)')
  preference.addEventListener('change', motionChange)
  document.addEventListener('visibilitychange', visibility)
  visibility()
  playing.value = !preference.matches
  schedule()
})
onUnmounted(() => {
  clearTimer()
  preference?.removeEventListener('change', motionChange)
  document.removeEventListener('visibilitychange', visibility)
})
</script>

<template>
  <section v-if="items.length" class="atlas-notice atlas-notice-rotator" aria-label="Latest university notices" :aria-roledescription="items.length > 1 ? 'carousel' : undefined" @mouseenter="hovered=true" @mouseleave="hovered=false" @focusin="focused=true" @focusout="focusOut">
    <div class="notice-leading">
      <h2 class="notice-label"><Megaphone :size="16" aria-hidden="true"/> Notices</h2>
      <div v-if="items.length > 1" class="notice-controls" role="group" aria-label="Notice navigation" aria-describedby="notice-navigation-help">
        <button type="button" aria-label="Previous notice" title="Previous notice — stops automatic rotation" @click="select(index-1)"><ArrowLeft :size="15" aria-hidden="true"/></button>
        <button type="button" aria-label="Next notice" title="Next notice — stops automatic rotation" @click="select(index+1)"><ArrowRight :size="15" aria-hidden="true"/></button>
      </div>
      <span id="notice-navigation-help" class="sr-only">Selecting either arrow stops automatic rotation. Use the arrows to read the notices at your own pace.</span>
    </div>
    <div class="notice-story-stack">
      <a v-for="(notice,i) in items" :key="notice.url" :href="notice.url" class="notice-story" :class="{'is-current':i===index}" :aria-hidden="i!==index" :tabindex="i===index?0:-1">
        <span class="notice-story-title">{{ notice.title }}</span>
        <span v-if="notice.date" class="notice-story-date">{{ notice.date }}</span>
      </a>
    </div>
    <a class="text-link notice-all-link" href="/notices"><span>View all notices</span><ArrowUpRight :size="15" aria-hidden="true"/></a>
    <span class="sr-only" :aria-live="rotating?'off':'polite'" aria-atomic="true">{{index+1}} of {{items.length}}: {{current?.title}}</span>
  </section>
</template>
