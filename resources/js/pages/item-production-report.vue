<template>
  <div>
    <VCard>
      <VCardText>
        <VRow>
          <VCol cols="3">
            <VAutocomplete
              v-model="ReportModels.items"
              multiple
              :items="Items"
              item-value="id"
              item-title="name"
              label="جنس انتخاب"
            />
          </VCol>
          <VCol cols="3">
            <VTextField
              v-model="ReportModels.start_date"
              type="date"
              label="شروع تاریخ"
            />
          </VCol>
          <VCol cols="3">
            <VTextField
              v-model="ReportModels.end_date"
              type="date"
              label="ختم تاریخ"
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
          height="65vh"
          fixed-header
        >
          <thead>
            <tr>
              <th>#</th>
              <th>No.</th>
              <th>تولید جنس</th>
              <th> تولید مقدار</th>
              <th>تمام شد</th>
              <th>Batch No</th>
              <th>ګټه</th>
              <th>جمله مصارف</th>
              <th>جمله ترکیبي مصارف</th>
              <th>تاریخ</th>
            </tr>
          </thead>
          <tbody>
            <template
              v-for="(data,index) in ReportsData"
              :key="index"
            >
              <tr>
                <td>
                  <IconBtn
                    
                    rounded
                    @click="data.is_ingredient_expand = !data.is_ingredient_expand"
                  >
                    <VIcon :icon="data.is_ingredient_expand ? 'tabler-circle-minus' : 'tabler-circle-plus'" />
                  </IconBtn>
                  <IconBtn
                    color="secondary"
                    rounded
                    @click="data.is_expense_expand = !data.is_expense_expand"
                  >
                    <VIcon :icon="data.is_expense_expand ? 'tabler-circle-minus' : 'tabler-circle-plus'" />
                  </IconBtn>
                </td>
                <td>{{ index+1 }}</td>
                <td>{{ data.product.name }} {{ data.product.code }}</td>
                <td><VChip>{{ data.product_quantity }} {{ data.product.unit.name }}</VChip></td>
                <td><code>{{ data.pe_price }} {{ data.currency.symbol }}</code></td>
                <td><code>{{ data.batch_no }}-#</code></td>
                <td><code>{{ data.profit }} %</code></td>
                <td><code>{{ data.total_expense }} {{ data.currency.symbol }}</code></td>
                <td><code>{{ data.total_package_cost }} {{ data.currency.symbol }}</code></td>
                <td>{{ new Date(data.created_at).toDateString() }}</td>
              </tr>
              <tr
                v-show="data.is_expense_expand"
                style="background-color: rgb(255 196 118 / 29%) !important;"
              >
                <th>#</th>
                <th>مصرف</th>
                <th>مبلغ</th>
              </tr>
              <template
                v-for="(expense,i) in data.expenses"
                :key="i"
              >
                <tr
                  v-show="data.is_expense_expand "
                  v-if="data.id == expense.production_id"
                  style="background-color: rgb(255 146 0 / 7%) !important;"
                >
                  <td>{{ i+1 }}</td>
                  <td>{{ expense.expense.name }}</td>
                  <td><code>{{ Number(expense.amount).toFixed(2) }} {{ expense.currency.symbol }}</code></td>
                </tr>
              </template>
              <tr
                v-show="data.is_ingredient_expand"
                style="background-color: rgb(255 196 118 / 29%) !important;"
              >
                <th>#</th>
                <th>جنس</th>
                <th>مقدار</th>
                <th>نرخ</th>
              </tr>
              <template
                v-for="(item,i) in data.ingredients"
                :key="i"
              >
                <tr
                  v-show="data.is_ingredient_expand "
                  v-if="data.id == item.production_id"
                  style="background-color: rgb(255 146 0 / 7%) !important;"
                >
                  <td>{{ i+1 }}</td>
                  <td>{{ item.item.name }}</td>
                  <td><code>{{ Number(item.quantity).toFixed(2) }} {{ item.unit.name }}</code></td>
                  <td><code>{{ Number(item.price).toFixed(2) }}</code></td>
                </tr>
              </template>
            </template>
          </tbody>
        </VTable>
        <div>
          <span>جمله تولید :-</span>
          <code>
            {{
              Number(
                ReportsData?.reduce((p, c) => p + Number(c.product_quantity), 0)
              ).toFixed(2)
            }}</code>
          <br>
          <span>جمله تولید مصرف :-</span>
          <code>
            {{
              Number(
                ReportsData?.reduce((p, c) => p + c.total_expense, 0)
              ).toFixed(2)
            }}</code>
          <br>
          <span>جمله تولید ترکیبات :-</span>
          <code>
            {{
              Number(
                ReportsData?.reduce(
                  (p, c) => p + c.total_package_cost,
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
  customer: null,
  start_date: new Date().toISOString().split('T')[0],
  end_date: new Date().toISOString().split('T')[0],
  filter: null,
  items: [],
  currency: null,
  is_filter: false,
  Loading: false,
})

const Items = ref([])
const ReportsData = ref(undefined)



onBeforeMount(async() => {
  if(!ReportsData.value)
  {
    LoadData()
  }
  if(!Items.value.length)
  {
    axiosIns.get(`/general/resources/${
      btoa(encodeURIComponent(JSON.stringify({
        _class: 'StockReports',
        _method_name: 'get_items_as_items',
      })))
    }`)
      .then(Response=>{
        Items.value = Response.data.data.filter(i => i.is_product == 1)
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
        _method_name: 'get_item_production_report',
      }, ReportModels))))
  }`)
    .then(Response=>{
      ReportsData.value = Response.data.data
      ReportModels.Loading = false
    })
    .catch(Error=>{
      ReportModels.Loading = false
    })
}

const PrintReportFn = () => {

  let total_quantity = 0,
    total_expense = 0,
    total_ingredients = 0

  print('/print/report_printout', {
    title: 'اجناسو تولید راپور',
    header: function(){
      return `
      <tr> 
        <th>#</th>
              <th>تولید جنس</th>
              <th> تولید مقدار</th>
              <th>تمام شد</th>
              <th>Batch No</th>
              <th>ګټه</th>
              <th>جمله مصارف</th>
              <th>جمله ترکیبي مصارف</th>
              <th>تاریخ</th>
        </tr>
      `
    },
    data: function (){
      let Rows = ''

      ReportsData.value.forEach((data, index)=>{
        Rows += '<tr>'
        Rows += `<td>${ index+1 }</td>`
        Rows += `<td>${ data.product.name } ${ data.product.code }</td>`
        Rows += `<td>${ data.product_quantity } ${ data.product.unit.name }</td>`
        Rows += `<td>${ data.pe_price } ${ data.currency.symbol }</td>`
        Rows += `<td>${ data.batch_no || ''}-#</td>`
        Rows += `<td>${ data.profit } %</td>`
        Rows += `<td>${ data.total_expense } ${ data.currency.symbol }</td>`
        Rows += `<td>${ data.total_package_cost } ${ data.currency.symbol }</td>`
        Rows += `<td>${ new Date(data.created_at).toDateString() }</td>`
        Rows += '</tr>'

        total_expense += Number(data.total_expense)
        total_quantity += Number(data.product_quantity)
        total_ingredients += Number(data.total_package_cost)
      })

      return Rows
    },
    info: function(){
      let RawHtml = ''
      RawHtml += `<div><li><span class="i-title">تاریخ</span> :-<span class="i-value" > ${ new Date().toLocaleString() } </span></li></div>`
      RawHtml += `<div><li><span class="i-title">جمله تولید</span> :-<span class="i-value" > ${ total_quantity }</span></li><li><span class="i-title">جمله تولید مصرف</span> :-<span class="i-value" > ${ total_expense } </span></li></div>`
      RawHtml += `<div><li><span class="i-title">جمله تولید ترکیبات</span> :-<span class="i-value" > ${ total_ingredients } </span></li></div>`

      return RawHtml
    },
  })
}
</script>

<style lang="sass" scoped>
.code 
  color: #313131
</style>
