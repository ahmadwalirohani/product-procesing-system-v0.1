<template>
  <div>
    <VCard>
      <VCardText>
        <VRow>
          <VCol cols="3">
            <VAutocomplete
              v-model="ReportModels.code"
              variant="filled"
              label="مصرف / عاید کود"
              :items="Codes"
              item-title="name"
              item-value="id"
              clearable=""
              return-object=""
            />
          </VCol>
          <VCol cols="2">
            <VAutocomplete
              v-model="ReportModels.currency"
              variant="filled"
              label="اسعار"
              :items="Currencies"
              clearable=""
              item-title="name"
              item-value="id"
              return-object=""
            />
          </VCol>
          <VCol cols="2">
            <VTextField
              v-model="ReportModels.start_date"
              variant="filled"
              type="date"
              label="شروع نیټه"
            />
          </VCol>
          <VCol cols="2">
            <VTextField
              v-model="ReportModels.end_date"
              variant="filled"
              label="ختم نیټه"
              type="date"
            />
          </VCol>
          <VCol>
            <VBtn
              :loading="ReportModels.Loading"
              @click=" ReportModels.is_filter = true, LoadData()"
            >
              <VIcon icon="tabler-search" />
            </VBtn>
          </VCol>
          <VCol>
            <VBtn
              :loading="ReportModels.Loading"
              color="secondary"
              @click="PrintOutFn"
            >
              <VIcon icon="tabler-printer" />
            </VBtn>
          </VCol>
        </VRow>
      </VCardText>
      <VDivider />
      <VCardText>
        <VTable
          height="65vh"
          fixed-header
        >
          <thead>
            <tr>
              <th>No.</th>
              <th>تاریخ</th>
              <th>معاملي ډول</th>
              <th>مبلغ</th>
              <th>تفصیل</th>
            </tr>
          </thead>
          <tbody>
            <template
              v-for="(code,index) in ReportData"
              :key="index"
            >
              <tr>
                <td>{{ index+1 }}</td>
                <td>{{ new Date(code.created_at).toDateString() }}</td>
                <td><VChip>{{ resolveTransactionType[code.transactionType] }}</VChip></td>
                <td><code>{{ Number(code.credit || code.debit).toFixed(2) }} {{ code.currency.symbol }}</code></td>
                <td>{{ code.remarks }}</td>
              </tr>
            </template>
          </tbody>
        </VTable>
        <div>
          <span>جمله مبلغ :-</span>
          <code>
            {{
              Number(
                ReportData?.reduce((p, c) => p + Number(c.credit || c.debit ), 0)
              ).toFixed(2)
            }}</code>
          <br>
        </div>
      </VCardText>
    </VCard>
  </div>
</template>

<script setup>
import axiosIns from '@/plugins/axios'
import print from '@/plugins/print'
import { onBeforeMount, reactive, ref } from 'vue'

const ReportModels = reactive({
  code: null,
  start_date: new Date().toISOString().split('T')[0],
  end_date: new Date().toISOString().split('T')[0],
  item: null,
  currency: null,
  is_filter: false,
  Loading: false,
})

const resolveTransactionType = {
  'JOURNAL-PAYMENT-FROM-TILL-TO-EXPENSE': 'مصرف بردګي د دخل څخه',
  'JOURNAL-PAYMENT-FROM-BANK-TO-EXPENSE': 'مصرف بردګي د بانک څخه',
  'JOURNAL-PAYMENT-FROM-EXTRA-TO-EXPENSE': 'مصرف بردګي د متفرقه حساب څخه',
  'JOURNAL-PAYMENT-FROM-INCOME-TO-TILL': 'عاید رسید و دخل ته',
  'JOURNAL-PAYMENT-FROM-INCOME-TO-BANK': 'عاید رسید و بانک / صرافي  ته',
  'JOURNAL-PAYMENT-FROM-INCOME-TO-EXTRA': 'عاید رسید و متفرقه حساب ته',
}

const ReportData = ref(undefined)
const Codes = ref(undefined)
const Currencies = ref(undefined)


onBeforeMount(async() => {
  if(!ReportData.value)
  {
    LoadData()
  }

  if(!Codes.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(JSON.stringify({
        _class: 'SettingReport',
        _method_name: 'get_expense_income_as_items',
      }))
    }`)
      .then(Response=>{
        Codes.value = Response.data.data
      })
  }
  if(!Currencies.value)
  {
    axiosIns.get(`/general/resources/${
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
function LoadData()
{
  ReportModels.Loading = true
  axiosIns.get(`/general/resources/${
    btoa(encodeURIComponent(JSON.stringify(Object.assign({},
      {
        _class: 'StockReports',
        _method_name: 'get_expense_income_report',
      }, ReportModels))))
  }`)
    .then(Response=>{
      ReportData.value = Response.data.data
      ReportModels.Loading = false
    })
    .catch(Error=>{
      ReportModels.Loading = false
    })
}

const PrintOutFn = () => {
  print('/print/ledger_printout', {
    name: `کود : ${ ReportModels.code?.name }`,
    totals: new Intl.NumberFormat('en').format(Number(
      ReportData.value?.reduce((p, c) => p + Number(c.credit || c.debit ), 0),
    ).toFixed(2)) + ' '+ ReportModels.currency?.name,
    header: function(){
      return `<tr>
                <th class="nazanin-bold">#</th>
                <th class="nazanin-bold">تاریخ</th>
                <th class="nazanin-bold">معاملي ډول</th>
                <th class="nazanin-bold">توضیحات</th>
                <th class="nazanin-bold">مبلغ</th>
            </tr>`
    },
    body: function()
    {
      let _Rows = ''
      ReportData.value.forEach((row, index)=>{
        _Rows += '<tr>'
        _Rows += `<td> ${ index + 1 } </td>`
        _Rows += `<td> ${ new Date(row.created_at).toLocaleString() } </td>`
        _Rows += `<td> ${ resolveTransactionType[row.transactionType] } </td>`
        _Rows += `<td> ${ row.remarks } </td>`
        _Rows += `<td> ${ Number(row.creditType == 'expense' ?row.credit: row.debit).toFixed(2) } ${ row.currency.symbol } </td>`
        _Rows += '</tr>'
      })
      
      return _Rows
    },
  })
}
</script>

<style lang="sass" scoped>
.code 
  color: #313131
</style>
