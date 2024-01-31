<template>
  <div>
    <VCol cols="12">
      <VCard>
        <VCardText class="d-flex flex-wrap py-4 gap-4">
          <div class="app-user-search-filter d-flex align-center flex-wrap gap-4">
            <div style="inline-size: 20rem;">
              <AppTextField
                v-model="ReportModels.filter"
                placeholder="پلټنه"
                density="compact"
              />
            </div> 
            <!-- 👉 Add user button -->
            <VBtn
              :loading="ReportModels.SearchLoading"
              @click="onSearchFn"
            >
              <IconBtn>
                <VIcon icon="tabler-search" />
              </IconBtn>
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
          :search="ReportModels.filter"
          @update:options="options = $event"
        >
          <!-- Status -->
          
          <template #item.status="{ item }">
            <VChip
              :color="resolveStatusVariant(item.raw.status).color"
              size="small"
              label
              class="text-capitalize"
            >
              {{ resolveStatusVariant(item.raw.status).value }}
            </VChip>
          </template> 

          <!-- Actions -->
          <template #item.actions="{ item }">
            <IconBtn @click="ActivateModelFn(item.raw)">
              <VIcon :icon="resolveStatusVariant(item.raw.status).icon" />
            </IconBtn>
            <VMenu
              v-model="item.raw.menu"
              :close-on-content-click="false"
              location="end"
            >
              <template #activator="{ props }">
                <VBtn
                  color="indigo"
                  v-bind="props"
                >
                  بیلانسونه
                </VBtn>
              </template>

              <VCard min-width="300">
                <VTable>
                  <thead>
                    <tr>
                      <th class="text-center">
                        اسعار
                      </th>
                      <th class="text-center">
                        بیلانس
                      </th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr
                      v-for="(balance,index) in item.raw.balancies"
                      :key="index"
                    >
                      <td>{{ balance.currency.name }}</td>
                      <td>{{ Number(balance.balance).toFixed(2) }} {{ balance.currency.symbol }}</td>
                    </tr>
                  </tbody>
                </VTable>
              </VCard>
            </VMenu>
          </template>

          <template #item.is_default="{ item }">
            <VIcon
              v-if="item.raw.is_default"
              icon="tabler-check"
              size="md"
              color="green"
            />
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
    </VCol>
  </div>
</template>

<script setup>
import { paginationMeta } from '@/@fake-db/utils'
import axios from '@axios'
import { onMounted, reactive } from 'vue'
import { VDataTableServer } from 'vuetify/labs/VDataTable'

const searchQuery = ref('')
const totalPage = ref(1)
const totalRows = ref(0)
const rows = ref([])
const CurrencysRow = ref([])

let PageLink = []

const options = ref({
  page: 1,
  itemsPerPage: 50,
  sortBy: [],
  groupBy: [],
  search: undefined,
})

const ReportModels = reactive({
  filter: '',
  SearchLoading: false,
})

// Headers
const headers = [
  {
    title: 'ID',
    key: 'id',
  },
  {
    title: 'نوم',
    key: 'name',
  },
  {
    title: 'تلیفون',
    key: 'phone',
  },
  {
    title: 'کود',
    key: 'code',
  },
  {
    title: 'ادرس',
    key: 'address',
  },
  {
    title: 'وظیفه',
    key: 'job',
  },
  {
    title: 'ایمیل',
    key: 'email',
  },
  {
    title: 'حالت',
    key: 'status',
  },
  {
    title: 'Actions',
    key: 'actions',
    sortable: false,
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
    query_search: ReportModels.filter,
    options: options.value,
    _class: 'AccountsReports',
    _method_name: 'get_commissioner_resource',
  })))
}`))

const resolveStatusVariant = stat => {
  if (stat === 1)
    return { value: 'فعاله', color: 'success', icon: 'tabler-eye-off' }

  return { value: 'غیري فعاله', color: 'danger', icon: 'tabler-eye' }
}

const OnPaginateFn = val =>{
  fetchModelData(PageLink[val].url)
}

const ActivateModelFn = row => {
  axios.get(`/resource_activission/${btoa(JSON.stringify({
    id: row.id,
    model: 'Commissioner',
    status: row.status,
  }))}`)
    .then(res=>{
      fetchModelData(
        PageLink[options.value.page].url,
      )
    })
    .catch(error=>{
      
    })
}

const onSearchFn = () => {
  ReportModels.SearchLoading = true
  axios.get(`/general/resources/${
    btoa(encodeURIComponent(JSON.stringify({
      query_search: ReportModels.filter,
      options: options.value,
      _class: 'AccountsReports',
      _method_name: 'get_commissioner_resource',
    })))
  }`)
    .then(response =>{
      rows.value = response.data.data
      ReportModels.SearchLoading = false
      totalPage.value = Math.ceil(response.data.total / response.data.per_page)
      totalRows.value = response.data.total
      options.value.page = response.data.current_page
      PageLink = response.data.links
    })
}
</script>

<style lang="sass">
.v-label
 font-family: Figtree, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji" !important
</style>
