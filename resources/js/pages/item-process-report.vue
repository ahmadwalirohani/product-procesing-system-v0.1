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
              <th>پروسس جنس</th>
              <th> پروسس مقدار</th>
              <th>ضایعات</th>
              <th>اوسط نرخ</th>
              <th>ګدام</th>
              <th>پروسس ایډي</th>
              <th>یوزر</th>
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
                    @click="data.is_items_expand = !data.is_items_expand"
                  >
                    <VIcon :icon="data.is_items_expand ? 'tabler-circle-minus' : 'tabler-circle-plus'" />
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
                <td>{{ data.item.name }}</td>
                <td><VChip>{{ data.processed_quantity }} {{ data.unit.name }}</VChip></td>
                <td><VChip>{{ data.wastage_quantity }} {{ data.unit.name }}</VChip></td>
                <td><code>{{ data.average_price }} {{ data.currency?.symbol }}</code></td>
                <td>{{ data.stock.name }}</td>
                <td><code>{{ data.process_id }} </code></td>
                <td>{{ data.user.name }}</td>
                <td>{{ new Date(data.created_at).toDateString() }}</td>
              </tr>
              <tr
                v-show="data.is_expense_expand"
                style="background-color: rgb(255 196 118 / 29%) !important;"
              >
                <th>#</th>
                <th colspan="2">
                  مصرف
                </th>
                <th>مبلغ</th>
              </tr>
              <template
                v-for="(expense,i) in data.expenses"
                :key="i"
              >
                <tr
                  v-show="data.is_expense_expand "
                  v-if="data.id == expense.item_processing_id"
                  style="background-color: rgb(255 146 0 / 7%) !important;"
                >
                  <td>{{ i+1 }}</td>
                  <td colspan="2">
                    {{ expense.expense.name }}
                  </td>
                  <td><code>{{ Number(expense.amount).toFixed(2) }} {{ expense.currency.symbol }}</code></td>
                </tr>
              </template>
              <tr
                v-show="data.is_items_expand"
                style="background-color: rgb(255 196 118 / 29%) !important;"
              >
                <th>#</th>
                <th>جنس</th>
                <th>مقدار</th>
                <th>نرخ</th>
              </tr>
              <template
                v-for="(item,i) in data.items"
                :key="i"
              >
                <tr
                  v-show="data.is_items_expand "
                  v-if="data.id == item.item_processing_id"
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

const ReportModels = reactive({
  customer: null,
  start_date: new Date().toISOString().split('T')[0],
  end_date: new Date().toISOString().split('T')[0],
  filter: null,
  items: null,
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
        Items.value = Response.data.data.filter(i => i.is_raw == 1)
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
        _method_name: 'get_item_process_report',
        start_date: ReportModels.start_date,
        end_date: ReportModels.end_date,
        items: ReportModels.items,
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
