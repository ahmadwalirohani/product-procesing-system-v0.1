<template>
  <div>
    <VCard>
      <VCardText>
        <VRow>
          <VCol cols="3">
            <VAutocomplete
              v-model="ReportModels.supplier"
              variant="filled"
              label="خریدار"
              :items="Suppliers"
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
          <!--
            <VCol>
            <VBtn
            :loading="ReportModels.Loading"
            color="secondary"
            >
            <VIcon icon="tabler-printer" />
            </VBtn>
            </VCol> 
          -->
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
              <th>خریدار</th>
              <th>بیل نمبر</th>
              <th>تاریخ</th>
              <th>جمله مبلغ</th>
              <th>مصارف مبلغ</th>
              <th>تفصیل</th>
            </tr>
          </thead>
          <tbody>
            <template
              v-for="(purchase,index) in ReportData"
              :key="index"
            >
              <tr :style="{ backgroundColor: ` ${purchase.is_holded ? 'rgb(245 201 179 / 47%)' : 'inherit'} ` }">
                <td>
                  <IconBtn @click="purchase.is_expand = !purchase.is_expand">
                    <VIcon :icon="purchase.is_expand ? 'tabler-circle-minus' : 'tabler-circle-plus'" />
                  </IconBtn>
                  <IconBtn
                    :disabled="purchase.is_holded"
                    @click="PrintBillFn(purchase)"
                  >
                    <VIcon icon="tabler-printer" />
                  </IconBtn>
                </td>
                <td>{{ index+1 }}</td>
                <td>{{ purchase.supplier.name }} {{ purchase.supplier.code }}</td>
                <td><VChip>{{ purchase.bill_no }}</VChip></td>
                <td>{{ new Date(purchase.created_at).toDateString() }}</td>
                <td><code>{{ purchase.total_amount }} {{ purchase.currency.symbol }}</code></td>
                <td><code>{{ purchase.expense_amount }} {{ purchase.currency.symbol }}</code></td>
                <td>{{ purchase.remarks }}</td>
              </tr>
              <tr
                v-show="purchase.is_expand"
                style="background-color: rgb(255 196 118 / 29%) !important;"
              >
                <th>No.</th>
                <th>جنس</th>
                <th>تعداد / وزن</th>
                <th>قیمت</th>
                <th>جمله</th>
                <th colspan="2">
                  تفصیل
                </th>
              </tr>
              <template
                v-for="(item,i) in purchase.details"
                :key="i"
              >
                <tr
                  v-show="purchase.is_expand "
                  v-if="purchase.id == item.purchase_id"
                  style="background-color: rgb(255 146 0 / 7%) !important;"
                >
                  <td>{{ i+1 }}</td>
                  <td>{{ item.item.name }}</td>
                  <td>{{ item.quantity }} {{ item.unit.name }}</td>
                  <td><code>{{ Number(item.price).toFixed(2) }} {{ purchase.currency.symbol }}</code></td>
                  <td><code>{{ Number(item.price * item.quantity ).toFixed(2) }} {{ purchase.currency.symbol }}</code></td>
                  <td colspan="2">
                    {{ item.remarks }}
                  </td>
                </tr>
              </template>
            </template>
          </tbody>
        </VTable>

        <div>
          <span>جمله مبلغ :-</span>
          <code>
            {{
              Number(
                ReportData?.reduce((p, c) => p + c.total_amount, 0)
              ).toFixed(2)
            }}</code>
          <br>
          <span>جمله جنس :-</span>
          <code>
            {{
              Number(
                ReportData?.reduce(
                  (p, c) => p + c.details.reduce((p1, c1) => p1 + +(c1.quantity), 0),
                  0
                )
              ).toFixed(2)
            }}</code>
          <br>
          <span>جمله مصارف :-</span>
          <code>
            {{
              Number(
                ReportData?.reduce(
                  (p, c) => p + Number(c.expense_amount),
                  0
                )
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

const ReportModels = reactive({
  supplier: null,
  start_date: new Date().toISOString().split('T')[0],
  end_date: new Date().toISOString().split('T')[0],
  bill_no: null,
  item: null,
  currency: null,
  is_filter: false,
  Loading: false,
})

const ReportData = ref(undefined)
const Suppliers = ref(undefined)
const Items = ref(undefined)
const Currencies = ref(undefined)


onBeforeMount(async() => {
  if(!ReportData.value)
  {
    LoadData()
  }

  if(!Suppliers.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(JSON.stringify({
        _class: 'AccountsReports',
        _method_name: 'get_account_as_items',
        _account: 'Supplier',
      }))
    }`)
      .then(Response=>{
        Suppliers.value = Response.data.data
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
        _method_name: 'get_purchase_report',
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

const PrintBillFn = PurchaseModel => {
  print('/print/purchase_bill_format/'+PurchaseModel.bill_no, {
    Body: function()
    {
      let rows = ''
      PurchaseModel.details.forEach((item, index)=>{
        rows+='<tr>'
        rows+=`<td class='nazanin-bold'> ${ item.item.name } </td>`
        rows+=`<td class='nazanin-bold'> ${ item.remarks  || '' } </td>`
        rows+=`<td class='nazanin-bold'> ${ item.quantity } ${item.unit.name} </td>`
        rows+=`<td> ${ item.price } ${ PurchaseModel.currency.symbol }</td>`
        rows+=`<td> ${ Number(item.price * item.quantity).toFixed(2) } ${ PurchaseModel.currency.symbol } </td>`
        rows+='</tr>'
      })
            
      return rows
    },
    total_amount: Number(PurchaseModel.total_amount).toFixed(2)+' '+PurchaseModel.currency.symbol,
    supplier: PurchaseModel.supplier.name,
    phone: PurchaseModel.supplier.phone,
    bill_no: PurchaseModel.bill_no,
    remarks: PurchaseModel.remarks,
    date: new Date(PurchaseModel.created_at).toDateString(),
  })
}
</script>

<style lang="sass" scoped>
.code 
  color: #313131
</style>
