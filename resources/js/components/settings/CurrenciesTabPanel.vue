<template>
  <div>
    <VCol cols="12">
      <VCard>
        <VCardText class="d-flex flex-wrap py-4 gap-4">
          <VBtn @click="isDialogVisible = true">
            د اسعارو د تبادلي نرخونه
          </VBtn>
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
                  v-model="DataEntryForm.symbol"
                  :rules="[requiredValidator]"
                  placeholder="سمبول "
                  density="compact"
                />
              </div> 
            
              <!-- 👉 Add user button -->
              <VBtn
                type="submit"
                :loading="DataEntryForm.StoreLoading"
                prepend-icon="tabler-plus"
              >
                نوی اسعار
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

          <!-- Actions -->
          <template #item.actions="{ item }">
            <IconBtn @click="ActivateModelFn(item.raw)">
              <VIcon :icon="resolveStatusVariant(item.raw.status).icon" />
            </IconBtn>
            <IconBtn
              v-if="!item.raw.is_default"
              @click="SetDefaultCurrency(item.raw)"
            >
              <VIcon icon="tabler-checkbox" />
            </IconBtn>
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

    <VDialog
      v-model="isDialogVisible"
      max-width="600"
    >
      <!-- Dialog close btn -->
      <DialogCloseBtn @click="isDialogVisible = !isDialogVisible" />

      <!-- Dialog Content -->
      <VCard title="نوي تبادلي نرخونه زیاتول">
        <VCardText>
          <VRow>
            <VCol
              v-for="(currency,index) in rows"
              :key="index"
              cols="12"
            >
              <VRow>
                <VCol cols="4">
                  <AppTextField
                    v-model="ExchangeCurrency.currency[index]"
                    :value="currency.id"
                    readonly=""
                    :label="currency.name"
                    dense
                  />
                </VCol>
                <VCol
                  v-if="currency.is_default==1"
                  cols="3"
                >
                  <AppTextField
                    v-model="ExchangeAmounts.amount[index]"
                    :model-value="1"
                    readonly=""
                    label="معادل"
                    dense
                  />
                </VCol>
                <VCol
                  v-if="currency.is_default!=1"
                  cols="3"
                >
                  <AppTextField
                    v-model="ExchangeAmounts.amount[index]"
                    label="معادل"
                    type="number"
                    step="00.00"
                    dense
                  />
                </VCol>
                <VCol
                  v-if="currency.is_default==1"
                  cols="3"
                >
                  <AppTextField
                    v-model="ExchangeRates.rate[index]"
                    readonly=""
                    :model-value="1"
                    label="نرخ"
                    type="number"
                    step="00.00"
                    dense
                  />
                </VCol>
                <VCol
                  v-if="currency.is_default!=1"
                  cols="3"
                >
                  <AppTextField
                    v-model="ExchangeRates.rate[index]"
                    label="نرخ"
                    type="number"
                    step="00.00"
                    dense
                  />
                </VCol>
              </VRow>
            </VCol>
          </VRow>
        </VCardText>

        <VCardText class="d-flex justify-end flex-wrap gap-3">
          <VBtn
            variant="tonal"

            color="secondary"
            @click="isDialogVisible = false"
          >
            بندول
          </VBtn>
           
          <VBtn
            type="submit"
            @click="StoreExchangeRatesFn"
          >
            ثبت
          </VBtn>
        </VCardText>
      </VCard>
    </VDialog>
  </div>
</template>

<script setup>
import { requiredValidator } from '@/@core/utils/validators'
import { paginationMeta } from '@/@fake-db/utils'
import axios from '@axios'
import { onMounted, reactive } from 'vue'
import { VDataTableServer } from 'vuetify/labs/VDataTable'

const searchQuery = ref('')
const isFormValid  = ref(false)
const totalPage = ref(1)
const totalRows = ref(0)
const deleteDialog =  ref(false)
const rows = ref([])
const refForm = ref()
const errorShow = ref(false)
const isDialogVisible = ref(false)
const CurrencysRow = ref([])
const CurrencyExchangeRates = ref(undefined)

const ExchangeRates = ref({
  rate: [],
})

const ExchangeAmounts = ref({
  amount: [],
})

const ExchangeCurrency = ref({
  currency: [],
})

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
  symbol: null,
  StoreLoading: false,
  id: null,
  is_update: false,
  ClearForm: function(){
    this.name = null
    this.symbol = null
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
    title: 'سمبول',
    key: 'symbol',
  },
  {
    title: 'Default',
    key: 'is_default',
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
    _method_name: 'get_currencies_resource',
  })))
}`))

const resolveStatusVariant = stat => {
  if (stat === 1)
    return { value: 'فعاله', color: 'success', icon: 'tabler-eye-off' }

  return { value: 'غیري فعاله', color: 'danger', icon: 'tabler-eye' }
}

const AddToDatabase = () => {
  refForm.value?.validate().then(({ valid }) => {
    if (valid) {
      DataEntryForm.StoreLoading = true
      axios.post('/general/actions', Object.assign({}, {
        _class: 'SettingActions',
        _method_name: 'store_currency',
        _validation_class: 'CreateCurrencyRequest',
      }, DataEntryForm))
        .then(response=>{
          errorShow.value = false
          DataEntryForm.ClearForm()
          fetchModelData(
            PageLink[options.value.page].url,
          )
        })
        .catch(error=>{
          errorShow.value = true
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
    model: 'Currency',
    status: row.status,
  }))}`)
    .then(res=>{
      deleteDialog.value = false
      fetchModelData(
        PageLink[options.value.page].url,
      )
    })
    .catch(error=>{
      
    })
}

const SetDefaultCurrency = raw =>{
  axios.post('/general/actions', Object.assign({}, {
    _class: 'SettingActions',
    _method_name: 'set_default_currency',
    id: raw.id,
  }))
    .then(res=>{
      fetchModelData(
        PageLink[options.value.page].url,
      )
    })
}

onMounted(async() => {
  axios.get(`/general/resources/${
    btoa(JSON.stringify({
      _class: 'SettingReport',
      _method_name: 'get_currency_rates',
    }))
  }`)
    .then(res=>{
      for (let i = 0; i < res.data.data.length; i++) {
        ExchangeAmounts.value.amount[i] = res.data.data[i][0].amount
        ExchangeRates.value.rate[i] = res.data.data[i][0].rate
      }
    })
})

const StoreExchangeRatesFn = ()=>{
  axios.post('/general/actions', Object.assign({}, {
    _class: 'SettingActions',
    _method_name: 'store_currency_exchange_rates',
    rates: ExchangeRates._rawValue.rate,
    amounts: ExchangeAmounts._rawValue.amount,
  }))
    .then(res=>{
      isDialogVisible.value = false
    })
}
</script>

<style lang="sass">
.v-label
 font-family: Figtree, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji" !important
</style>
