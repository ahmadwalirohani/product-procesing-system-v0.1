<template>
  <div>
    <VCard>
      <VCardText class="d-flex flex-wrap py-4 gap-4">
        <VCardTitle>
          عوایدو او مصارفو کوډونه
        </VCardTitle>
        <VSpacer />ٔ‍
        <VForm
          ref="refForm"
          v-model="isFormValid"
          @submit.prevent="AddToDatabase"
        >
          <div class="app-user-search-filter d-flex align-center flex-wrap gap-4">
            <div style="inline-size: 10rem;">
              <AppTextField
                v-model="DataEntryForm.name"
                placeholder="نوم"
                :rules="[requiredValidator]"
                density="compact"
              />
            </div> 
            <div style="inline-size: 10rem;">
              <AppTextField
                v-model="DataEntryForm.code"
                :rules="[requiredValidator]"
                placeholder="کود "
                density="compact"
              />
            </div> 
            <div style="inline-size: 10rem;">
              <AppSelect
                v-model="DataEntryForm.type"
                :rules="[requiredValidator]"
                placeholder="ډول "
                density="compact"
                item-title="label"
                item-value="value"
                :items="[
                  {
                    label:'عاید',
                    value: 'income'
                  },
                  {
                    label: 'مصرف',
                    value: 'expense'
                  }
                ]"
              />
            </div> 
            
            <!-- 👉 Add user button -->
            <VBtn
              v-if="DataEntryForm.is_update"
              type="submit"
              :loading="DataEntryForm.StoreLoading"
              prepend-icon="tabler-plus"
              color="secondary"
            >
              تغیر کود
            </VBtn>
            <VBtn
              v-else
              type="submit"
              :loading="DataEntryForm.StoreLoading"
              prepend-icon="tabler-plus"
            >
              نوی کود
            </VBtn>
          </div>
        </VForm>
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
        <template #item.type="{ item }">
          <VChip
          
            size="small"
            label
            class="text-capitalize"
          >
            {{ resolveTypeVariant(item.raw.type).value }}
          </VChip>
        </template> 

        <!-- Actions -->
        <template #item.actions="{ item }">
          <IconBtn @click="ActivateModelFn(item.raw)">
            <VIcon :icon="resolveStatusVariant(item.raw.status).icon" />
          </IconBtn>
          <IconBtn @click="EditModelFn(item.raw)">
            <VIcon icon="tabler-edit" />
          </IconBtn>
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
import AppSelect from '@/@core/components/app-form-elements/AppSelect.vue'
import { requiredValidator } from '@/@core/utils/validators'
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
  name: null,
  type: null,
  code: null,
  StoreLoading: false,
  id: null,
  is_update: false,
  ClearForm: function(){
    this.name = null
    this.code = null
    this.type = null
    this.StoreLoading = false
    this.id = null
    this.is_update = false
  },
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
    title: 'کود',
    key: 'code',
  },
  {
    title: 'ډول',
    key: 'type',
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
    query_search: searchQuery.value,
    options: options.value,
    _class: 'SettingReport',
    _method_name: 'get_expense_income_codes',
  })))
}`))

const resolveStatusVariant = stat => {
  if (stat === 1)
    return { value: 'فعاله', color: 'success', icon: 'tabler-eye-off' }

  return { value: 'غیري فعاله', color: 'danger', icon: 'tabler-eye' }
}

const resolveTypeVariant = stat => {
  if (stat === 'income')
    return { value: 'عواید', color: 'success', icon: 'tabler-eye-off' }

  return { value: 'مصرف', color: 'danger', icon: 'tabler-eye' }
}

const AddToDatabase = () => {
  refForm.value?.validate().then(({ valid }) => {
    if (valid) {
      DataEntryForm.StoreLoading = true
      axios.post('/general/actions', Object.assign({}, {
        _class: 'SettingActions',
        _method_name: 'store_ex_in_code',
        _validation_class: 'CreateEICodeRequest',
      }, DataEntryForm))
        .then(response=>{
          SuccessMsg.value = true
          ErrorMsg.value = false
          DataEntryForm.ClearForm()
          fetchModelData(
            PageLink[options.value.page].url,
          )
        })
        .catch(error=>{
          SuccessMsg.value = false
          ErrorMsg.value = true
          DataEntryForm.StoreLoading = false
        })
    }
  })
 
}


const OnPaginateFn = val =>{
  fetchModelData(PageLink[val].url)
}

const ActivateModelFn = row => {
  axios.get(`/resource_activission/${btoa(JSON.stringify({
    id: row.id,
    model: 'Code',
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

const EditModelFn = raw => {
  DataEntryForm.name = raw.name
  DataEntryForm.code = raw.code
  DataEntryForm.type = raw.type
  DataEntryForm.id = raw.id
  DataEntryForm.is_update = true
}
</script>

<style lang="sass">
.v-label
 font-family: Figtree, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji" !important
</style>
