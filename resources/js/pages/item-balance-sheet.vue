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
          <VCol cols="2">
            <VBtn
              :loading="ReportModels.loading"
              @click="LoadData"
            >
              پلټنه
            </VBtn>
          </VCol>
        </VRow>
      </VCardText>
      <VDivider />
      <VCardText style="overflow-x: auto; height:70vh">
        <table>
          <thead>
            <tr>
              <!-- Adjust column names for your specific case -->
              <th>#</th>
              <th>جنس </th>
              <th>  خریداري مبلغ</th>
              <th>  خریداري تعداد</th>
              <th>خریداري واپسي مبلغ</th>
              <th>خریداري واپسي تعداد</th>
              <th>فروش مبلغ</th>
              <th>فروش تعداد</th>
              <th>فروش ګټه</th>
              <th>فروش واپسي مبلغ</th>
              <th>فروش واپسي تعداد</th>
              <th>ضایعات مبلغ</th>
              <th>ضایعات اندازه</th>
              <th>پروسس مبلغ</th>
              <th>پروسس اندازه</th>
              <th>پروسس مصرف</th>
              <th>پروسس لاسته راغلي مبلغ </th>
              <th>پروسس لاسته راغلي اندازه</th>
              <th>تولید مبلغ</th>
              <th>تولید اندازه</th>
              <th>تولید مصرف</th>
              <th>تولید ترکیبي مبلغ</th>
              <th>تولید ترکیبي اندازه</th>
            </tr>
          </thead>
          <tbody>
            <template
              v-for="(item,index) in ReportData"
              :key="index"
            >
              <tr>
                <!-- Add data for each column as needed -->
                <td> {{ index + 1 }} </td>
                <td>
                  {{ item.item?.name }} 
                  <IconBtn
                    :loading="item.loading"
                    @click="item.is_expand = !item.is_expand,LoadDetails(item)"
                  >
                    <VIcon
                      :icon="
                        item.is_expand
                          ? 'tabler-circle-minus'
                          : 'tabler-circle-plus'
                      "
                    />
                  </IconBtn>
                </td>
                <td>{{ new Intl.NumberFormat('en').format( +item.total_pu_amount) || '' }} {{ item.currency }} </td>
                <td>{{ new Intl.NumberFormat('en').format( +item.total_pu_quantity) || '' }} {{ item.item.unit.name }}</td>
                <td>{{ new Intl.NumberFormat('en').format( +item.total_pu_r_amount) || '' }} {{ item.currency }} </td>
                <td>{{ new Intl.NumberFormat('en').format( +item.total_pu_r_quantity) || '' }} {{ item.item.unit.name }}</td>
                <td>{{ new Intl.NumberFormat('en').format( +item.total_s_amount) || '' }} {{ item.currency }} </td>
                <td>{{ new Intl.NumberFormat('en').format( +item.total_s_quantity) || '' }} {{ item.item.unit.name }}</td>
                <td>{{ new Intl.NumberFormat('en').format( +item.total_profit_amount) || '' }} {{ item.currency }} </td>
                <td>{{ new Intl.NumberFormat('en').format( +item.total_s_r_amount) || '' }} {{ item.currency }} </td>
                <td>{{ new Intl.NumberFormat('en').format( +item.total_s_r_quantity) || '' }} {{ item.item.unit.name }}</td>
                <td>{{ new Intl.NumberFormat('en').format( +item.total_wa_amount) || '' }} {{ item.currency }} </td>
                <td>{{ new Intl.NumberFormat('en').format( +item.total_wa_quantity) || '' }} {{ item.item.unit.name }}</td>
                <td>{{ new Intl.NumberFormat('en').format( +item.total_pr_amount) || '' }} {{ item.currency }} </td>
                <td>{{ new Intl.NumberFormat('en').format( +item.total_pr_quantity) || '' }} {{ item.item.unit.name }}</td>
                <td>{{ new Intl.NumberFormat('en').format( +item.total_pr_e_amount) || '' }} {{ item.currency }} </td>
                <td>{{ new Intl.NumberFormat('en').format( +item.total_pr_i_amount) || '' }} {{ item.currency }} </td>
                <td>{{ new Intl.NumberFormat('en').format( +item.total_pr_i_quantity) || '' }} {{ item.item.unit.name }}</td>
                <td>{{ new Intl.NumberFormat('en').format( +item.total_prd_i_amount) || '' }} {{ item.currency }} </td>
                <td>{{ new Intl.NumberFormat('en').format( +item.total_prd_i_quantity) || '' }} {{ item.item.unit.name }}</td>
                <td>{{ new Intl.NumberFormat('en').format( +item.total_prd_e_amount) || '' }} {{ item.currency }} </td>
                <td>{{ new Intl.NumberFormat('en').format( +item.total_prd_in_amount) || '' }} {{ item.currency }} </td>
                <td>{{ new Intl.NumberFormat('en').format( +item.total_prd_in_quantity) || '' }} {{ item.item.unit.name }}</td>
              </tr>

              <tr v-show="item.is_expand">
                <th
                  colspan="23"
                  style="text-align: center !important;"
                >
                  د تاریخ پر اساس د {{ item.item.name }} راپور
                </th>
              </tr>

              <template
                v-for="(ditem, i) in item.details"
                :key="i"
              >
                <tr
                  v-show="item.is_expand"
                  v-if="item.item_id == ditem.item_id"
                  style="background-color: rgba(189, 189, 189, 0.224);"
                >
                  <td colspan="2">
                    {{ ditem.date }}
                  </td>
                  <td>{{ new Intl.NumberFormat('en').format( +ditem.pu_amount) || '' }} {{ item.currency }} </td>
                  <td>{{ new Intl.NumberFormat('en').format( +ditem.pu_quantity) || '' }} {{ item.item.unit.name }}</td>
                  <td>{{ new Intl.NumberFormat('en').format( +ditem.pu_r_amount) || '' }} {{ item.currency }} </td>
                  <td>{{ new Intl.NumberFormat('en').format( +ditem.pu_r_quantity) || '' }} {{ item.item.unit.name }}</td>
                  <td>{{ new Intl.NumberFormat('en').format( +ditem.s_amount) || '' }} {{ item.currency }} </td>
                  <td>{{ new Intl.NumberFormat('en').format( +ditem.s_quantity) || '' }} {{ item.item.unit.name }}</td>
                  <td>{{ new Intl.NumberFormat('en').format( +ditem.profit_amount) || '' }} {{ item.currency }} </td>
                  <td>{{ new Intl.NumberFormat('en').format( +ditem.s_r_amount) || '' }} {{ item.currency }} </td>
                  <td>{{ new Intl.NumberFormat('en').format( +ditem.s_r_quantity) || '' }} {{ item.item.unit.name }}</td>
                  <td>{{ new Intl.NumberFormat('en').format( +ditem.wa_amount) || '' }} {{ item.currency }} </td>
                  <td>{{ new Intl.NumberFormat('en').format( +ditem.wa_quantity) || '' }} {{ item.item.unit.name }}</td>
                  <td>{{ new Intl.NumberFormat('en').format( +ditem.pr_amount) || '' }} {{ item.currency }} </td>
                  <td>{{ new Intl.NumberFormat('en').format( +ditem.pr_quantity) || '' }} {{ item.item.unit.name }}</td>
                  <td>{{ new Intl.NumberFormat('en').format( +ditem.pr_e_amount) || '' }} {{ item.currency }} </td>
                  <td>{{ new Intl.NumberFormat('en').format( +ditem.pr_i_amount) || '' }} {{ item.currency }} </td>
                  <td>{{ new Intl.NumberFormat('en').format( +ditem.pr_i_quantity) || '' }} {{ item.item.unit.name }}</td>
                  <td>{{ new Intl.NumberFormat('en').format( +ditem.prd_i_amount) || '' }} {{ item.currency }} </td>
                  <td>{{ new Intl.NumberFormat('en').format( +ditem.prd_i_quantity) || '' }} {{ item.item.unit.name }}</td>
                  <td>{{ new Intl.NumberFormat('en').format( +ditem.prd_e_amount) || '' }} {{ item.currency }} </td>
                  <td>{{ new Intl.NumberFormat('en').format( +ditem.prd_in_amount) || '' }} {{ item.currency }} </td>
                  <td>{{ new Intl.NumberFormat('en').format( +ditem.prd_in_quantity) || '' }} {{ item.item.unit.name }}</td>
                </tr>
              </template>

              <tr v-show="item.is_expand">
                <th
                  colspan="23"
                  style="text-align: center !important;"
                >
                  .
                </th>
              </tr>
            </template>
            <!-- Add more rows as needed -->
          </tbody>
        </table>
      </VCardText>
    </VCard>
  </div>
</template>

<script setup>
import axiosIns from '@/plugins/axios'

const ReportModels = reactive({
  start_date: new Date().toISOString().split('T')[0],
  end_date: new Date().toISOString().split('T')[0],
  loading: false,
  items: [],
})

const Items = ref([])
const ReportData = ref(undefined)
const Details = ref([])



onBeforeMount(async () => {
  if(!ReportData.value)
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
        Items.value = Response.data.data//.filter(i => i.is_raw == 1)
      })
  }
})

const LoadData = () => {
  ReportModels.loading = true
  axiosIns.get(`/general/resources/${
    btoa(encodeURIComponent(JSON.stringify({
      _class: 'StockReports',
      _method_name: 'get_items_balance_sheet',
      start_date: ReportModels.start_date,
      end_date: ReportModels.end_date,
      items: ReportModels.items,
    })))
  }`)
    .then(Response=>{
      ReportModels.loading = false
      ReportData.value = Response.data.data
    })
}

const LoadDetails = item=> {
  if(!item.is_expand || item.details?.length == 0) return false
  item.loading = true
  axiosIns.get(`/general/resources/${
    btoa(encodeURIComponent(JSON.stringify({
      _class: 'StockReports',
      _method_name: 'get_item_balance_sheet_in_details',
      start_date: ReportModels.start_date,
      end_date: ReportModels.end_date,
      items: item.item_id,
    })))
  }`)
    .then(Response=>{
      item.loading = false
      item.details = Response.data.data
    })
}
</script>

<style scoped>
table {
      border-collapse: collapse;
      width: 100%;
      overflow-x: auto;
      white-space: nowrap;
      direction: rtl;
  }

  th, td {
      border: 1px solid #dddddd;
      text-align: right;
      padding: 8px;
      font-family: 'Calibri', sans-serif !important;
  }

  th {
      background-color: #feb20033;
      font-family: 'Calibri', sans-serif !important;
  }

  tr:hover {
      background-color: #a5a5a523;
  }

  @media (max-width: 600px) {
      table, thead, tbody, th, td, tr {
          display: block;
      }

      th {
          position: absolute;
          top: -9999px;
          left: -9999px;
          
      }

      tr {
          border: 1px solid #dddddd;
          margin-bottom: 10px;
      }

      td {
          border: none;
          border-bottom: 1px solid #dddddd;
          position: relative;
          padding-left: 50%;
          text-align: right;
      }

      td:before {
          position: absolute;
          top: 6px;
          left: 6px;
          width: 45%;
          padding-right: 10px;
          white-space: nowrap;
      }

      /* Adjust column names for your specific case */
      td:nth-of-type(1):before { content: "Column 1"; }
      td:nth-of-type(2):before { content: "Column 2"; }
      td:nth-of-type(3):before { content: "Column 2"; }
      td:nth-of-type(4):before { content: "Column 2"; }
      td:nth-of-type(5):before { content: "Column 2"; }
      td:nth-of-type(6):before { content: "Column 2"; }
      td:nth-of-type(7):before { content: "Column 2"; }
      td:nth-of-type(8):before { content: "Column 2"; }
      td:nth-of-type(9):before { content: "Column 2"; }
      td:nth-of-type(10):before { content: "Column 2"; }
      td:nth-of-type(11):before { content: "Column 2"; }
      td:nth-of-type(12):before { content: "Column 2"; }
      td:nth-of-type(13):before { content: "Column 2"; }
      td:nth-of-type(14):before { content: "Column 2"; }
      td:nth-of-type(15):before { content: "Column 2"; }
      td:nth-of-type(16):before { content: "Column 2"; }
      td:nth-of-type(17):before { content: "Column 2"; }
      td:nth-of-type(18):before { content: "Column 2"; }
      td:nth-of-type(19):before { content: "Column 2"; }
      td:nth-of-type(20):before { content: "Column 2"; }
      td:nth-of-type(21):before { content: "Column 2"; }
      td:nth-of-type(22):before { content: "Column 2"; }
      td:nth-of-type(23):before { content: "Column 2"; }
      td:nth-of-type(24):before { content: "Column 2"; }
      /* ... Repeat for the remaining columns */
      td:nth-of-type(25):before { content: "Column 25"; }
  }
</style>

