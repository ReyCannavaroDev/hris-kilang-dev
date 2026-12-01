import { useRouter, useRoute, RouterLink } from 'vue-router'
import { ref, readonly, reactive, inject, onMounted, onBeforeMount, watchEffect, onActivated, nextTick } from 'vue'

const router = useRouter()
const route = useRoute()
const store = inject('store')
const swal = inject('swal')

const isRead = route.params.id && route.params.id !== 'create'
const actionText = ref(route.params.id === 'create' ? 'Tambah' : route.query.action)
const isBadForm = ref(false)
const isRequesting = ref(false)
const modulPath = route.params.modul
const currentMenu = store.currentMenu
const apiTable = ref(null)
const exportHtml = ref(false)
const formErrors = ref({})
const activeTabIndex = ref(0)
const tsId = `ts=` + (Date.parse(new Date()))

// ------------------------------ PERSIAPAN
onBeforeMount(() => {
  document.title = 'Laporan Slip Gaji'
})

//  @if( $id )------------------- VALUES FORM ! PENTING JANGAN DIHAPUS

//  @else----------------------- LANDING
let initialValues = {}
const changedValues = []
const checkedState = ref()

const values = reactive({
  tipe: 'HTML',
  f_id: null,
  f_det_id: null,
  m_kary_id: null
})

// ------------------------------ POPUP AUTOLOAD KARYAWAN
const karyPopupScrollRef = ref(null)
let karySearchTimer = null
let karyRequestSeq = 0

const karyPopup = reactive({
  open: false,
  loading: false,
  loadingMore: false,
  items: [],
  page: 1,
  hasNext: false,
  total: null,
  search: '',
  selectedLabel: '',
  error: ''
})

async function fetchKaryPopup(page = 1, append = false) {
  if (!values.f_id) return
  const reqSeq = ++karyRequestSeq
  if (append) {
    karyPopup.loadingMore = true
  } else {
    karyPopup.loading = true
    karyPopup.error = ''
  }

  try {
    const params = new URLSearchParams({
      where: `this.t_final_gaji_id=${values.f_id}`,
      simplest: 'true',
      searchfield: 'm_kary.nik, m_kary.nama_depan, m_kary_dir.nama, m_kary_divisi.nama, m_kary_dept.nama',
      paginate: '20',
      page: String(page),
    })
    if (karyPopup.search && karyPopup.search.trim()) {
      params.set('search', karyPopup.search.trim())
    }

    const res = await fetch(`${store.server.url_backend}/operation/t_final_gaji_det?${params.toString()}`, {
      headers: {
        'Content-Type': 'Application/json',
        Authorization: `${store.user.token_type} ${store.user.token}`,
      },
    })
    if (!res.ok) throw new Error('Gagal memuat daftar karyawan')

    const json = await res.json()
    if (reqSeq !== karyRequestSeq) return

    const rows = Array.isArray(json?.data) ? json.data : []
    if (append) {
      const existingIds = new Set(karyPopup.items.map(it => it.id))
      rows.forEach(r => {
        if (!existingIds.has(r.id)) {
          karyPopup.items.push(r)
        }
      })
    } else {
      karyPopup.items = rows
      await nextTick()
      if (karyPopupScrollRef.value) {
        karyPopupScrollRef.value.scrollTop = 0
      }
    }

    karyPopup.page = Number(json?.current_page ?? page)
    karyPopup.hasNext = Boolean(
      json?.has_next !== undefined
        ? json.has_next
        : (json?.last_page ? karyPopup.page < Number(json.last_page) : false)
    )
    karyPopup.total = json?.total ?? null
  } catch (err) {
    if (reqSeq === karyRequestSeq) {
      karyPopup.error = err?.message || 'Gagal memuat data'
    }
  } finally {
    if (reqSeq === karyRequestSeq) {
      karyPopup.loading = false
      karyPopup.loadingMore = false
    }
  }
}

function openKaryPopup() {
  if (!values.f_id) {
    swal.fire({
      icon: 'warning',
      text: 'Harap pilih Final Gaji terlebih dahulu!'
    })
    return
  }
  karyPopup.search = ''
  karyPopup.open = true
  fetchKaryPopup(1, false)
}

function closeKaryPopup() {
  karyPopup.open = false
}

function refreshKaryPopup() {
  fetchKaryPopup(1, false)
}

function onKarySearchInput() {
  clearTimeout(karySearchTimer)
  karySearchTimer = setTimeout(() => {
    fetchKaryPopup(1, false)
  }, 300)
}

function onKaryPopupScroll(e) {
  const el = e?.target
  if (!el || karyPopup.loading || karyPopup.loadingMore || !karyPopup.hasNext) return
  if (el.scrollTop + el.clientHeight >= el.scrollHeight - 40) {
    fetchKaryPopup(karyPopup.page + 1, true)
  }
}

function selectKaryPopup(row) {
  values.f_det_id = row.id
  values.m_kary_id = row['m_kary.id'] ?? row.m_kary_id
  karyPopup.selectedLabel = row['m_kary.nama_depan'] ?? row['m_kary.nama_lengkap'] ?? ''
  karyPopup.open = false
}

function clearKaryPopup() {
  values.f_det_id = null
  values.m_kary_id = null
  karyPopup.selectedLabel = ''
}

// ------------------------------ DETEKSI RESTRICTED USER
const akun = ref({})
if (localStorage.getItem('user')) {
  try {
    const userData = JSON.parse(localStorage.getItem('user'))
    if (userData && typeof userData === 'object') {
      akun.value = userData
    }
  } catch (error) {
    console.error('Gagal memparsing data user dari localStorage:', error)
  }
}

const akunUsername = (akun.value?.data?.username ?? '').toLowerCase()
const isRestrictedUser = ['sisi', 'kristina'].includes(akunUsername)


const onGenerate = async () => {
  if (values.tipe === null) {
    swal.fire({
      icon: 'error',
      text: 'Harap Memilih Tipe Export Dahulu!',
    })
    return
  }
  // if(!values.m_kary_id){
  //   swal.fire({
  //     icon: 'error',
  //     text: 'Silahkan Pilih Karyawan Terlebih Dahulu!',
  //   })
  //   return
  // }
  const tempGet = []
  isRequesting.value = true
  if (values.tipe) {
    if (values.tipe?.toLowerCase() === 'excel') {
      tempGet.push(`export=xls`)
    } else if (values.tipe?.toLowerCase() === 'pdf') {
      tempGet.push(`export=pdf`)
    }
  }
  if (values.periode_from) {
    let tempYear = values.periode_from.split('/')[2]
    let tempMonth = values.periode_from.split('/')[1]
    let tempDay = values.periode_from.split('/')[0]
    tempGet.push(`periode_from=${tempYear}-${tempMonth}-${tempDay}`)
  }
  if (values.periode_to) {
    let tempYear2 = values.periode_to.split('/')[2]
    let tempMonth2 = values.periode_to.split('/')[1]
    let tempDay2 = values.periode_to.split('/')[0]
    tempGet.push(`periode_to=${tempYear2}-${tempMonth2}-${tempDay2}`)
  }
  if (values.f_id) {
    tempGet.push(`f_id=${values.f_id}`)
  }
  if (values.m_kary_id) {
    tempGet.push(`m_kary_id=${values.m_kary_id}`)
  }
  tempGet.push(`size=${values.size || 'A4'}`)
  tempGet.push(`orientation=${values.orientation || 'portrait'}`)

  const paramsGet = tempGet.join("&")
  if (values.tipe?.toLowerCase() !== 'html') {
    exportHtml.value = false
    window.open(`${store.server.url_backend}/web/print_slip` + '?' + paramsGet)
  } else {
    await fetch(`${store.server.url_backend}/web/print_slip` + '?' + paramsGet, {
      headers: {
        'Content-Type': 'html',
      },
    })
      .then(response => response.text())
      .then(html => {
        exportHtml.value = true
        const tempDiv = document.createElement('div')
        tempDiv.innerHTML = html
        const targetDiv = document.getElementById('exportTable')
        targetDiv.innerHTML = ''
        targetDiv.appendChild(tempDiv)
      })
      .catch(error => {
        swal.fire({
          icon: 'error',
          text: error,
        })
      })
  }

  isRequesting.value = false
}

//  @endif -------------------------------------------------END
watchEffect(() => store.commit('set', ['isRequesting', isRequesting.value]))