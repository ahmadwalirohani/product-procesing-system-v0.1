<template>
  <div>
    <VCol cols="12">
      <VCard>
        <VCardText class="d-flex flex-wrap py-4 gap-4">
          <div class="app-user-search-filter d-flex align-center flex-wrap gap-4">
            <div style="inline-size: 20rem;">
              <VMenu
                v-model="ReportModels.AccountMenu"
                :close-on-content-click="false"
              >
                <template #activator="{ props }">
                  <VBtn
                    color="indigo"
                    v-bind="props"
                    block
                    class="mt-4"
                  >
                    {{ ReportModels.account?ReportModels.account.name: 'شریک انتخاب' }}
                  </VBtn>
                </template>

                <VCard
                  min-width="300"
                  min-height="500"
                >
                  <VCardText>
                    <VTextField
                      v-model="ReportModels.filterAccount"
                      label="د شریک پلټنه"
                      @update:model-value="SearchAccountFn"
                    />
                  </VCardText>
                  <VCardText>
                    <VList
                      lines="three"
                      select-strategy="single-leaf"
                      max-height="350"
                    >
                      <VListItem
                        v-for="(account,index) in Accounts"
                        :key="account.id"
                        :value="account.id"
                        @click="SetAccount(account.isActive,index)"
                      >
                        <template #prepend="{ }">
                          <VListItemAction start>
                            <VCheckboxBtn :model-value="account.isActive" />
                          </VListItemAction>
                        </template>
                        <VListItemTitle> {{ account.code }}#  {{ account.name }}  </VListItemTitle>
                      </VListItem>
                    </VList>
                  </VCardText>
                </VCard>
              </VMenu>
            </div>
            <div style="inline-size: 15rem;">
              <AppSelect
                v-model="ReportModels.currency"
                label="د اسعارو انتخاب"
                :items="Currencies"
                item-title="name"
                item-value="id"
                density="compact"
              />
            </div>
            <div style="inline-size: 10rem;">
              <AppTextField
                v-model="ReportModels.start_date"
                label="د شروع تاریخ"
                density="compact"
                type="date"
              />
            </div>
            <div style="inline-size: 10rem;">
              <AppTextField
                v-model="ReportModels.end_date"
                label="د ختم تاریخ"
                density="compact"
                type="date"
              />
            </div> 
            <!-- 👉 Add user button -->
            <VBtn
              :loading="ReportModels.SearchLoading"
              :disabled="!ReportModels.currency || !ReportModels.account"
              @click="onSearchFn"
            >
              <IconBtn @click="PrintOutFn">
                <VIcon icon="tabler-search" />
              </IconBtn>
            </VBtn>
            <VBtn
              :loading="ReportModels.SearchLoading"
              color="secondary"
            >
              <IconBtn>
                <VIcon icon="tabler-printer" />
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
          <template #item.created_at=" { item } ">
            {{ new Date(item.raw.created_at).toLocaleString() }}
          </template>

          <template #item.transactionType=" { item } ">
            <VChip>
              {{ resolveTransactionType[item.raw.transactionType] }}
            </VChip>
          </template>

          <template #item.credit="{ item }">
            <VChip
              v-show="item.raw.credit != 0"
              color="success"
            >
              {{ item.raw.credit }} {{ item.raw.currency.symbol }}
            </VChip>
          </template>

          <template #item.debit="{ item }">
            <VChip
              v-show="item.raw.debit !== 0"
              color="primary"
            >
              {{ item.raw.debit }} {{ item.raw.currency.symbol }}
            </VChip>
          </template>
          <template #item.balance="{ item }">
            {{ item.raw.balance }} {{ item.raw.currency.symbol }}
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
import { default as axios, default as axiosIns } from '@axios'
import { onBeforeMount, reactive } from 'vue'
import print from '@/plugins/print'
import { VDataTableServer } from 'vuetify/labs/VDataTable'

const totalPage = ref(1)
const totalRows = ref(0)
const rows = ref([])
const Accounts = ref(undefined)
let PageLink = []
let RawAccounts = []
const Currencies = ref(undefined)
const isDialogVisible = ref(false)
const BillDetails = ref([])

const options = ref({
  page: 1,
  itemsPerPage: 50,
  sortBy: [],
  groupBy: [],
  search: undefined,
})

const resolveTransactionType = {
  'START-AMOUNT': 'د شروع بیلانس',
  'DEBIT-SHARE-HOLDER-AMOUNT': 'بردګي',
  'CREDIT-SHARE-HOLDER-AMOUNT': 'رسیدګي',
  'CREDIT-SHAREHOLDERS-AMOUNT-OF-TILLS': 'رسیدګي دخل څخه',
  'CREDIT-SHAREHOLDERS-AMOUNT-OF-BANKS': 'رسیدګي بانک / صرافي څخه',
  'DEBIT-SHARE-HOLDER-AMOUNT-OF-EXTRA': 'متفرقه حساب',
  'CREDIT-SHARE-HOLDER-AMOUNT-OF-EXTRA': 'متفرقه حساب',
  'CONTAINER-PROFIT-PARTITION': 'د کانتینر د ګټي ویش',
}

const ReportModels = reactive({
  filter: '',
  SearchLoading: false,
  start_date: new Date().toISOString().split('T')[0],
  end_date: new Date().toISOString().split('T')[0],
  currency: null,
  account: null,
  filterAccount: '',
  AccountMenu: false,
})

// Headers
const headers = [
  {
    title: '',
    key: 'actions',
    sortable: false,
  },
  {
    title: 'ID',
    key: 'id',
  },
  {
    title: 'تاریخ',
    key: 'created_at',
  },
  {
    title: 'معاملي ډول',
    key: 'transactionType',
  },
  {
    title: 'تفصیل',
    key: 'remarks',
  },
  {
    title: 'رسیدګي',
    key: 'credit',
  },
  {
    title: 'بردګي',
    key: 'debit',
  },
  {
    title: 'بیلانس',
    key: 'balance',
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


const OnPaginateFn = val =>{
  fetchModelData(PageLink[val].url)
}



const onSearchFn = () => {
  ReportModels.SearchLoading = true
  axios.get(`/general/resources/${
    btoa(encodeURIComponent(JSON.stringify({
      id: ReportModels.account,
      start_date: ReportModels.start_date,
      end_date: ReportModels.end_date,
      currency: ReportModels.currency,
      options: options.value,
      _class: 'AccountsReports',
      _method_name: 'get_share_holder_ledger_statements',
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

const SetAccount = (isActive, id)=> {
  Accounts.value[id].isActive = !isActive
  if(!isActive)
  {
    ReportModels.account = Accounts.value[id]
    ReportModels.AccountMenu = false
  }
  else{
    ReportModels.account = null
  }
}

const SearchAccountFn = val => {
  const needle = val.toLowerCase()

  Accounts.value = RawAccounts.filter(v =>  v.name.toLowerCase().indexOf(needle) > -1  )
}

onBeforeMount(async () => {
  if(!Accounts.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(JSON.stringify({
        _class: 'AccountsReports',
        _method_name: 'get_account_as_items',
        _account: 'ShareHolder',
      }))
    }`)
      .then(Response=>{
        Accounts.value = Response.data.data
        RawAccounts = Response.data.data
      })
  }
  if(!Currencies.value)
  {
    axios.get(`/general/resources/${
      btoa(encodeURIComponent(JSON.stringify({
        _class: 'SettingReport',
        _method_name: 'get_currencies_as_items',
      })))
    }`)
      .then(Response=>{
        Currencies.value = Response.data.data
      })
  }
})

const PrintOutFn = ()=>{
  print('/print/ledger_printout', {
    name: ReportModels.account.sname,
    phone: ReportModels.account.phone,
    address: ReportModels.account.address,
    code: ReportModels.account.code,
    body: function(){
      let _Rows = ''
      rows.value.forEach((row, index)=>{
        _Rows += '<tr>'
        _Rows += `<td class="nazanin-regular"> ${ index+1 } </td>`
        _Rows += `<td class="nazanin-regular"> ${ new Date(row.created_at).toDateString() } </td>`
        _Rows += `<td class="nazanin-regular"> ${ resolveTransactionType[row.transactionType] } </td>`
        _Rows += `<td class="nazanin-regular"> ${ row.remarks || '' } </td>`
        _Rows += `<td class="nazanin-regular"> ${ row.bill_no || '' } </td>`
        _Rows += `<td class="nazanin-regular"> ${ row.credit ? ((Number(row.credit).toFixed(2) || '0.00') +'  '+ row.currency.symbol):'' }</td>`
        _Rows += `<td class="nazanin-regular"> ${  row.debit ? ((Number(row.debit ).toFixed(2) || '0.00') +'  '+ row.currency.symbol):''  }</td>`
        _Rows += `<td class="nazanin-regular"> ${ row.balance } ${ row.currency.symbol }</td>`
        _Rows += '</tr>'
      })
      
      return _Rows
    },
    total_credit: function(){
      return Number(rows.value.reduce((p, c)=> p + Number(c.credit), 0)).toFixed(2)
    },
    total_debit: function(){
      return Number(rows.value.reduce((p, c)=> p + Number(c.debit), 0)).toFixed(2)
    },
    balance: function(){
      return Number(ReportModels.account?.balancies.filter(b => b.currency_id == ReportModels.currency)[0]?.balance).toFixed(2)
    },
  })
}
</script>

<style lang="sass">
.v-label
 font-family: Figtree, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji" !important
</style>
