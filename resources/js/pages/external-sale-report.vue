<template>
  <div>
    <VCard>
      <VCardText>
        <VRow>
          <VCol cols="3">
            <VAutocomplete
              v-model="ReportModels.consignee"
              variant="filled"
              label="پارټي / کونسایني"
              :items="Consignees"
              item-title="name"
              item-value="id"
              clearable=""
              return-object=""
            />
          </VCol>
          <!--
            <VCol cols="2">
            <VAutocomplete
            v-model="ReportModels.item"
            variant="filled"
            label="جنس"
            :items="Items"
            clearable=""
            item-value="id"
            item-title="name"
            return-object=""
            />
            </VCol> 
          -->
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
          <VCol cols="1">
            <VTextField
              v-model="ReportModels.bill_no"
              variant="filled"
              label="بیل نمبر"
              clearable=""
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
          <!-- <VCol>
            <VBtn
              :loading="ReportModels.Loading"
              color="secondary"
            >
              <VIcon icon="tabler-printer" />
            </VBtn>
          </VCol> -->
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
              <th>#</th>
              <th>No.</th>
              <th>پارټي / کونسایني</th>
              <th>بیل نمبر</th>
              <th>تاریخ</th>
              <th>جمله مبلغ</th>
              <th>تفصیل</th>
            </tr>
          </thead>
          <tbody>
            <template
              v-for="(sale,index) in ReportData"
              :key="index"
            >
              <tr>
                <td>
                  <IconBtn @click="sale.is_expand = !sale.is_expand">
                    <VIcon :icon="sale.is_expand ? 'tabler-circle-minus' : 'tabler-circle-plus'" />
                  </IconBtn>
                </td>
                <td>{{ index+1 }}</td>
                <td>{{ sale.consignee.name }} {{ sale.consignee.code }}</td>
                <td><VChip>{{ sale.bill_no }}</VChip></td>
                <td>{{ new Date(sale.created_at).toDateString() }}</td>
                <td><code>{{ sale.total_amount }} {{ sale.currency.symbol }}</code></td>
                <td>{{ sale.remarks }}</td>
              </tr>
              <tr
                v-show="sale.is_expand"
                style="background-color: rgb(255 196 118 / 29%) !important;"
              >
                <th>No.</th>
                <th>لاټ نوم</th>
                <th>لاټ کود</th>
                <th>جنس</th>
                <th>في پیک</th>
                <th>تعداد پیک</th>
                <th>قیمت</th>
                <th>جمله</th>
                <th>
                  ګټه
                </th>
              </tr>
              <template
                v-for="(item,i) in sale.details"
                :key="i"
              >
                <tr
                  v-show="sale.is_expand "
                  v-if="sale.id == item.sale_id"
                  style="background-color: rgb(255 146 0 / 7%) !important;"
                >
                  <td>{{ i+1 }}</td>
                  <td>{{ item.lot.lot_name }}</td>
                  <td>{{ item.lot.lot_code }}</td>
                  <td>{{ item.item.name }}</td>
                  <td>{{ item.lot.pick.capacity }} کیلو</td>
                  <td>{{ item.quantity }} پیک</td>
                  <td><code>{{ Number(item.price).toFixed(2) }} {{ sale.currency.symbol }}</code></td>
                  <td><code>{{ Number(item.price * item.quantity ).toFixed(2) }} {{ sale.currency.symbol }}</code></td>
                  <td colspan="2">
                    <code>{{ Number(item.profit).toFixed(2) }} {{ sale.currency.symbol }}</code>
                  </td>
                </tr>
              </template>
            </template>
          </tbody>
        </VTable>
      </VCardText>
    </VCard>
  </div>
</template>

<script setup>
import axiosIns from '@/plugins/axios'
import { onBeforeMount, reactive, ref } from 'vue'

const ReportModels = reactive({
  consignee: null,
  start_date: new Date().toISOString().split('T')[0],
  end_date: new Date().toISOString().split('T')[0],
  bill_no: null,
  item: null,
  currency: null,
  is_filter: false,
  Loading: false,
})

const ReportData = ref(undefined)
const Consignees = ref(undefined)
const Items = ref(undefined)
const Currencies = ref(undefined)


onBeforeMount(async() => {
  if(!ReportData.value)
  {
    LoadData()
  }

  if(!Consignees.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(JSON.stringify({
        _class: 'AccountsReports',
        _method_name: 'get_account_as_items',
        _account: 'Consignee',
      }))
    }`)
      .then(Response=>{
        Consignees.value = Response.data.data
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
  if(!Items.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(encodeURIComponent(JSON.stringify({
        _class: 'StockReports',
        _method_name: 'get_items_as_items',
      })))
    }`)
      .then(Response=>{
        Items.value = Response.data.data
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
        _method_name: 'get_external_sale_report',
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
</script>

<style lang="sass" scoped>
.code 
  color: #313131
</style>
