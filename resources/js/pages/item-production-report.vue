<template>
  <div>
    <VCard>
      <VCardText>
        <VRow>
          <VCol cols="3">
            <VTextField
              v-model="ReportModels.filter"
              variant="filled"
              label=" پلټنه کول"
              clearable=""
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
              <th>تولید جنس</th>
              <th> تولید مقدار</th>
              <th>تمام شد</th>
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
                  <VBtnGroup color="primary">
                    <VBtn
                    
                      rounded
                      @click="data.is_ingredient_expand = !data.is_ingredient_expand"
                    >
                      <VIcon :icon="data.is_ingredient_expand ? 'tabler-circle-minus' : 'tabler-circle-plus'" />
                    </VBtn>
                    <VBtn
                      color="secondary"
                      rounded
                      @click="data.is_expense_expand = !data.is_expense_expand"
                    >
                      <VIcon :icon="data.is_expense_expand ? 'tabler-circle-minus' : 'tabler-circle-plus'" />
                    </VBtn>
                  </VBtnGroup>
                </td>
                <td>{{ index+1 }}</td>
                <td>{{ data.product.name }} {{ data.product.code }}</td>
                <td><VChip>{{ data.product_quantity }} {{ data.product.unit.name }}</VChip></td>
                <td><code>{{ data.pe_price }} {{ data.currency.symbol }}</code></td>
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
      </VCardText>
    </VCard>
  </div>
</template>

<script setup>
import axiosIns from '@/plugins/axios'
import { onBeforeMount, reactive, ref } from 'vue'

const ReportModels = reactive({
  customer: null,
  start_date: new Date().toISOString().split('T')[0],
  end_date: new Date().toISOString().split('T')[0],
  filter: null,
  item: null,
  currency: null,
  is_filter: false,
  Loading: false,
})

const ReportsData = ref(undefined)



onBeforeMount(async() => {
  if(!ReportsData.value)
  {
    LoadData()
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
</script>

<style lang="sass" scoped>
.code 
  color: #313131
</style>
