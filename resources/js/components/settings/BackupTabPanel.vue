<template>
  <div>
    <VCard>
      <VCardText class="d-flex flex-wrap py-4 gap-4">
        <VCardTitle>
          بیک اف 
        </VCardTitle>
        <VSpacer />ٔ‍

        <div class="app-user-search-filter d-flex align-center flex-wrap gap-4">
          <VBtn
            type="submit"
            :loading="DataEntryForm.StoreLoading"
            prepend-icon="tabler-plus"
            @click="TakeBackupFn"
          >
            نوی بیک اف اخیستل
          </VBtn>
        </div>
      </VCardText>

      <VDivider />

      <!-- SECTION datatable -->
      <VDataTableServer
        v-model:items-per-page="options.itemsPerPage"
        v-model:page="options.page"
        :items="rows"
        :items-length="totalRows"
        :headers="headers"
        class="text-no-wrap"
        height="500"
        fixed-header=""
        :search="searchQuery"
        @update:options="options = $event"
      >
        <!-- Status -->
          
        <template #item.user="{ item }">
          {{ item.raw.user?.name }}
        </template> 
      
        <template #item.size="{ item }">
          {{ Math.ceil(item.raw.size / 1024) }} KB
        </template> 
        <template #item.file="{ item }">
          <a
            :href="item.raw.file"
            download
          >Database file</a>
        </template> 

        <!-- pagination -->
        <template #bottom>
          <VDivider />
          <div class="d-flex align-center justify-sm-space-between justify-center flex-wrap gap-3 pa-5 pt-3">
            <p class="text-sm text-disabled mb-0">
              {{ paginationMeta(options, totalRows) }}
            </p>

            <VPagination
              v-model="options.page"
              :length="Math.ceil(totalRows / options.itemsPerPage)"
              :total-visible="$vuetify.display.xs ? 1 : Math.ceil(totalRows / options.itemsPerPage)"
              @update:model-value="OnPaginateFn"
            >
              <template #prev="slotProps">
                <VBtn
                  variant="tonal"
                  color="default"
                  v-bind="slotProps"
                  :icon="false"
                >
                  شاته
                </VBtn>
              </template>

              <template #next="slotProps">
                <VBtn
                  variant="tonal"
                  color="default"
                  v-bind="slotProps"
                  :icon="false"
                >
                  مخته
                </VBtn>
              </template>
            </VPagination>
          </div>
        </template>
      </VDataTableServer>
      <!-- SECTION -->
    </VCard>
  </div>
  <VSnackbar
    v-model="SuccessMsg"
    :timeout="2000"
    location="top"
    color="success"
  >
    عملیه په بریا سره اجرا سول
  </VSnackbar>
  <VSnackbar
    v-model="ErrorMsg"
    :timeout="2000"
    location="top"
    color="primary"
  >
    په عملیه کي مشکل سته
  </VSnackbar>
</template>

<script setup>
import { paginationMeta } from '@/@fake-db/utils'
import axios from '@axios'
import { reactive } from 'vue'
import { VDataTableServer } from 'vuetify/labs/VDataTable'

const searchQuery = ref('')
const isFormValid  = ref(false)
const totalPage = ref(1)
const totalRows = ref(0)
const rows = ref([])
const refForm = ref()
const ErrorMsg = ref(false)
const SuccessMsg = ref(false)

let PageLink = []

const options = ref({
  page: 1,
  itemsPerPage: 50,
  sortBy: [],
  groupBy: [],
  search: undefined,
})

const DataEntryForm = reactive({

  StoreLoading: false,

  ClearForm: function(){

    this.StoreLoading = false

  },
})

// Headers
const headers = [
  {
    title: 'ID',
    key: 'id',
  },
  {
    title: 'فایل',
    key: 'file',
  },
  {
    title: 'حجم',
    key: 'size',
  },
  {
    title: 'یوزر',
    key: 'user',
  },
  {
    title: 'تاریخ',
    key: 'created_at',
  },
]

// 👉 Fetching rows
const fetchModelData = route => {
  axios.get(route)
    .then(response =>{
      rows.value = response.data.data
      totalPage.value = Math.ceil(response.data.total / response.data.per_page)
      totalRows.value = response.data.total
      options.value.page = response.data.current_page
      PageLink = response.data.links
    })
}

watchEffect(fetchModelData(`/general/resources/${
  btoa(encodeURIComponent(JSON.stringify({
    query_search: searchQuery.value,
    options: options.value,
    _class: 'SettingReport',
    _method_name: 'get_backup_history',
  })))
}`))



const TakeBackupFn = ()=>{
  axios.get(`/general/resources/${
    btoa(JSON.stringify({
      _class: 'SettingReport',
      _method_name: 'take_backup',
    }))
  }`)
    .then(res=>{
      fetchModelData(PageLink[options.value.page].url)
    })
}


const OnPaginateFn = val =>{
  fetchModelData(PageLink[val].url)
}
</script>

<style lang="sass">
.v-label
 font-family: Figtree, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji" !important
</style>
