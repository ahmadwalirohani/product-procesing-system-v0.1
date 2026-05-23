<template>
  <div>
    <VCard>
      <VCardText>
        <VRow>
          <VCol cols="2">
            <VSelect
              v-model="ReportModels.currency"
              :items="Currencies"
              item-title="name"
              item-value="id"
              return-object
              label="اسعار"
              @update:model-value="LoadData($event)"
            />
          </VCol>
          <VCol cols="2">
            <VBtn
              block
              :color="ReportModels.type == 'on_loan'? 'primary' : 'dark'"
              @click="ToggleType('on_loan')"
            >
              پر موږ
            </VBtn>
          </VCol>
          <VCol cols="2">
            <VBtn
              block
              :color="ReportModels.type == 'off_loan'? 'primary' : 'dark'"
              @click="ToggleType('off_loan')"
            >
              پر نورو
            </VBtn>
          </VCol>
          <VCol cols="2">
            <AppTextField
              readonly
              :model-value="Number(ReportData?.reduce((p,c)=> p + ( c.balancies.length? +(c.balancies[0].balance < 0 ? c.balancies[0].balance * -1 : c.balancies[0].balance ) : 0 ) ,0)).toFixed(2)"
              :prefix="ReportModels.currency?.symbol"
            />
          </VCol>

          <VCol cols="2">
            <VTextField
              v-model="ReportModels.filter"
              append-icon="mdi-magnify"
              label="Search"
              single-line
              hide-details
            />
          </VCol>
          <VCol>
            <VBtn
              color="secondary"
              @click="PrintReportFn"
            >
              <VIcon icon="tabler-printer" />
            </VBtn>
          </VCol>
        </VRow>
      </VCardText>
      <VDivider />
      <VCardText>
        <VTable
          height="55vh"
          fixed-header
        >
          <thead>
            <tr>
              <th>No.</th>
              <th>ډول</th>
              <th>نوم / کود</th>
              <th>ادرس</th>

              <th>مبلغ</th>
            </tr>
          </thead>
          <tbody>
            <template
              v-for="(account,index) in ReportData?.filter(a => (ReportModels.filter ? a.type.toLowerCase().indexOf(ReportModels.filter?.toLowerCase()) > -1 || a.address.toLowerCase().indexOf(ReportModels.filter?.toLowerCase()) > -1 : true) )"
              :key="index"
            >
              <tr v-if="account.balancies.length">
                <td>{{ index+1 }}</td>
                <td><VChip>{{ account.type }}</VChip></td>
                <td>{{ account.name }} {{ account.code }}</td>
                <td>{{ account.address }}</td>
                <td>
                  <VChip
                    :color="ReportModels.type == 'on_loan'?'primary':'success'"
                    style="font-family: monospace !important;font-size:larger !important"
                  >
                    {{ Number(account.balancies[0].balance ).toFixed(2) }} {{ ReportModels.currency.symbol }}
                  </VChip>
                </td>
              </tr>
            </template>
          </tbody>
        </VTable>
      </VCardText>
    </VCard>
  </div>
</template>

<script setup>
import axiosIns from '@/plugins/axios'
import print from '@/plugins/print'
import { onBeforeMount, reactive } from 'vue'

const ReportModels = reactive({
  currency: null,
  filter: '',
  type: 'off_loan',

})

const Currencies = ref(undefined)
const ReportData = ref([])

const ToggleType = type => {
  ReportModels.type = type
  
  return LoadData()
}

onBeforeMount(async () => {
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
        ReportModels.currency = Response.data.data.filter( c =>  c.is_default == 1)[0]
        LoadData()
      })
  }
})

const LoadData = (currency = null) =>{
  axiosIns.get(`/general/resources/${
    btoa(encodeURIComponent(JSON.stringify(Object.assign({}, {
      _class: 'AccountsReports',
      _method_name: `get_${ReportModels.type}_report`,
      currency: ( currency || ReportModels.currency),
    }))))
  }`)
    .then(Response=>{
      ReportData.value = Response.data.data
    })
}

const PrintReportFn = () => {
  print('/print/report_printout', {
    title: 'پوروړو لیست',
    header: function(){
      let Rows = '<tr>'

      Rows += '<th>#</th>'
      Rows += '<th>نوم</th>'
      Rows += '<th>مبایل شمیره</th>'
      Rows += '<th>ادرس</th>'
      Rows += '<th>پاته مبلغ</th>'
      Rows += '<th>ده اجرأ مبلغ</th>'
      Rows += '<th>پارچه شمیره</th>'
      Rows += '<th>اجرأ</th>'

      return Rows +'</tr>'
    },
    data: function(){
      let Rows = ''
      ReportData.value.forEach((account, i)=>{
        if(account.balancies.length){
          Rows += '<tr>'
          Rows+=`<td> ${ i+1 } </td>`
          Rows+=`<td> ${ account.name } ${ account.code }  </td>`
          Rows+=`<td>${ account.phone }</td>`
          Rows+=`<td>${ account.address }</td>`
          Rows+=`<td> ${ Number(account.balancies[0]?.balance || 0 ).toFixed(2)  } ${ ReportModels.currency.symbol } </td>`
          Rows+=`<td></td>`
          Rows+=`<td></td>`
          Rows+=`<td></td>`
          Rows += '</tr>'
        }
      })
      
      return Rows
    },
    info: function(){
      let RawHtml = ''
      RawHtml += `<div><li><span class="i-title">تاریخ</span> :-<span class="i-value" > ${ new Date().toLocaleString() } </span></li><li><span class="i-title">بانک / صرافي</span> :-<span class="i-value" > </span></li></div>`
      RawHtml += `<div><li><span class="i-title">جمله مبلغ</span> :-<span class="i-value" > ${ ReportData.value.reduce((p, c) => p + Number(c.balancies[0]?.balance || 0), 0) }  ${ ReportModels.currency.symbol } </span></li><li><span class="i-title">نوم</span> :-<span class="i-value" > </span></li></div>`
      RawHtml += `<div><li><span class="i-title">تصویب کوونکی</span> :-<span class="i-value" > </span></li><li><span class="i-title">لاسلیک</span> :-<span class="i-value" > </span></li></div>`

      return RawHtml
    },
  })
}
</script>
