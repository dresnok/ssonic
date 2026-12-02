<template>
  <main class="hero portfolio3D" id="heroMain">


  

    <section class="hero-portfolio">
      <header class="hero-portfolio--header">
        <h1 class="hero-portfolio--header-intro">Ssonic</h1>
      </header>

      <section class="gallery-dashboard" aria-label="Przegląd galerii">
        <div class="dashboard-latest">
          <h2>Najnowsze zdjęcia</h2>
          <p v-if="loading">Ładowanie zdjęć…</p>
          <p v-else-if="!latestPhotos.length">Brak zdjęć.</p>
          <div class="latest-grid">
            <button
              v-for="img in latestPhotos"
              :key="img.url"
              type="button"
              class="c-card latest-card"
              :title="img.url.split('/').pop()"
              @click="openPreview(img, 'latest')"
            >
              <img class="c-card--image" :src="img.thumb || img.url" :alt="img.url.split('/').pop()" loading="lazy" />
            </button>
          </div>
		  
		        <div class="nav-left">
          <div class="category-menu" @mouseenter="categoryMenuOpen = true"
            @mouseleave="categoryMenuOpen = false" @keydown.esc="categoryMenuOpen = false"
            @focusout="closeCategoryOnBlur">
            <button type="button" class="category-trigger" :aria-expanded="categoryMenuOpen"
              aria-controls="gallery-category-list" @click="categoryMenuOpen = !categoryMenuOpen">
              {{ selectedFolder || 'Wszystkie' }} <span aria-hidden="true">▾</span>
            </button>
            <div v-show="categoryMenuOpen" id="gallery-category-list" class="category-list">
              <button type="button" :class="{ active: !selectedFolder }"
                @click="chooseCategory('')">Wszystkie</button>
              <button v-for="folder in folders" :key="folder" type="button"
                :class="{ active: selectedFolder === folder }" @click="chooseCategory(folder)">
                {{ folder }}
              </button>
            </div>
          </div>
        </div>

        <div v-if="allPhotos.length" class="nav-center">
          <div class="pagination-min">
            <button class="btn" type="button" :disabled="page === 1" @click="prev">
              ‹ 
            </button>
            <span>Strona {{ page }} / {{ pages }}</span>
            <button class="btn" type="button" :disabled="page === pages" @click="next">
               ›
            </button>
          </div>
        </div>
        </div>
		
		
        <aside class="dashboard-stats">
          <div class="stats-inner" tabindex="0" aria-label="Statystyki galerii">
            <div class="dashboard-actions">
              <button type="button" :disabled="!paginated.length" @click="openTools">
                <Settings /> Narzędzia
              </button>
            </div>

            <h2><ChartNoAxesColumn /> Statystyki</h2>
            <p v-if="loading">Ładowanie statystyk…</p>
            <div v-else>
              <div>Kategorie: {{ serverStats?.total_folders ?? folders.length }}</div>
              <div>Wszystkie zdjęcia: {{ allPhotos.length }}</div>
              <div>Zdjęcia w wybranej kategorii: {{ filtered.length }}</div>
              <div>Zajęte miejsce (oryginały): {{ formatStatsBytes(galleryStats.total) }}</div>
              <div>Najmniejszy plik: {{ formatStatsBytes(galleryStats.min) }}</div>
              <div>Największy plik: {{ formatStatsBytes(galleryStats.max) }}</div>
              <div>Średni rozmiar: {{ formatStatsBytes(galleryStats.average) }}</div>
              <div>Najpopularniejsze rozszerzenie: {{ galleryStats.extensions.find(item => item.count)?.name.toUpperCase() || '—' }}</div>

              <template v-if="serverStats">
                <div>Kategorie bez zdjęć w danym folderze: {{ serverStats.empty_folders }}</div>
                <div>Pliki miniatur: {{ serverStats.thumb_count }}</div>
                <div>Zajęte miejsce (miniatury): {{ formatStatsBytes(serverStats.thumb_size) }}</div>
                <div>Oryginały + miniatury: {{ formatStatsBytes(serverStats.total + serverStats.thumb_size) }}</div>
                <div>Pliki spoza dozwolonych formatów: {{ serverStats.excluded_files }}</div>
                <div>Zdjęcia z nieczytelnym nagłówkiem: {{ serverStats.unreadable_image_headers }}</div>
                <div>Wolne miejsce na dysku zdjęć: {{ formatStatsBytes(serverStats.disk_free) }}</div>
                <div>Pojemność dysku zdjęć: {{ formatStatsBytes(serverStats.disk_total) }}</div>
                <div>Ostatni skan: {{ new Date(serverStats.generated_at).toLocaleString('pl-PL') }}</div>
              </template>
              <div v-else>Rozszerzone statystyki serwera niedostępne.</div>

              <h3><Files /> Rozszerzenia plików</h3>

              <div v-for="item in galleryStats.extensions" :key="item.name">
                {{ item.name.toUpperCase() }}: {{ item.count }} zdjęć · {{ formatStatsBytes(item.size) }}
                ({{ item.count ? item.percent + '%' : 'brak zdjęć' }})
              </div>

              <h3><FolderOpen /> Zdjęcia według kategorii</h3>

              <div v-for="item in galleryStats.categories" :key="item.name" :title="item.name">
                {{ item.name || 'Bez kategorii' }}: {{ item.count }} · {{ formatStatsBytes(item.size) }}
              </div>
              <p v-if="!galleryStats.categories.length">Brak zdjęć.</p>
            </div>

            <div class="keyboard-shortcuts">
              <h3><Keyboard /> Skróty klawiaturowe</h3>

              <div><kbd>←</kbd> Poprzednie zdjęcie</div>
              <div><kbd>→</kbd> Następne zdjęcie</div>
              <div><kbd>SPACE</kbd> Następne zdjęcie</div>
              <div><kbd>ENTER</kbd> Poprzednie zdjęcie</div>
              <div><kbd>Z</kbd> Start / Stop pokazu</div>
              <div><kbd>F</kbd> Pełny ekran</div>
              <div><kbd>ESC</kbd> Wyjście</div>
            </div>
          </div>
        </aside>
      </section>



    <GalleryContainer
      :loading="loading"
      :paginated="paginated"
      :show-captions="showPhotoInfo"
      :get-card-caption="getCardCaption"
      @open-preview="openPreview"
    />

    </section>




<Teleport to="body">
  <div
  v-if="selectedImage"
  ref="modalContainerRef"
  tabindex="-1"
  class="ed-modal-container"
  :class="{
    'is-active': modalActive,
    'is-fullscreen': previewFullscreen,
	'is-remove': modalRemoving
  }"
  @click.self="closePreview"
>

    <!-- DODAJ TUTAJ -->
<div
  v-if="previewControlsVisible"
  class="preview-controls"
  @click.stop
>
<button
  type="button"
  :class="{ active: magnifierEnabled }"
  @click="toggleMagnifier"
>
  🔍 Lupa
</button>

<label class="collage-count-control">
  Liczba zdjęć:
  <select v-model.number="collageCount" aria-label="Liczba zdjęć">
    <option v-for="count in 9" :key="count" :value="count">{{ count }}</option>
  </select>
</label>

<button type="button" @click="togglePreviewFullscreen">
  ⛶ Fullscreen
</button>
<label class="fullscreen-auto-control" title="Otwieraj zdjęcia automatycznie na pełnym ekranie">
  <input v-model="autoFullscreen" type="checkbox" /> Auto
</label>
<label class="fullscreen-auto-control">
  <input v-model="showPhotoInfo" type="checkbox" /> Pokazuj informacje o zdjęciu
</label>
<label class="collage-count-control">
  Tło:
  <select v-model="background" aria-label="Motyw tła">
    <option v-for="theme in backgroundOptions" :key="theme" :value="theme">{{ theme }}</option>
  </select>
</label>
<label class="collage-count-control">
  Zdjęć na stronie:
  <select v-model.number="perPage" aria-label="Zdjęć na stronie">
    <option v-for="count in perPageOptions" :key="count" :value="count">{{ count }}</option>
  </select>
</label>
<button
  class="preview-controls-close"
  type="button"
  aria-label="Ukryj ustawienia"
  @click="hidePreviewControls"
>
  ×
</button>


  <label>
    Zmiana co:
    <input
      v-model.number="slideshowSeconds"
      type="number"
      min="1"
      max="60"
      @change="slideshowSeconds = clampInteger(slideshowSeconds, 1, 60, defaultSeconds)"
    />
    s
  </label>

  <button
    type="button"
    @click="slideshowActive ? stopSlideshow() : startSlideshow()"
  >
    {{ slideshowActive ? 'Stop' : 'Start' }}
  </button>
</div>
	
	
	
  <div class="ed-modal-content">
    <div class="preview-main">
      <button
        class="preview-navigation preview-navigation--left"
        type="button"
        @click.stop="prevImage"
      >
        ‹
      </button>


<div
  v-if="collageMode"
  class="preview-collage"
  :style="{
    '--collage-columns': collageColumns,
    '--collage-rows': collageRows
  }"
>
<div v-for="image in collageImages" :key="image.url" class="collage-photo">
<img
  :src="image.url"
  :alt="image.caption || ''"
  @mousemove="moveMagnifier($event, image.url)"
  @mouseleave="hideMagnifier"
/>
</div>
</div>
<img
v-else
  :key="selectedImage.url"
  class="ed-modal-content--image"
  :src="selectedImage.url"
  :alt="selectedImage.caption || ''"
  @mousemove="moveMagnifier($event, selectedImage.url)"
  @mouseleave="hideMagnifier"
/>

      <button
        class="preview-navigation preview-navigation--right"
        type="button"
        @click.stop="nextImage"
      >
        ›
      </button>
    </div>
  </div>

  <div class="preview-thumbnails-container">
    <button
      class="thumbnail-scroll-button"
      type="button"
      @click.stop="scrollThumbnailStrip(-1)"
    >
      ‹
    </button>

    <div
      ref="thumbnailStripRef"
      class="preview-thumbnails"
    >
      <button
        v-for="image in previewImages"
        :key="image.url"
        type="button"
        class="preview-thumbnail"
        :class="{ 'is-active': selectedImage?.url === image.url }"
        :data-image-url="image.url"
        @click.stop="selectPreviewImage(image)"
      >
        <img
          :src="image.thumb"
          :alt="image.caption || ''"
          loading="lazy"
        />
      </button>
	  
    </div>

    <button
      class="thumbnail-scroll-button"
      type="button"
      @click.stop="scrollThumbnailStrip(1)"
    >
      ›
    </button>
  </div>
  
  
<div
  v-if="magnifierEnabled && magnifier"
  class="image-magnifier"
  :style="{
    left: `${magnifier.left}px`,
    top: `${magnifier.top}px`,
    width: `${magnifier.size}px`,
    height: `${magnifier.size}px`,
    backgroundImage: `url('${magnifier.url}')`,
    backgroundSize: magnifier.backgroundSize,
    backgroundPosition: magnifier.backgroundPosition,
  }"
></div>
</div>
    </Teleport>

    <div v-if="enableToasts && showSlideshowMessage" class="slideshow-toast">
      {{ slideshowMessage }}
    </div>
  </main>
  
  <AppUpdateTooltip />
</template>

<script setup>
import {
  ref,
  computed,
  watch,
  nextTick,
  onMounted,
  onUnmounted,
} from 'vue'
import GalleryContainer from './components/GalleryContainer.vue'
import AppUpdateTooltip from './components/AppUpdateTooltip.vue'

import {
  ChartNoAxesColumn,
  Files,
  FolderOpen,
  Keyboard,
  Settings,
  HardDrive,
  Images
} from 'lucide-vue-next'

const galleryConfig = window.galleryConfig || {}
const allPhotos = ref([])
const serverStats = ref(null)
const filtered = ref([])
const folders = ref([])
const selectedFolder = ref('')
const selectedImage = ref(null)
const modalActive = ref(false)
const modalRemoving = ref(false)
const loading = ref(true)
const categoryMenuOpen = ref(false)
const page = ref(1)
const showCaptions = galleryConfig.showCaptions ?? true
const enableToasts = galleryConfig.enableToasts ?? true
const showImageCounter = galleryConfig.showImageCounter ?? true


const slideshowActive = ref(false)
const slideshowMessage = ref('')
const showSlideshowMessage = ref(false)
let slideshowTimer = null
let messageTimer = null
let closeTimer = null




// lupa

const MAGNIFIER_SIZE = 180
const MAGNIFIER_ZOOM = 2.4

const magnifierEnabled = ref(false)
const magnifier = ref(null)

const toggleMagnifier = () => {
  magnifierEnabled.value = !magnifierEnabled.value
  hideMagnifier()
}

const hideMagnifier = () => {
  magnifier.value = null
}

const moveMagnifier = (event, imageUrl) => {
  if (!magnifierEnabled.value) return

  const img = event.currentTarget
  const rect = img.getBoundingClientRect()

  if (!img.naturalWidth || !img.naturalHeight || !rect.width || !rect.height) {
    hideMagnifier()
    return
  }
  const scale = getComputedStyle(img).objectFit === 'cover'
    ? Math.max(rect.width / img.naturalWidth, rect.height / img.naturalHeight)
    : Math.min(rect.width / img.naturalWidth, rect.height / img.naturalHeight)
  const renderedWidth = img.naturalWidth * scale
  const renderedHeight = img.naturalHeight * scale
  const x = event.clientX - rect.left - (rect.width - renderedWidth) / 2
  const y = event.clientY - rect.top - (rect.height - renderedHeight) / 2
  if (x < 0 || y < 0 || x > renderedWidth || y > renderedHeight) {
    hideMagnifier()
    return
  }

  const url = img.currentSrc || img.src || imageUrl

  magnifier.value = {
    url,
    left: event.clientX + 22,
    top: event.clientY + 22,
    size: MAGNIFIER_SIZE,
    backgroundSize: `${renderedWidth * MAGNIFIER_ZOOM}px ${renderedHeight * MAGNIFIER_ZOOM}px`,
    backgroundPosition: `${-(x * MAGNIFIER_ZOOM - MAGNIFIER_SIZE / 2)}px ${-(y * MAGNIFIER_ZOOM - MAGNIFIER_SIZE / 2)}px`,
  }
}



// aktywny slajd
const modalContainerRef = ref(null)
const previewFullscreen = ref(false)

const togglePreviewFullscreen = async () => {
  try {
    if (document.fullscreenElement === modalContainerRef.value && document.fullscreenElement) {
      await document.exitFullscreen()
      return
    }
    await modalContainerRef.value?.requestFullscreen?.()
  } catch (error) {
    console.warn('Fullscreen niedostępny:', error)
  }
}

const handleFullscreenChange = () => {
  const wasFullscreen = previewFullscreen.value
  previewFullscreen.value = !!modalContainerRef.value && document.fullscreenElement === modalContainerRef.value
  if (wasFullscreen && !previewFullscreen.value && autoFullscreen.value && selectedImage.value && !modalRemoving.value) {
    previewControlsVisible.value = false
    closePreview()
  }
}

const previewControlsVisible = ref(false)
const hidePreviewControls = () => {
  previewControlsVisible.value = false
  closePreview()
}

// Preferencje podglądu zapisane lokalnie w przeglądarce.
const previewSettingsKey = 'ssonic.gallery.preview.v1'
let savedPreviewSettings = {}
try {
  savedPreviewSettings = JSON.parse(localStorage.getItem(previewSettingsKey) || '{}') || {}
} catch { /* Niedostępny zapis lokalny lub uszkodzone dane. */ }

const clampInteger = (value, min, max, fallback) => {
  const n = Number(value)
  return value === '' || value == null || !Number.isFinite(n)
    ? fallback
    : Math.min(max, Math.max(min, Math.round(n)))
}
const backgroundOptions = ['dark', 'green', 'blue', 'red', 'purple']
const normalizeBackground = (value) => backgroundOptions.includes(value) ? value : null
const background = ref(normalizeBackground(savedPreviewSettings.background) ?? normalizeBackground(galleryConfig.background) ?? 'dark')
const defaultPerPage = clampInteger(galleryConfig.perPage, 1, 1000, 40)
const perPage = ref(clampInteger(savedPreviewSettings.perPage, 1, 1000, defaultPerPage))
const perPageOptions = computed(() => [...new Set([10, 20, 40, 60, 80, 100, 150, 200, defaultPerPage, perPage.value])].sort((a, b) => a - b))

const defaultSeconds = clampInteger((galleryConfig.slideshowInterval ?? 4000) / 1000, 1, 60, 4)
const defaultCollageCount = clampInteger(galleryConfig.collageCount, 2, 9, 4)
const slideshowSeconds = ref(clampInteger(savedPreviewSettings.slideshowSeconds, 1, 60, defaultSeconds))
// Migracja poprzedniego zapisu: wyłączony kolaż oznacza jedno zdjęcie.
const collageCount = ref(savedPreviewSettings.collageMode === false
  ? 1
  : clampInteger(savedPreviewSettings.collageCount, 1, 9,
      savedPreviewSettings.collageMode === true ? defaultCollageCount : 1))
const collageMode = computed(() => collageCount.value > 1)
const autoFullscreen = ref(savedPreviewSettings.autoFullscreen ?? galleryConfig.autoFullscreen ?? false)

const showPhotoInfo = ref(savedPreviewSettings.showPhotoInfo ?? showCaptions)

watch([slideshowSeconds, collageCount, autoFullscreen, showPhotoInfo, background, perPage], () => {
  try {
    localStorage.setItem(previewSettingsKey, JSON.stringify({
      background: background.value,
      perPage: perPage.value,
      autoFullscreen: autoFullscreen.value,
      showPhotoInfo: showPhotoInfo.value,
      slideshowSeconds: clampInteger(slideshowSeconds.value, 1, 60, defaultSeconds),
      collageCount: collageCount.value,
    }))
  } catch { /* Galeria działa również bez localStorage. */ }
})

const collageImages = computed(() => {
  const images = previewImages.value
  if (!images.length) return []

  const start = Math.max(0, selectedImageIndex.value)

  return Array.from(
    { length: Math.min(collageCount.value, images.length) },
    (_, index) => images[(start + index) % images.length]
  )
})
const collageColumns = computed(() =>
  Math.max(1, Math.ceil(Math.sqrt(collageImages.value.length)))
)

const collageRows = computed(() =>
  Math.ceil(collageImages.value.length / Math.max(1, collageColumns.value))
)
const startSlideshow = () => {
  clearInterval(slideshowTimer)

  slideshowActive.value = true

  const delay = clampInteger(slideshowSeconds.value, 1, 60, defaultSeconds) * 1000

  slideshowTimer = setInterval(nextImage, delay)
}

watch(slideshowSeconds, () => {
  if (slideshowActive.value) startSlideshow()
})

const thumbnailStripRef = ref(null)

// Najnowsze w całej galerii, niezależnie od aktywnej kategorii.
const latestPhotos = computed(() => [...allPhotos.value]
  .sort((a, b) => String(b.mtime || '').localeCompare(String(a.mtime || '')) || a.url.localeCompare(b.url))
  .slice(0, 16))
const previewSource = ref('gallery')
const previewImages = computed(() => previewSource.value === 'latest' ? latestPhotos.value : filtered.value)

const getImageCounterText = (image) => {
  if (!showImageCounter) return ''

  const index = filtered.value.findIndex(
    (photo) => photo.url === image.url
  )

  if (index === -1) return ''

  return `${index + 1}/${filtered.value.length}`
}

const getCardCaption = (image) => {
  const parts = []

  const counter = getImageCounterText(image)

  if (counter) {
    parts.push(counter)
  }

  if (image.caption) {
    parts.push(image.caption)
  }

  return parts.join(' • ')
}

const selectedImageIndex = computed(() => {
  if (!selectedImage.value) return -1

  return previewImages.value.findIndex(
    (image) => image.url === selectedImage.value.url
  )
})

const imageCounterText = computed(() => {
  if (!selectedImage.value) return ''
  if (selectedImageIndex.value < 0) return ''

  return `Zdjęcie ${selectedImageIndex.value + 1}/${previewImages.value.length}`
})

const scrollActiveThumbnail = async () => {
  await nextTick()

  const strip = thumbnailStripRef.value
  if (!strip || !selectedImage.value) return

  const activeThumbnail = strip.querySelector(
    `[data-image-url="${CSS.escape(selectedImage.value.url)}"]`
  )

  activeThumbnail?.scrollIntoView({
    behavior: 'smooth',
    block: 'nearest',
    inline: 'center',
  })
}

const selectPreviewImage = (image) => {
  selectedImage.value = image
}

const nextImage = () => {
  const images = previewImages.value
  if (!images.length) return

  const currentIndex = selectedImageIndex.value
  const nextIndex =
    currentIndex >= images.length - 1
      ? 0
      : currentIndex + 1

  selectedImage.value = images[nextIndex]
}

const prevImage = () => {
  const images = previewImages.value
  if (!images.length) return

  const currentIndex = selectedImageIndex.value
  const previousIndex =
    currentIndex <= 0
      ? images.length - 1
      : currentIndex - 1

  selectedImage.value = images[previousIndex]
}

const scrollThumbnailStrip = (direction) => {
  thumbnailStripRef.value?.scrollBy({
    left: direction * 400,
    behavior: 'smooth',
  })
}

watch(
  () => selectedImage.value?.url,
  () => {
    scrollActiveThumbnail()
  }
)

const pages = computed(() => Math.max(1, Math.ceil(filtered.value.length / perPage.value)))
watch(perPage, () => { page.value = 1 })
const paginated = computed(() => {
  const start = (page.value - 1) * perPage.value
  return filtered.value.slice(start, start + perPage.value)
})



const getPhotoFolder = (url) => {
  const normalized = String(url || '').replace(/\\/g, '/')
  const marker = '/foto/'
  const markerIndex = normalized.indexOf(marker)

  if (markerIndex === -1) return ''

  const relativePath = normalized.slice(markerIndex + marker.length)
  const lastSlash = relativePath.lastIndexOf('/')

  return lastSlash === -1
    ? ''
    : relativePath.slice(0, lastSlash)
}

const mapWithCaptions = (data) => {
  return (Array.isArray(data) ? data : []).map((image) => {
    const url = String(image.url || '').replace(/\\/g, '/')
    const thumb = String(image.thumb || '').replace(/\\/g, '/')
    const fileName = url.split('/').pop() || ''
    const extension = fileName.includes('.')
      ? fileName.split('.').pop().toLowerCase()
      : ''

    const sizeKb = Math.max(
      1,
      Math.round(Number(image.size || 0) / 1024)
    )

    const captionParts = []

    if (galleryConfig.nameCaptions && fileName) {
      captionParts.push(fileName)
    }

    if (galleryConfig.extensionCaptions && extension) {
      captionParts.push(extension.toUpperCase())
    }

    if (galleryConfig.sizeCaptions) {
      captionParts.push(`${sizeKb} KB`)
    }

    if (
      galleryConfig.resolutionCaptions &&
      image.width &&
      image.height
    ) {
      captionParts.push(`${image.width}×${image.height}`)
    }

    return {
      ...image,
      url,
      thumb,
      folder: getPhotoFolder(url),
      ext: extension,
      caption: captionParts.join(' • '),
    }
  })
}

const selectFolder = (folder) => {
  selectedFolder.value = folder
  page.value = 1

  filtered.value = folder
    ? allPhotos.value.filter((photo) => photo.folder === folder)
    : allPhotos.value
}

const chooseCategory = (folder) => {
  selectFolder(folder)
  categoryMenuOpen.value = false
}

const closeCategoryOnBlur = (event) => {
  if (!event.currentTarget.contains(event.relatedTarget)) {
    categoryMenuOpen.value = false
  }
}

const next = () => {
  if (page.value < pages.value) page.value += 1
}

const prev = () => {
  if (page.value > 1) page.value -= 1
}

const openPreview = async (image, source = 'gallery', withTools = false) => {
  clearTimeout(closeTimer)
  modalRemoving.value = false
  previewSource.value = source
  selectedImage.value = image
  previewControlsVisible.value = withTools

  modalActive.value = false

  await nextTick()

  modalActive.value = true
  modalContainerRef.value?.focus({ preventScroll: true })
  // Narzędzia otwieramy bez auto-fullscreen, aby ustawienia były dostępne.
  if (!withTools && autoFullscreen.value && !document.fullscreenElement) {
    await togglePreviewFullscreen()
  }
  scrollActiveThumbnail()
}

const openTools = () => {
  const image = paginated.value[0]
  if (image) openPreview(image, 'gallery', true)
}

const closePreview = () => {
  modalRemoving.value = true
  if (document.fullscreenElement && document.fullscreenElement === modalContainerRef.value) {
    document.exitFullscreen().catch(() => {})
  }
	hideMagnifier()
  stopSlideshow()
  modalActive.value = false
  modalRemoving.value = true
  clearTimeout(closeTimer)
  closeTimer = setTimeout(() => {
    selectedImage.value = null
    modalRemoving.value = false
  }, 300)
}





const showMessage = (text, duration = 3000) => {
  if (!enableToasts) return
  clearTimeout(messageTimer)
  slideshowMessage.value = text
  showSlideshowMessage.value = true
  messageTimer = setTimeout(() => {
    showSlideshowMessage.value = false
  }, duration)
}



function stopSlideshow() {
  if (!slideshowActive.value) return
  slideshowActive.value = false
  clearInterval(slideshowTimer)
  slideshowTimer = null
  showMessage('⏸ Wyłączony')
}

const handleKey = (event) => {
  if (!selectedImage.value || modalRemoving.value || event.isComposing) return
  if (event.ctrlKey || event.metaKey || event.altKey) return

if (event.key.toLowerCase() === 'z') {
  event.preventDefault()
  slideshowActive.value ? stopSlideshow() : startSlideshow()
  return
}

  const editing = event.target?.closest?.('input, select, textarea, [contenteditable]:not([contenteditable="false"])')

  // Strzałki działają również po kliknięciu przycisków i miniatur.
  if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
    if (editing && modalContainerRef.value?.contains(editing)) return
    event.preventDefault()
    event.stopPropagation()
    hideMagnifier()
    if (event.key === 'ArrowRight') nextImage()
    else prevImage()
    return
  }

  if (event.key === 'Escape') {
    if (document.fullscreenElement) return
    closePreview()
    return
  }

  if (editing || event.target?.closest?.('button')) return

  if (event.key.toLowerCase() === 'f') {
    event.preventDefault()
    togglePreviewFullscreen()
  } else if (event.key === ' ' || event.key === 'Spacebar') {
    event.preventDefault()
    nextImage()
  } else if (event.key === 'Enter') {
  event.preventDefault()
  prevImage()
  return
}
}





let galleryPromise = null
let galleryLoaded = false

const loadGallery = async (force = false) => {
  if (galleryLoaded && !force) return

  if (galleryPromise) {
    return galleryPromise
  }

  galleryPromise = (async () => {
    loading.value = true

    try {
if (!Array.isArray(galleryConfig.allowedExt)) {
  throw new Error('Brak galleryConfig.allowedExt w config.js')
}
const params = new URLSearchParams({
  allowedExt: allowedExt.value.join(','),
})

const response = await fetch(
  `/src_my_source/php/generate_thumbs.php?${params.toString()}`,
  {
    cache: 'no-store',
  }
)

      if (!response.ok) {
        throw new Error(`HTTP ${response.status}`)
      }

      const data = await response.json()

      if (!Array.isArray(data)) {
        throw new Error(data?.error || 'Nieprawidłowa odpowiedź PHP')
      }

      const photos = mapWithCaptions(data)

      allPhotos.value = photos

      folders.value = [
        ...new Set(
          photos
            .map((photo) => photo.folder)
            .filter(Boolean)
        ),
      ].sort((a, b) =>
        a.localeCompare(b, 'pl', {
          sensitivity: 'base',
        })
      )

      selectFolder(selectedFolder.value)
      serverStats.value = null
      try {
        const statsResponse = await fetch('/src_my_source/source/gallery_stats.json', { cache: 'no-store' })
        if (!statsResponse.ok) throw new Error(`HTTP ${statsResponse.status}`)
        const stats = await statsResponse.json()
        if (stats.version !== 2 || stats.total_files !== photos.length ||
            !Array.isArray(stats.extensions) || !Array.isArray(stats.categories)) {
          throw new Error('Nieaktualne lub niezgodne statystyki')
        }
        serverStats.value = stats
      } catch (error) {
        console.warn('Statystyki serwera niedostępne:', error)
      }
      galleryLoaded = true
    } catch (error) {
      console.error('Błąd ładowania galerii:', error)

      serverStats.value = null
      allPhotos.value = []
      filtered.value = []
      folders.value = []
      page.value = 1
    } finally {
      loading.value = false
    }
  })()

  try {
    await galleryPromise
  } finally {
    galleryPromise = null
  }
}

const applyBackground = () => {
  document.body.dataset.background = background.value
}
watch(background, applyBackground)

const allowedExt = computed(() => {
  const extensions = Array.isArray(galleryConfig.allowedExt)
    ? galleryConfig.allowedExt
    : []

  return [...new Set(extensions
    .map(ext => String(ext).trim().replace(/^\.+/, '').toLowerCase())
    .filter(ext => /^[a-z0-9]{1,16}$/.test(ext)))]
})

// Statystyki całej galerii — niezależnie od paginacji i filtra.
const formatStatsBytes = (bytes) => {
  if (bytes == null || !Number.isFinite(bytes)) return '—'
  const units = ['B', 'KB', 'MB', 'GB', 'TB']
  let value = bytes
  let unit = 0
  while (value >= 1024 && unit < units.length - 1) {
    value /= 1024
    unit++
  }
  return `${value.toLocaleString('pl-PL', { maximumFractionDigits: 2 })} ${units[unit]}`
}

const galleryStats = computed(() => {
  if (serverStats.value) return serverStats.value
  // Awaryjnie oblicz podstawowe statystyki z listy zdjęć.
  const extensions = new Map(allowedExt.value.map(name => [name, { name, count: 0, size: 0 }]))
  const categories = new Map()
  let total = 0
  let min = null
  let max = null
  let sizedCount = 0

  for (const photo of allPhotos.value) {
    const name = (photo.url.split('/').pop() || '').split('.').pop().toLowerCase()
    const folder = photo.folder || ''
    const bytes = Number(photo.size)
    const validSize = photo.size != null && Number.isFinite(bytes) && bytes >= 0
    const size = validSize ? bytes : 0
    if (validSize) {
      total += size
      min = min === null ? size : Math.min(min, size)
      max = max === null ? size : Math.max(max, size)
      sizedCount++
    }
    if (!extensions.has(name)) extensions.set(name, { name, count: 0, size: 0 })
    if (!categories.has(folder)) categories.set(folder, { name: folder, count: 0, size: 0 })
    for (const item of [extensions.get(name), categories.get(folder)]) {
      item.count++
      item.size += size
    }
  }

  return {
    total, min, max,
    average: sizedCount ? total / sizedCount : null,
    extensions: [...extensions.values()]
      .sort((a, b) => b.count - a.count || a.name.localeCompare(b.name))
      .map(item => ({ ...item, percent: allPhotos.value.length ? Math.round(item.count / allPhotos.value.length * 1000) / 10 : 0 })),
    categories: [...categories.values()].sort((a, b) => a.name.localeCompare(b.name, 'pl')),
  }
})

onMounted(() => {
  applyBackground()
  window.addEventListener('keydown', handleKey, true)
  document.addEventListener('fullscreenchange', handleFullscreenChange)
  loadGallery()
})

onUnmounted(() => {
	document.removeEventListener('fullscreenchange', handleFullscreenChange)
  window.removeEventListener('keydown', handleKey, true)
    clearInterval(slideshowTimer)

  clearTimeout(messageTimer)
  clearTimeout(closeTimer)
})
</script>


<style scoped>



</style>
