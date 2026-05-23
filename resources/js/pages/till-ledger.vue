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
                    {{ ReportModels.account?ReportModels.account.name: 'دخل / صرافي انتخاب' }}
                  </VBtn>
                </template>

                <VCard
                  min-width="300"
                  min-height="500"
                >
                  <VCardText>
                    <VTextField
                      v-model="ReportModels.filterAccount"
                      label="د دخل /صرافي  پلټنه"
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
                        <VListItemTitle> {{ account.name }}  </VListItemTitle>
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
                return-object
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
              <IconBtn>
                <VIcon icon="tabler-search" />
              </IconBtn>
            </VBtn>
            <VBtn
              :loading="ReportModels.SearchLoading"
              color="secondary"
              @click="PrintOutFn"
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
          <template #item.exchange="{ item }">
            <span style="font-family: monospace !important">
              {{ item.raw.exchange_rate }} ({{ item.raw.exchange_amount }} {{ item.raw.ex_currency?.symbol }})
            </span>
          </template>
          <template #item.credit="{ item }">
            <VChip
              v-show="item.raw.credit"
              color="success"
              style="font-family: monospace !important;"
            >
              {{ item.raw.credit || '' }} {{ item.raw.currency.symbol }}
            </VChip>
          </template>

          <template #item.debit="{ item }">
            <VChip
              v-show="item.raw.debit"
              color="primary"
              style="font-family: monospace !important;"
            >
              {{ item.raw.debit || '' }} {{ item.raw.currency.symbol }}
            </VChip>
          </template>

          <template #item.remarks="{ item }">
            <span
              v-if="!item.raw.is_remarks_edit"
              @click="item.raw.is_remarks_edit = true"
            > {{ item.raw.remarks }} </span>
            <VMenu
              v-model="item.raw.is_remarks_edit"
              :close-on-content-click="false"
              location-strategy="connected"
              location="middle"
            />
            <VTextField
              v-if="item.raw.is_remarks_edit"
              v-model="item.raw.remarks"
              autofocus
              style="width: 400px;"
              @keyup.enter="editLedger(item.raw.remarks,'remarks',item.raw)"
            >
              <template #append>
                <IconBtn
                  :loading="item.raw.eloading"
                  @click="editLedger(item.raw.remarks,'remarks',item.raw)"
                >
                  <VIcon icon="tabler-device-floppy" />
                </IconBtn>
              </template>
            </VTextField>
          </template>

          <template #item.balance="{ item }">
            <span style="font-family: monospace !important;">  {{ item.raw.balance }} {{ ReportModels.currency.symbol }}</span>
          </template>
          <!-- pagination -->
          <template #bottom>
            <VDivider />
            <div class="d-flex align-center justify-sm-space-between justify-center flex-wrap gap-3 pa-5 pt-3">
              <p class="text-sm text-disabled mb-0">
                <!-- {{ paginationMeta(options, totalRows) }} -->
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
import print from '@/plugins/print'
import { default as axios, default as axiosIns } from '@axios'
import { onBeforeMount, reactive } from 'vue'
import { VDataTableServer } from 'vuetify/labs/VDataTable'

const totalPage = ref(1)
const totalRows = ref(0)
const rows = ref([])
const Accounts = ref([])
let PageLink = []
let RawAccounts = []
const Currencies = ref(undefined)


const options = ref({
  page: 1,
  itemsPerPage: 50,
  sortBy: [],
  groupBy: [],
  search: undefined,
})

const resolveTransactionType = {
  'TILL-START_AMOUNT': 'د شروع بیلانس',
  'JOURNAL-PAYMENT-FROM-TILL-TO-SUPPLIER': 'دخل څخه خریدار ته رسید',
  'JOURNAL-PAYMENT-FROM-TILL-TO-EXPENSE': 'دخل څخه مصرف ته رسید',
  'JOURNAL-PAYMENT-FROM-TILL-TO-COMMISSIONER': 'دخل څخه کمیشنکار ته رسید',
  'JOURNAL-PAYMENT-FROM-TILL-TO-TILL': 'دخل څخه دخل ته رسید',
  'JOURNAL-PAYMENT-FROM-TILL-TO-CUSTOMER': 'دخل څخه مشتري ته رسید',
  'JOURNAL-PAYMENT-FROM-TILL-TO-CONSIGNEE': 'دخل څخه پارټي ته رسید',
  'JOURNAL-PAYMENT-FROM-TILL-TO-SHAREHOLDER': 'دخل څخه شریک ته رسید',
  'JOURNAL-PAYMENT-FROM-TILL-TO-EMPLOYEE': 'دخل څخه کارمند ته رسید',
  'JOURNAL-PAYMENT-FROM-TILL-TO-BANK': 'دخل څخه صرافي / بانک ته رسید',
  'JOURNAL-PAYMENT-FROM-TILL-TO-INCOME': 'دخل څخه عاید ته رسید',
  'JOURNAL-PAYMENT-FROM-TILL-TO-EXTRA': 'دخل څخه متفرقه ته رسید',
  'JOURNAL-PAYMENT-FROM-SUPPLIER-TO-TILL': 'د خریدار څخه دخل ته رسید',
  'JOURNAL-PAYMENT-FROM-TILL-TO-TILL': 'د دخل څخه دخل ته رسید',
  'JOURNAL-PAYMENT-FROM-BANK-TO-TILL': 'د بانک / صرافي څخه دخل ته رسید',
  'JOURNAL-PAYMENT-FROM-EXPENSE-TO-TILL': 'د مصرف څخه دخل ته رسید',
  'JOURNAL-PAYMENT-FROM-INCOME-TO-TILL': 'د عاید څخه دخل ته رسید',
  'JOURNAL-PAYMENT-FROM-EXTRA-TO-TILL': 'د متفرقه حساب څخه دخل ته رسید',
  'JOURNAL-PAYMENT-FROM-CUSTOMER-TO-TILL': 'د مشتري څخه دخل ته رسید',
  'JOURNAL-PAYMENT-FROM-COMMISSIONER-TO-TILL': 'د کمیشنکار څخه دخل ته رسید',
  'JOURNAL-PAYMENT-FROM-SHAREHOLDER-TO-TILL': 'د شریک څخه دخل ته رسید',
  'JOURNAL-PAYMENT-FROM-EMPLOYEE-TO-TILL': 'د کارمند څخه دخل ته رسید',
  'JOURNAL-PAYMENT-FROM-CONSIGNEE-TO-TILL': 'د پارتي څخه دخل ته رسید',
  'BANK-START_AMOUNT': 'د شروع بیلانس',
  'JOURNAL-PAYMENT-FROM-BANK-TO-SUPPLIER': 'بانک / صرافي څخه خریدار ته رسید',
  'JOURNAL-PAYMENT-FROM-BANK-TO-EXPENSE': 'بانک / صرافي څخه مصرف ته رسید',
  'JOURNAL-PAYMENT-FROM-BANK-TO-COMMISSIONER': 'بانک / صرافي څخه کمیشنکار ته رسید',
  'JOURNAL-PAYMENT-FROM-BANK-TO-TILL': 'بانک / صرافي څخه دخل ته رسید',
  'JOURNAL-PAYMENT-FROM-BANK-TO-CUSTOMER': 'بانک / صرافي څخه مشتري ته رسید',
  'JOURNAL-PAYMENT-FROM-BANK-TO-CONSIGNEE': 'بانک / صرافي څخه پارټي ته رسید',
  'JOURNAL-PAYMENT-FROM-BANK-TO-SHAREHOLDER': 'بانک / صرافي څخه شریک ته رسید',
  'JOURNAL-PAYMENT-FROM-BANK-TO-EMPLOYEE': 'بانک / صرافي څخه کارمند ته رسید',
  'JOURNAL-PAYMENT-FROM-BANK-TO-BANK': 'بانک / صرافي څخه صرافي / بانک ته رسید',
  'JOURNAL-PAYMENT-FROM-BANK-TO-INCOME': 'بانک / صرافي څخه عاید ته رسید',
  'JOURNAL-PAYMENT-FROM-BANK-TO-EXTRA': 'بانک / صرافي څخه متفرقه ته رسید',
  'JOURNAL-PAYMENT-FROM-SUPPLIER-TO-BANK': 'د خریدار څخه بانک / صرافي ته رسید',
  'JOURNAL-PAYMENT-FROM-BANK-TO-BANK': 'د بانک / صرافي څخه بانک / صرافي ته رسید',
  'JOURNAL-PAYMENT-FROM-TILL-TO-BANK': 'د دخل څخه بانک / صرافي ته رسید',
  'JOURNAL-PAYMENT-FROM-EXPENSE-TO-BANK': 'د مصرف څخه بانک / صرافي ته رسید',
  'JOURNAL-PAYMENT-FROM-INCOME-TO-BANK': 'د عاید څخه بانک / صرافي ته رسید',
  'JOURNAL-PAYMENT-FROM-EXTRA-TO-BANK': 'د متفرقه حساب څخه بانک / صرافي ته رسید',
  'JOURNAL-PAYMENT-FROM-CUSTOMER-TO-BANK': 'د مشتري څخه بانک / صرافي ته رسید',
  'JOURNAL-PAYMENT-FROM-COMMISSIONER-TO-BANK': 'د کمیشنکار څخه بانک / صرافي ته رسید',
  'JOURNAL-PAYMENT-FROM-SHAREHOLDER-TO-BANK': 'د شریک څخه بانک / صرافي ته رسید',
  'JOURNAL-PAYMENT-FROM-EMPLOYEE-TO-BANK': 'د کارمند څخه بانک / صرافي ته رسید',
  'JOURNAL-PAYMENT-FROM-CONSIGNEE-TO-BANK': 'د پارتي څخه بانک / صرافي ته رسید',
}


const editLedger = (value, field, raw) =>{
  const Config = { 
    _class: 'FianancialActions',
    _method_name: 'edit_ledger_fields',
    model: 'JournalEntry',
    id: raw.id,
    value,
    field,
  }

  raw.eloading = true

  axiosIns.post('/general/actions', Config)
    .then(Response=>{
      raw.is_remarks_edit = false
      onSearchFn()
    })
    .finally(()=> raw.eloading = false)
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
  type: '',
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
    title: 'تبادله',
    key: 'exchange',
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

const resolveTreasureType = (row, type = null) => {
  if( (type? type == 'credit': false) && row.credit_type.toLowerCase() == ReportModels.type)
  {
    return {
      balance: row.credit_type_balance,
      currency: row.credit_currency,
      amount: row.credit_type_amount,
      exchange_rate: row.exchange_rate,
      exchange_amount: row.exchange_amount,
      exchange_currency: row.debit_currency,
      is_exchange: row.credit_type_currency_id == row.debit_type_currency_id,
    }
  }
  else if( (type? type == 'debit': false) && row.debit_type.toLowerCase() == ReportModels.type){
    return {
      balance: row.debit_type_balance,
      currency: row.debit_currency,
      amount: row.debit_type_amount,
      exchange_rate: row.exchange_rate,
      exchange_amount: row.exchange_amount,
      exchange_currency: row.credit_currency,
      is_exchange: row.credit_type_currency_id == row.debit_type_currency_id,
    }
  }
}

const onSearchFn = () => {
  ReportModels.SearchLoading = true
  axios.get(`/general/resources/${
    btoa(encodeURIComponent(JSON.stringify({
      id: ReportModels.account,
      start_date: ReportModels.start_date,
      end_date: ReportModels.end_date,
      currency: ReportModels.currency.id,
      options: options.value,
      _class: 'AccountsReports',
      _method_name: `get_${ Object.hasOwnProperty.call(ReportModels.account, 'owner_name') ? 'bank': 'till' }_ledger_statements`,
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
    ReportModels.type = Object.hasOwnProperty.call(ReportModels.account, 'owner_name') ? 'bank' : 'till'
    ReportModels.AccountMenu = false
  }
  else{
    ReportModels.account = null
  }
}

const SearchAccountFn = val => {
  const needle = val.toLowerCase()

  console.log(Accounts.value)
  Accounts.value = RawAccounts.filter(v =>  v.name.toLowerCase().indexOf(needle) > -1  )
}

onBeforeMount(async () => {
  if(true)
  {
    axiosIns.get(`/general/resources/${
      btoa(JSON.stringify({
        _class: 'AccountsReports',
        _method_name: 'get_account_as_items_for_journal',
        _account: 'Tills',
      }))
    }`)
      .then(Response=>{
        Accounts.value = [ ...Accounts.value, ...Response.data.data ]
        RawAccounts = [ ...RawAccounts, ...Response.data.data ]
      })
  }
  if(true)
  {
    axiosIns.get(`/general/resources/${
      btoa(JSON.stringify({
        _class: 'AccountsReports',
        _method_name: 'get_account_as_items_for_journal',
        _account: 'Banks',
      }))
    }`)
      .then(Response=>{
        Accounts.value = [ ...Accounts.value, ...Response.data.data ]
        RawAccounts = [ ...RawAccounts, ...Response.data.data]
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
    name: ReportModels.account.name,
    header: function()
    {
      return `<tr>
                <th class="nazanin-bold">#</th>
                <th class="nazanin-bold">تاریخ</th>
                <th class="nazanin-bold">معاملي ډول</th>
                <th class="nazanin-bold">توضیحات</th>
                <th class="nazanin-bold">تبادله</th>
                <th class="nazanin-bold">رسیدګي</th>
                <th class="nazanin-bold">بردګي</th>
                <th class="nazanin-bold">بیلانس</th>
            </tr>`
    },
    body: function(){
      let _Rows = ''
      rows.value.forEach((row, index)=>{
        _Rows += '<tr>'
        _Rows += `<td class="nazanin-regular"> ${ index+1 } </td>`
        _Rows += `<td class="nazanin-regular"> ${ new Date(row.created_at).toDateString() } </td>`
        _Rows += `<td class="nazanin-regular"> ${ resolveTransactionType[row.transactionType] } </td>`
        _Rows += `<td class="nazanin-regular"> ${ row.remarks || '' } </td>`
        _Rows += `<td class="nazanin-regular"> ${ row.exchange_rate } (${ row.exchange_amount } ${ row.ex_currency?.symbol }) </td>`
        _Rows += `<td class="nazanin-regular"> ${ row.credit ? ((Number(row.credit).toFixed(2) || '0.00') +'  '+ row.currency.symbol):'' }</td>`
        _Rows += `<td class="nazanin-regular"> ${ row.debit ? ((Number(row.debit ).toFixed(2) || '0.00') +'  '+ row.currency.symbol):''  }</td>`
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
      return Number(ReportModels.account?.balancies.filter(b => b.currency_id == ReportModels.currency.id)[0]?.balance).toFixed(2)
    },
  })
}
</script>

<style lang="sass">
.v-label
 font-family: Figtree, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji" !important
</style>
