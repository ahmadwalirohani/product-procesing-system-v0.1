<template>
  <div>
    <VCard>
      <VCardText>
        <VRow>
          <VCol cols="3">
            <VAutocomplete
              v-model="ReportModels.item"
              :items="Items"
              item-value="id"
              item-title="name"
              label="جنس انتخاب"
            />
          </VCol>
          <VCol cols="2">
            <VTextField
              v-model="ReportModels.start_date"
              type="date"
              label="شروع تاریخ"
            />
          </VCol>
          <VCol cols="2">
            <VTextField
              v-model="ReportModels.end_date"
              type="date"
              label="ختم تاریخ"
            />
          </VCol>
          <VCol cols="1">
            <VBtn
              :loading="ReportModels.loading"
              @click="LoadData"
            >
              پلټنه
            </VBtn>
          </VCol>
          <VCol cols="1">
            <VBtn
              color="default"
              @click="PrintReport"
            >
              <VIcon icon="tabler-printer" />
              چاپ
            </VBtn>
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
        </VRow>
      </VCardText>
      <VDivider />
      <VCardText style="overflow-x: auto; height:70vh">
        <table>
          <thead>
            <tr>
              <!-- Adjust column names for your specific case -->
              <th>#</th>
              <th>عملیي ډول </th>
              <th>تعداد</th>
              <th>نرخ</th>
              <th>جمله</th>
              <th>ګټه</th>
              <th>تخفیف</th>
              <th>تاریخ</th>
              <th>بیل نمبر</th>
              <th>تفصیل</th>
            </tr>
          </thead>
          <tbody>
            <template
              v-for="(item,index) in ReportData?.filter(i => SearchFilterFn(i))"
              :key="index"
            >
              <tr>
                <!-- Add data for each column as needed -->
                <td> {{ index + 1 }} </td>
                <td> <b>{{ item.action_type }}</b> </td>
                <td>{{ new Intl.NumberFormat('en').format( +item.quantity) || '' }} {{ item.unit.name }}</td>
                <td>{{ new Intl.NumberFormat('en').format( +item.price) || '0' }} {{ item.currency }} </td>
                <td>{{ new Intl.NumberFormat('en').format( +item.price * item.quantity) || '' }} {{ item.currency }} </td>
                <td>{{ new Intl.NumberFormat('en').format( +item.profit || 0) || '0' }} {{ item.currency }} </td>
                <td>{{ new Intl.NumberFormat('en').format( +item.discount || 0) || '0' }} {{ item.currency }} </td>
                <td>{{ new Date(item.created_at).toDateString() }}</td>
                <td>
                  <code>{{ item.bill_no }}</code> <VChip v-if="item.batch_no">
                    {{ item.batch_no }}-#
                  </VChip>
                </td>
                <td>{{ item.remarks || '' }}</td>
              </tr>
            </template>
            <!-- Add more rows as needed -->
          </tbody>
        </table>
        <div>
          <span>جمله  تعداد :-</span>
          <code>
            {{
              Number(
                ReportData?.filter(i => SearchFilterFn(i)).reduce((p, c) => p + (+c.quantity), 0)
              ).toFixed(2)
            }}</code>
          <br>
          <span>جمله  مبلغ :-</span>
          <code>
            {{
              Number(
                ReportData?.filter(i => SearchFilterFn(i)).reduce((p, c) => p + (+c.quantity * c.price), 0)
              ).toFixed(2)
            }}</code>
          <br>
          <span>جمله  ګټه :-</span>
          <code>
            {{
              Number(
                ReportData?.filter(i => SearchFilterFn(i)).reduce((p, c) => p + +(c.profit || 0), 0)
              ).toFixed(2)
            }}</code>
          <br>
          <span>جمله  تخفیف :-</span>
          <code>
            {{
              Number(
                ReportData?.filter(i => SearchFilterFn(i)).reduce((p, c) => p + +(c.discount || 0), 0)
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
  start_date: new Date().toISOString().split('T')[0],
  end_date: new Date().toISOString().split('T')[0],
  loading: false,
  item: null,
  filter: '',
})

const Items = ref([])
const ReportData = ref(undefined)
const Details = ref([])

onBeforeMount(async () => {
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
      _method_name: 'get_item_details_report',
      start_date: ReportModels.start_date,
      end_date: ReportModels.end_date,
      item: ReportModels.item,
    })))
  }`)
    .then(Response=>{
      ReportData.value = Response.data
    })
    .finally(()=> ReportModels.loading = false)
}

const PrintReport = () => {
  print('/print/report_printout', {
    title: 'د جنس راپور',
    info: '',
    header: function(){
      return `
      <tr>
              <th>#</th>
              <th>عملیي ډول </th>
              <th>تعداد</th>
              <th>نرخ</th>
              <th>جمله</th>
              <th>ګټه</th>
              <th>تخفیف</th>
              <th>تاریخ</th>
              <th>بیل نمبر</th>
              <th>تفصیل</th>
            </tr>
      `
    },
    data: function (){
      let Rows = ''

      ReportData.value.forEach(function(item, index){
        Rows +=` <tr>`
        Rows +=` <td> ${ index + 1 } </td>`
        Rows +=` <td> <b>${ item.action_type }</b> </td>`
        Rows +=` <td>${ new Intl.NumberFormat('en').format( +item.quantity) || '' } ${ item.unit.name }</td>`
        Rows +=` <td>${ new Intl.NumberFormat('en').format( +item.price) || '0' } ${ item.currency } </td>`
        Rows +=` <td>${ new Intl.NumberFormat('en').format( +item.price * item.quantity) || '' } ${ item.currency } </td>`
        Rows +=` <td>${ new Intl.NumberFormat('en').format( +item.profit || 0) || '0' } ${ item.currency } </td>`
        Rows +=` <td>${ new Intl.NumberFormat('en').format( +item.discount || 0) || '0' } ${ item.currency } </td>`
        Rows +=` <td>${ new Date(item.created_at).toDateString() }</td>`
        Rows +=` <td> <code>${ item.bill_no }</code> </td>`
        Rows +=` <td>${ item.remarks || '' }</td>`
        Rows += `</tr>`
      })

      return Rows
    },
  })
} 

const SearchFilterFn = i => {

  return (
    i.action_type.toLowerCase().indexOf(ReportModels.filter.toLowerCase()) > -1  ||
    i.created_at.toLowerCase().indexOf(ReportModels.filter.toLowerCase()) > -1  ||
    (i.bill_no || '').toString().toLowerCase().indexOf(ReportModels.filter.toLowerCase()) > -1  ||
    (i.remarks || '').toLowerCase().indexOf(ReportModels.filter.toLowerCase()) > -1  
  )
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
      td:nth-of-type(25):before { content: "Column 25"; }
  } 
</style>

