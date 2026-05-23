<template>
  <div>
    <VSnackbar
      v-model="ReportModels.ShowSuccessMsg"
      :timeout="2000"
      location="top"
      color="success"
    >
      عملیه په بریا سره اجرا سول
    </VSnackbar>
    <VSnackbar
      v-model="ReportModels.ShowErrorMsg"
      :timeout="2000"
      location="top"
      color="primary"
    >
      {{ ReportModels.ErrorMsg }}
    </VSnackbar>
    <VRow>
      <VCol cols="4">
        <VCard>
          <VCardTitle>روزنامچه رسول</VCardTitle>
          <VCardText class="pa-5">
            <VRow>
              <VCol cols="6">
                <VSelect
                  v-model="JournalEntryModel.credit_type"
                  :items="CreditDebitTypes.filter(t => ( ['Suppliers','Commissioners','Customers','ShareHolders','Employees','Consignees'].some(a => a == JournalEntryModel.debit_type?.value) ? (t.value == 'Tills' || t.value == 'Banks' || t.value == 'Extra' ) : t.value != 'Incomes' ))"
                  label="رسیدګي ډول"
                  chips
                  closable-chips
                  item-title="label"
                  item-value="value"
                  color="success"
                  base-color="success"
                  loading="true"
                  :error="JournalEntryModel.Validation.credit_type"
                  return-object=""
                  @update:model-value="LoadAccounts($event,'credit')"
                >
                  <template #chip="{ props, item }">
                    <VChip
                      v-bind="props"
                      color="success"
                      :text="item.raw.label"
                    />
                  </template>
                  <template #loader>
                    <VProgressLinear
                      :active="ReportModels.creditLoading"
                      :model-value="progress"
                      color="success"
                      absolute
                      height="7"
                      indeterminate
                    />
                  </template>
                </VSelect>
              </VCol>
              <VCol cols="6">
                <VSelect
                  v-model="JournalEntryModel.debit_type"
                  :items="CreditDebitTypes.filter(t => ( ['Suppliers','Commissioners','Customers','ShareHolders','Employees','Consignees'].some(a => a == JournalEntryModel.credit_type?.value) ? (t.value == 'Tills' || t.value == 'Banks' || t.value =='Extra') : t.value != 'Expenses' ))"
                  label="بردګي ډول"
                  chips
                  loading="true"
                  return-object=""
                  item-title="label"
                  :error="JournalEntryModel.Validation.debit_type"
                  item-value="value"
                  closable-chips
                  color="primary"
                  @update:model-value="LoadAccounts($event,'debit')"
                >
                  <template #loader>
                    <VProgressLinear
                      :active="ReportModels.debitLoading"
                      :model-value="progress"
                      color="primary"
                      absolute
                      height="7"
                      indeterminate
                    />
                  </template>
                </VSelect>
              </VCol>
              <VCol cols="12">
                <VTextField
                  v-model="ReportModels.search"
                  label="د بیل پلټنه"
                />
              </VCol>
              <VCol cols="12">
                <VList
                  v-model:selected="selectedBill"
                  lines="three"
                  select-strategy="multiple-leaf"
                  max-height="350"
                  min-height="400"
                >
                  <VListSubheader>اجرا سوي بیلونه</VListSubheader>
                  <VListItem
                    v-for="(account,index) in AccountDetails.filter(a => a.bill_no.toString().toLowerCase().indexOf(ReportModels.search.toLowerCase()) > -1)"
                    :key="index"
                    :value="account.id"
                    :disabled="account.remaining_amount == 0"
                  >
                    <template #prepend="{ isActive }">
                      <VListItemAction start>
                        <VCheckboxBtn :model-value="isActive" />
                      </VListItemAction>
                    </template>
                    <VListItemTitle>بیل نمبر :   {{ account.bill_no }} </VListItemTitle>
                    <VListItemSubtitle> جمله مبلغ : {{ account.total_amount }} {{ account.currency.symbol }}  &nbsp;&nbsp; باقي مبلغ:- {{ account.remaining_amount }} {{ account.currency.symbol }} </VListItemSubtitle>
                  </VListItem>
                </VList>

                <VBtn
                  color="default"
                  class="mt-2"
                  @click="onClearBills"
                >
                  تصفیه کول
                </VBtn>
              </VCol>
            </VRow>
          </VCardText>
        </VCard>
      </VCol>
      <VCol>
        <VCard>
          <VCardText>
            <VRow>
              <VCol cols="4">
                <VAutocomplete
                  v-model="JournalEntryModel.credit_account"
                  :items="CreditAccounts"
                  item-title="name"
                  item-value="id"
                  :error="JournalEntryModel.Validation.credit_account"
                  clearable=""
                  return-object=""
                  :label="'د '+ (JournalEntryModel.credit_type?.label || 'اکاونټ' )+' انتخاب'"
                  @update:model-value="GetBalanceOfAccountFn($event,'credit')"
                />
              </VCol>
              <VCol cols="2">
                <VBtn
                  color="success"
                  variant="outlined"
                  block
                  @click="ChangeCurrencyFn('credit')"
                >
                  {{ JournalEntryModel.credit_currency?.label }}
                </VBtn>
              </VCol>
              <VCol cols="4">
                <VAutocomplete
                  v-model="JournalEntryModel.debit_account"
                  :items="DebitAccounts"
                  item-title="name"
                  return-object=""
                  item-value="id"
                  :error="JournalEntryModel.Validation.debit_account"
                  clearable=""
                  :label="'د '+ (JournalEntryModel.debit_type?.label || 'اکاونټ' )+' انتخاب'"
                  @update:model-value="GetBalanceOfAccountFn($event,'debit')"
                />
              </VCol>
              <VCol cols="2">
                <VBtn
                  color="primary"
                  variant="outlined"
                  block
                  @click="ChangeCurrencyFn('debit')"
                >
                  {{ JournalEntryModel.debit_currency?.label }}
                </VBtn>
              </VCol>
              <VCol cols="4">
                <VTextField
                  v-model="JournalEntryModel.amount"
                  label="رسید مبلغ"
                  :error="JournalEntryModel.Validation.amount"
                  @update:model-value="CalcBalanceAmount(0,$event,0,JournalEntryModel.exchange_rate,JournalEntryModel.exchange_type)"
                />
              </VCol>
              <VCol cols="3">
                <VTextField
                  v-model="JournalEntryModel.exchange_rate"
                  label="نرخ"
                  :error="JournalEntryModel.Validation.exchange_rate"
                  :disabled="JournalEntryModel.debit_currency?.currency_id == JournalEntryModel.credit_currency?.currency_id"
                  @update:model-value="CalcBalanceAmount(0,JournalEntryModel.amount,0,$event,JournalEntryModel.exchange_type)"
                />
              </VCol>
              <VCol cols="2">
                <VSwitch
                  v-model="JournalEntryModel.exchange_type"
                  :label="JournalEntryModel.exchange_type?'ضرب' : 'تقسیم'"
                  :true-value="1"
                  :false-value="0"
                  :disabled="JournalEntryModel.debit_currency?.currency_id == JournalEntryModel.credit_currency?.currency_id"
                  @update:model-value="CalcBalanceAmount(0,JournalEntryModel.amount,0,JournalEntryModel.exchange_rate,$event)"
                />
              </VCol>
              <VCol cols="3">
                <VTextField
                  v-model="JournalEntryModel.exchanged_amount"
                  label="متبادل په"
                  :error="JournalEntryModel.Validation.exchanged_amount"
                  :disabled="JournalEntryModel.debit_currency?.currency_id == JournalEntryModel.credit_currency?.currency_id"
                  readonly
                />
              </VCol>
              <VCol cols="4">
                <VTextarea
                  v-model="JournalEntryModel.remarks"
                  label="توضیحات"
                />
              </VCol>
              <VCol cols="8">
                <li class="mt-3">
                  <b>{{ JournalEntryModel.credit_type?.label || 'اکاونټ ' }} زوړ بیلانس :</b>  <b> {{ Number(JournalEntryModel.Balancies.credit_old_balance).toFixed(2) }} {{ JournalEntryModel.credit_currency?.symbol }} </b> &nbsp;&nbsp; <small> ( {{ wordifyfa(JournalEntryModel.Balancies.credit_old_balance) }} ) </small>
                </li>
                <li class="mt-3">
                  <b>{{ JournalEntryModel.credit_type?.label || 'اکاونټ ' }} نوی بیلانس :</b> <b> {{ Number(JournalEntryModel.Balancies.credit_new_balance).toFixed(2) }} {{ JournalEntryModel.credit_currency?.symbol }} </b> &nbsp;&nbsp; <small> ( {{ wordifyfa(JournalEntryModel.Balancies.credit_new_balance) }} ) </small>
                </li>
                <li class="mt-3">
                  <b>{{ JournalEntryModel.debit_type?.label || 'اکاونټ ' }} زوړ بیلانس :</b> <b> {{ Number(JournalEntryModel.Balancies.debit_old_balance).toFixed(2) }} {{ JournalEntryModel.debit_currency?.symbol }} </b> &nbsp;&nbsp; <small> ( {{ wordifyfa(JournalEntryModel.Balancies.debit_old_balance) }} ) </small>
                </li>
                <li class="mt-3">
                  <b>{{ JournalEntryModel.debit_type?.label || 'اکاونټ ' }} نوی بیلانس :</b> <b> {{ Number(JournalEntryModel.Balancies.debit_new_balance).toFixed(2) }} {{ JournalEntryModel.debit_currency?.symbol }} </b> &nbsp;&nbsp; <small> ( {{ wordifyfa(JournalEntryModel.Balancies.debit_new_balance) }} ) </small>
                </li>
              </VCol>
              <VCol cols="4">
                <VCheckbox
                  v-model="JournalEntryModel.is_print"
                  label="پرینټ کول"
                />
                <VTextField
                  v-model="JournalEntryModel.date"
                  label="تاریخ"
                  type="date"
                  class="mt-5 mb-5"
                />
                <VBtn
                  block
                  :loading="JournalEntryModel.StoreLoading"
                  @click="onSubmit"
                >
                  ثبت
                </VBtn>
                <VBtn
                  block
                  class="mt-5"
                  color="secondary"
                >
                  <VIcon icon="tabler-refresh" />
                </VBtn>
              </VCol>
            </VRow>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>
  </div>
</template>

<script setup>
import axiosIns from '@/plugins/axios'
import print from '@/plugins/print'
import { wordifyfa } from '@/plugins/wordifyfa'

const value = ref('')
const selectedBill = ref([])

const progress = computed(() => {
  return Math.min(100, value.value.length * 10)
})

let AccountCollection  =  {
  Suppliers: [],
  Tills: [],
  Banks: [],
  Customers: [],
  Consignees: [],
  Commissioners: [],
  ShareHolders: [],
  Expenses: [],
  Employees: [],
  Incomes: [],
  Extra: [
    {
      id: 0,
      name: 'متفرقه',
    },
  ],
}
const Currencies = ref(undefined)
const CreditAccounts = ref([])
const DebitAccounts = ref([])
const AccountDetails = ref([])

const CreditDebitTypes = ref([
  {
    label: 'خریدار',
    value: 'Suppliers',
    is_enable: true,
    key: 'supplier',
  },
  {
    label: 'مشتري',
    value: 'Customers',
    is_enable: true,
    key: 'customer',
  },
  {
    label: 'دخل',
    value: 'Tills',
    key: 'till',
    is_enable: true,
  },
  {
    label: 'بانک / صرافي',
    value: 'Banks',
    is_enable: true,
    key: 'bank',

  },
  {
    label: 'کمیشنګار',
    value: 'Commissioners',
    is_enable: true,
    key: 'commissioner',

  },
  {
    label: 'کارمند',
    value: 'Employees',
    is_enable: true,
    key: 'employee',
  },
  {
    label: 'شریک',
    value: 'ShareHolders',
    is_enable: true,
    key: 'share_holder',
  },
  {
    label: 'مصرف',
    value: 'Expenses',
    is_enable: true,
    key: 'expense',
  },
  {
    label: 'عاید',
    value: 'Incomes',
    is_enable: true,
    key: 'income',

  },
  {
    label: 'متفرقه حساب',
    value: 'Extra',
    key: 'extra',
    is_enable: true,
  },
])

const ReportModels = reactive({
  creditLoading: false,
  debitLoading: false,
  ErrorMsg: '',
  ShowErrorMsg: false,
  ShowSuccessMsg: false,
  search: '',
})

const JournalEntryModel = reactive({
  credit_type: null,
  debit_type: null,
  exchange_type: 1,
  credit_currency: null,
  debit_currency: null,
  credit_account: null,
  debit_account: null,
  amount: null,
  exchanged_amount: null,
  exchange_rate: null,
  bill_no: null,
  Balancies: {
    credit_old_balance: 0,
    credit_new_balance: 0,
    debit_old_balance: 0,
    debit_new_balance: 0,
  },
  StoreLoading: false,
  remarks: false,
  is_print: false,
  date: new Date().toISOString().split('T')[0],
  ClearForm: function()
  {
    this.exchange_type = 1
    this.date =new Date().toISOString().split('T')[0]
    this.bill_no = null
    this.credit_currency = Currencies.value.filter( c => c.is_default == 1 )[0]
    this.debit_currency = Currencies.value.filter( c => c.is_default == 1 )[0]
    this.exchange_rate = Number((this.credit_currency.amount / this.credit_currency.rate) / (this.debit_currency.amount / this.debit_currency.rate) ).toFixed(3)
    this.credit_account = null
    this.debit_account = null
    this.amount = null
    this.exchanged_amount = null
    this.Balancies = {
      credit_old_balance: 0,
      credit_new_balance: 0,
      debit_old_balance: 0,
      debit_new_balance: 0,
    }
    this.StoreLoading = false
    this.remarks = false
    this.is_print = false
    AccountDetails.value  = []
    selectedBill.value = []
  },
  Validation: {
    credit_type: false,
    debit_type: false,
    amount: false,
    exchange_rate: false,
    exchanged_amount: false,
    credit_account: false,
    debit_account: false,
  },
})

const LoadAccounts = (account, type) => {
  JournalEntryModel.credit_account = null
  JournalEntryModel.debit_account = null
  if(!AccountCollection[account.value].length)
  {
    ReportModels[type+'Loading'] = true
    axiosIns.get(`/general/resources/${
      btoa(JSON.stringify({
        _class: 'AccountsReports',
        _method_name: 'get_account_as_items_for_journal',
        _account: account.value,
      }))
    }`)
      .then(Response=>{
        ReportModels[type+'Loading'] = false
        AccountCollection[account.value] = Response.data.data
        if(type == 'credit') CreditAccounts.value = AccountCollection[account.value] 
        else DebitAccounts.value = AccountCollection[account.value]
      })
  }
  else{
    if(type == 'credit') CreditAccounts.value = AccountCollection[account.value] 
    else DebitAccounts.value = AccountCollection[account.value]
  }
}

const ChangeCurrencyFn = type => {
  let index = Currencies.value.findIndex(c => c.currency_id == JournalEntryModel[type+'_currency'].currency_id )
  if(index ==  (Currencies.value.length -1)) index = -1
  JournalEntryModel[type+'_currency'] = Currencies.value[index+1]
  GetBalanceOfAccountFn(JournalEntryModel.credit_account, 'credit')
  GetBalanceOfAccountFn(JournalEntryModel.debit_account, 'debit')
  JournalEntryModel.exchange_rate = Number((JournalEntryModel.credit_currency.amount / JournalEntryModel.credit_currency.rate) / (JournalEntryModel.debit_currency.amount / JournalEntryModel.debit_currency.rate) ).toFixed(3)
}

const GetBalanceOfAccountFn = (account, type) => {
  JournalEntryModel.Balancies[type+'_new_balance'] = account?.balancies?.filter(b => b.currency_id == JournalEntryModel[type+'_currency'].currency_id )[0]?.balance || 0
  JournalEntryModel.Balancies[type+'_old_balance'] = account?.balancies?.filter(b => b.currency_id == JournalEntryModel[type+'_currency'].currency_id )[0]?.balance || 0

  if((type == 'credit'  && JournalEntryModel.credit_type.value == 'Suppliers')|| (type == 'debit' && JournalEntryModel.debit_type.value == 'Customers'))
  {
    axiosIns.get(`/general/resources/${
      btoa(encodeURIComponent(JSON.stringify({
        _class: 'StockReports',
        _method_name: 'get_account_purchases_or_sales',
        type: JournalEntryModel[type + '_type'],
        account: JournalEntryModel[type + '_account'],
      })))
    }`)
      .then(Response=>{
        AccountDetails.value = Response.data.data
      })
  }
 
}

const CalcBalanceAmount = (balancies, amount, ex_amount, rate, type) =>
{
  JournalEntryModel.exchanged_amount = (
    type
      ? Number(Number(amount) * Number(rate)).toFixed(2)
      : Number(Number(amount) / Number(rate)).toFixed(2)
  )
  let isDebitAccount = ( JournalEntryModel.credit_type.value == 'Employees' || JournalEntryModel.credit_type.value == 'Suppliers' || JournalEntryModel.credit_type.value == 'Consignees' || JournalEntryModel.credit_type.value == 'Commissioners' || JournalEntryModel.credit_type.value == 'ShareHolders')
  JournalEntryModel.Balancies.credit_new_balance = isDebitAccount
    ? Number(JournalEntryModel.Balancies.credit_old_balance) - Number(JournalEntryModel.exchanged_amount)
    : Number(JournalEntryModel.Balancies.credit_old_balance) + Number(JournalEntryModel.exchanged_amount)
  let isCreditAccount = ( JournalEntryModel.debit_type.value == 'Employees' || JournalEntryModel.debit_type.value == 'Suppliers' || JournalEntryModel.debit_type.value == 'Consignees' || JournalEntryModel.debit_type.value == 'Commissioners' || JournalEntryModel.debit_type.value == 'ShareHolders' )
  JournalEntryModel.Balancies.debit_new_balance = isCreditAccount
    ? Number(JournalEntryModel.Balancies.debit_old_balance) + Number(JournalEntryModel.amount)
    : Number(JournalEntryModel.Balancies.debit_old_balance) - Number(JournalEntryModel.amount)
}

const onSubmit = () => {
  if(!JournalEntryModel.credit_type){ JournalEntryModel.Validation.credit_type = true } else { JournalEntryModel.Validation.credit_type = false }
  if(!JournalEntryModel.debit_type){ JournalEntryModel.Validation.debit_type = true } else { JournalEntryModel.Validation.debit_type = false }
  if(!JournalEntryModel.credit_account){ JournalEntryModel.Validation.credit_account = true } else { JournalEntryModel.Validation.credit_account = false }
  if(!JournalEntryModel.debit_account){ JournalEntryModel.Validation.debit_account = true } else { JournalEntryModel.Validation.debit_account = false }
  if(!JournalEntryModel.amount || JournalEntryModel.amount == 0){ JournalEntryModel.Validation.amount = true } else { JournalEntryModel.Validation.amount= false}
  if((JournalEntryModel.credit_currency.currency_id ==  JournalEntryModel.debit_currency.currency_id) && !JournalEntryModel.exchange_rate){ JournalEntryModel.Validation.exchange_rate = true } else { JournalEntryModel.Validation.exchange_rate = false}
  if((JournalEntryModel.credit_currency.currency_id ==  JournalEntryModel.debit_currency.currency_id) && !JournalEntryModel.exchanged_amount){ JournalEntryModel.Validation.exchanged_amount = true } else { JournalEntryModel.Validation.exchanged_amount = false }
  if(!JournalEntryModel.Validation.amount&&!JournalEntryModel.Validation.credit_account&&!JournalEntryModel.Validation.credit_type&&!JournalEntryModel.Validation.debit_account&&! JournalEntryModel.Validation.debit_type && !JournalEntryModel.Validation.exchange_rate && !JournalEntryModel.Validation.exchanged_amount)
  {
    JournalEntryModel.StoreLoading = true

    JournalEntryModel.bill_no = selectedBill.value.length? selectedBill.value[0] : null

    const Config = {
      _class: 'FianancialActions',
      _validation_class: 'CreateJournalEntryRequest',
      _method_name: 'create_journal_entry',
    }
    
    axiosIns.post('/general/actions', Object.assign({}, Config, JournalEntryModel))
      .then(Response=>{
        JournalEntryModel.StoreLoading = false
        ReportModels.ShowSuccessMsg = true
        if(JournalEntryModel.is_print){
          PrintOut()
        }
        JournalEntryModel.ClearForm()
      })
      .catch(Error=>{
        JournalEntryModel.StoreLoading=  false
        ReportModels.ErrorMsg = Error.response.data.message
        ReportModels.ShowErrorMsg = true
      })
  }
}


onBeforeMount(async () => {
  if(!Currencies.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(encodeURIComponent(JSON.stringify({
        _class: 'SettingReport',
        _method_name: 'get_currency_rates',
      })))
    }`)
      .then(Response=>{
        Currencies.value = Response.data.filter(c => c.status == 1)
        JournalEntryModel.credit_currency = Currencies.value.filter( c => c.is_default == 1 )[0]
        JournalEntryModel.debit_currency = Currencies.value.filter( c => c.is_default == 1 )[0]
        JournalEntryModel.exchange_rate = Number((JournalEntryModel.credit_currency.amount / JournalEntryModel.credit_currency.rate) / (JournalEntryModel.debit_currency.amount / JournalEntryModel.debit_currency.rate) ).toFixed(3)
      })
  }
})

const PrintOut = ()=>{
  print('/print/payment_printout', {
    payer_name: JournalEntryModel.credit_account.name,
    amount: Number(JournalEntryModel.exchanged_amount).toFixed(2) + '  '+ JournalEntryModel.debit_currency.label,
    words_of_number: wordifyfa(JournalEntryModel.exchanged_amount),
    date: new Date().toDateString(),
    remarks: JournalEntryModel.remarks,
    bank_name: JournalEntryModel.debit_account.name,
  })
}

const onClearBills = () => {
  if(selectedBill.value.length)
  {
    const Config = {
      _class: 'StockActions',
      _method_name: 'discharge_purchase_bills',
    }

    axiosIns.post('/general/actions', Object.assign({}, Config, {
      bills: selectedBill.value,
    }))
      .then(Response=>{
        JournalEntryModel.StoreLoading = false
        ReportModels.ShowSuccessMsg = true

        JournalEntryModel.ClearForm()
      })
      .catch(Error=>{
        JournalEntryModel.StoreLoading=  false
        ReportModels.ErrorMsg = Error.response.data.message
        ReportModels.ShowErrorMsg = true
      })
  }
}
</script>
