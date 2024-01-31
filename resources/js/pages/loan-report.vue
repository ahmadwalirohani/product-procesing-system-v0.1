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
              :model-value="Number(ReportData?.reduce((p,c)=> p + ( c.balancies.length? (c.balancies[0].balance < 0 ? c.balancies[0].balance * -1: c.balancies[0].balance ): 0 ) ,0)).toFixed(2)"
              :prefix="ReportModels.currency?.symbol"
            />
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
              <th>مبلغ</th>
            </tr>
          </thead>
          <tbody>
            <template
              v-for="(account,index) in ReportData"
              :key="index"
            >
              <tr v-if="account.balancies.length">
                <td>{{ index+1 }}</td>
                <td><VChip>{{ account.type }}</VChip></td>
                <td>{{ account.name }} {{ account.code }}</td>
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
import { onBeforeMount, reactive } from 'vue'

const ReportModels = reactive({
  currency: null,
  type: 'off_loan',
})

const Currencies = ref(undefined)
const ReportData = ref(undefined)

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
</script>
