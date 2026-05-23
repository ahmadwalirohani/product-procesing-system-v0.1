<template>
  <div>
    <VCard>
      <VCardText>
        <VRow>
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
          <VCol cols="2">
            <VBtn @click="LoadPrintFn">
              چاپ
            </VBtn>
          </VCol>
        </VRow>
      </VCardText>
      <VDivider />
      <VCardText style="overflow-x: auto; height:70vh">
        <VRow>
          <VCol cols="6">
            <VCard height="35vh">
              <VCardTitle>
                عایدات
              </VCardTitle>
              <VCardText>
                <table>
                  <thead>
                    <tr>
                      <th>#</th>
                      <th>ډول</th>
                      <th>جمله مبلغ</th>
                      <th>جمله واپسي</th>
                      <th>جمله تخفیف</th>
                      <th>جمله ګټه</th>
                      <th>جمله مصارف</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr
                      v-for="(income,i) in IncomesRows"
                      :key="i"
                    >
                      <td>{{ i + 1 }}</td>
                      <td> <b> {{ resolveTypeName[income.department] }} </b> </td>
                      <td>{{ new Intl.NumberFormat('en').format(income.total_amount ) }}</td>
                      <td>{{ new Intl.NumberFormat('en').format(income.refund ) }}</td>
                      <td>{{ new Intl.NumberFormat('en').format(income.discount ) }}</td>
                      <td>{{ new Intl.NumberFormat('en').format(income.profit ) }}</td>
                      <td>{{ new Intl.NumberFormat('en').format(income.total_expense ) }}</td>
                    </tr>
                  </tbody>
                  <tfoot>
                    <tr>
                      <td
                        colspan="2"
                        style="background-color: inherit !important;"
                      >
                        <b />
                      </td>
                      <td style="background-color: rgba(79, 79, 79, 0.372);">
                        {{ new Intl.NumberFormat('en').format( IncomesRows.reduce((p,c) => p + Number(c.total_amount),0) ) }}
                      </td>
                      <td style="background-color: rgba(79, 79, 79, 0.372);">
                        {{ new Intl.NumberFormat('en').format( IncomesRows.reduce((p,c) => p + Number(c.refund),0) ) }}
                      </td>
                      <td style="background-color: rgba(79, 79, 79, 0.372);">
                        {{ new Intl.NumberFormat('en').format( IncomesRows.reduce((p,c) => p + Number(c.discount),0) ) }}
                      </td>
                      <td style="background-color: rgba(79, 79, 79, 0.372);">
                        {{ new Intl.NumberFormat('en').format( IncomesRows.reduce((p,c) => p + Number(c.profit),0) ) }}
                      </td>
                      <td style="background-color: rgba(79, 79, 79, 0.372);">
                        {{ new Intl.NumberFormat('en').format( IncomesRows.reduce((p,c) => p + Number(c.total_expense),0) ) }}
                      </td>
                    </tr>
                    <tr>
                      <td colspan="2">
                        <b> جمله صافي عاید </b>
                      </td>
                      <td style="background-color: rgba(79, 79, 79, 0.372);">
                        {{ new Intl.NumberFormat('en').format( IncomesRows.reduce((p,c) => p + ( Number(c.total_amount) - (Number(c.total_expense) + Number(c.discount) + Number(c.refund))),0) ) }}
                      </td>
                    </tr>
                  </tfoot>
                </table>
              </VCardText>
            </VCard>
          </VCol>

          <VCol cols="6">
            <VCard height="35vh">
              <VCardTitle>
                مصارفات
              </VCardTitle>
              <VCardText>
                <table>
                  <thead>
                    <tr>
                      <th>#</th>
                      <th>ډول</th>
                      <th>جمله مبلغ</th>
                      <th>جمله واپسي</th>
                      <th>جمله مصارف</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr
                      v-for="(expense,i) in ExpensesRows"
                      :key="i"
                    >
                      <td>{{ i + 1 }}</td>
                      <td> <b>{{ resolveTypeName[expense.department] }}</b> </td>
                      <td>{{ new Intl.NumberFormat('en').format( expense.total_amount ) }}</td>
                      <td>{{ new Intl.NumberFormat('en').format( expense.refund ) }}</td>
                      <td>{{ new Intl.NumberFormat('en').format( expense.total_expense ) }}</td>
                    </tr>
                  </tbody>
                  <tfoot>
                    <tr>
                      <td
                        colspan="2"
                        style="background-color: inherit !important;"
                      >
                        <b />
                      </td>
                      <td style="background-color: rgba(79, 79, 79, 0.372);">
                        {{ new Intl.NumberFormat('en').format( ExpensesRows.reduce((p,c) => p + Number(c.total_amount),0) ) }}
                      </td>
                      <td style="background-color: rgba(79, 79, 79, 0.372);">
                        {{ new Intl.NumberFormat('en').format( ExpensesRows.reduce((p,c) => p + Number(c.refund),0) ) }}
                      </td>
                      <td style="background-color: rgba(79, 79, 79, 0.372);">
                        {{ new Intl.NumberFormat('en').format( ExpensesRows.reduce((p,c) => p + Number(c.total_expense),0) ) }}
                      </td>
                    </tr>
                    <tr>
                      <td colspan="2">
                        <b> جمله صافي مصارف </b>
                      </td>
                      <td style="background-color: rgba(79, 79, 79, 0.372);">
                        {{ new Intl.NumberFormat('en').format( ExpensesRows.reduce((p,c) => p + ((Number(c.total_expense) + Number(c.total_amount) )- Number(c.refund)),0) ) }}
                      </td>
                    </tr>
                  </tfoot>
                </table>
              </VCardText>
            </VCard>
          </VCol>

          <VCol cols="4">
            <VCard height="40vh">
              <VCardTitle>
                پورونه
              </VCardTitle>
              <VCardText>
                <table>
                  <tbody>
                    <tr
                      v-for="(holder,i) in LoansRows"
                      :key="i"
                    >
                      <th> {{ holder.label }} </th>
                      <td>
                        <VChip color="success">
                          {{ holder.on_loan }}
                        </VChip>
                      </td>
                      <td> 
                        <VChip color="error">
                          {{ holder.off_loan }}
                        </VChip>  
                      </td>
                    </tr>
                  </tbody>
                </table>
              </VCardText>
            </VCard>
          </VCol>
          <VCol cols="8">
            <VCard height="30vh">
              <VCardTitle>
                موجودي پیسي
              </VCardTitle>
              <VCardText>
                <table>
                  <tbody>
                    <tr
                      v-for="(till,i) in InventoryRows"
                      :key="i"
                    >
                      <th> {{ till.name }} </th>
                      <td
                        v-for="(balance,index) in till.balancies"
                        :key="index"
                      >
                        <VChip>
                          {{ balance.balance }} {{ balance.symbol }}
                        </VChip>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </VCardText>
            </VCard>
          </VCol>
        </VRow>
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
  items: [],
})


const InventoryRows = ref([])

const LoansRows = ref([
  { type: "Supplier", label: 'خریداران', on_loan: 0, off_loan: 0 },
  { type: "Customer", label: 'مشتریان', on_loan: 0, off_loan: 0 },
  { type: "Employee", label: 'کاریګران', on_loan: 0, off_loan: 0 },
  { type: "Bank", label: 'صرافی او بانک', on_loan: 0, off_loan: 0 },
  { type: "Commissioner", label: 'کمیشنکاران', on_loan: 0, off_loan: 0 },
  { type: "Share_Holder", label: 'شریکان', on_loan: 0, off_loan: 0 },
])

const IncomesRows = ref([])
const ExpensesRows = ref([])

const resolveTypeName = {
  'ITEM-SALE': 'اجناسو فروش',
  'ITEM-PURCHASE': 'اجناسو خریداري',
  'ITEM-WASTAGES': 'اجناسو ضایعات',
  'INCOMES': ' نغد عاید',
  'EXPENSES': 'نغد مصرف',
  'ITEM-OLD-STOCK': 'اجناسو اولنی سټاک',
  'EMPLOYEE-SALARY': 'کارمندانو معاشات',
}


onBeforeMount(async () => {
  if(!IncomesRows.value.length || !ExpensesRows.value.length)
  {
    LoadData()
  }
  if(1){
    axiosIns.get(`/general/resources/${
      btoa(encodeURIComponent(JSON.stringify({
        _class: 'FinancialReports',
        _method_name: 'get_general_balance_sheet_loans',
        
      })))
    }`)
      .then(res=>{
        for (const key in res.data) {
          if (Object.hasOwnProperty.call(res.data, key)) {
            const element = res.data[key]

            LoansRows.value.forEach((e, i) => {
              if (e.type.toLocaleLowerCase() == key) {
                e.on_loan = new Intl.NumberFormat("en").format(element.on_loan)
                e.off_loan = new Intl.NumberFormat("en").format(
                  element.off_loan,
                )
              }
            })
          }
        }
      })
  }

  if(1)
  {
    axiosIns.get(`/general/resources/${
      btoa(encodeURIComponent(JSON.stringify({
        _class: 'FinancialReports',
        _method_name: 'get_till_balancies',
        
      })))
    }`)
      .then(res=>{
        InventoryRows.value = res.data
      })
  }
})

const LoadData = () => {
  ReportModels.loading = true
  axiosIns.get(`/general/resources/${
    btoa(encodeURIComponent(JSON.stringify({
      _class: 'FinancialReports',
      _method_name: 'get_general_balance_sheet',
      start_date: ReportModels.start_date,
      end_date: ReportModels.end_date,
    })))
  }`)
    .then(Response=>{
      ReportModels.loading = false
      IncomesRows.value = Response.data[1]
      ExpensesRows.value = Response.data[0]
    })
}

const LoadPrintFn  = () => {
  print('/print/general_printout', {
    start_date: ReportModels.start_date,
    end_date: ReportModels.end_date,
    ExpenseBody: function(){
      let _Rows = ''

      ExpensesRows.value.forEach((expense, index)=>{
        _Rows += '<tr>'
        _Rows += `<td>${ index + 1 }</td>`
        _Rows += `<td> <b>${ resolveTypeName[expense.department] }</b> </td>`
        _Rows += `<td>${ new Intl.NumberFormat('en').format( expense.total_amount ) }</td>`
        _Rows += `<td>${ new Intl.NumberFormat('en').format( expense.refund ) }</td>`
        _Rows += `<td>${ new Intl.NumberFormat('en').format( expense.total_expense ) }</td>`
        _Rows += '</tr>'
      })

      return _Rows
    },
    ExpenseFooter: function(){
      return `
                 <tr>
                      <td
                        colspan="2"
                        style="background-color: inherit !important;"
                      >
                        <b />
                      </td>
                      <td style="background-color: rgba(79, 79, 79, 0.372);">
                      ${ new Intl.NumberFormat('en').format( ExpensesRows.value.reduce((p, c) => p + Number(c.total_amount), 0) ) }
                      </td>
                      <td style="background-color: rgba(79, 79, 79, 0.372);">
                      ${ new Intl.NumberFormat('en').format( ExpensesRows.value.reduce((p, c) => p + Number(c.refund), 0) ) }
                      </td>
                      <td style="background-color: rgba(79, 79, 79, 0.372);">
                      ${ new Intl.NumberFormat('en').format( ExpensesRows.value.reduce((p, c) => p + Number(c.total_expense), 0) ) }
                      </td>
                    </tr>
                    <tr>
                      <td colspan="2">
                        <b> جمله صافي مصارف </b>
                      </td>
                      <td style="background-color: rgba(79, 79, 79, 0.372);">
                      ${ new Intl.NumberFormat('en').format( ExpensesRows.value.reduce((p, c) => p + ((Number(c.total_expense) + Number(c.total_amount) )- Number(c.refund)), 0) ) }
                      </td>
                    </tr>
      `
    },
    IncomeBody: function(){
      let _Rows =  ''

      IncomesRows.value.forEach((income, i) => {
        _Rows += '<tr>'
        _Rows  += `<td>${ i + 1 }</td>`
        _Rows  += `<td> <b> ${ resolveTypeName[income.department] } </b></td>`
        _Rows  += `<td>${ new Intl.NumberFormat('en').format(income.total_amount ) }</td>`
        _Rows  += `<td>${ new Intl.NumberFormat('en').format(income.refund ) }</td>`
        _Rows  += `<td>${ new Intl.NumberFormat('en').format(income.discount ) }</td>`
        _Rows  += `<td>${ new Intl.NumberFormat('en').format(income.profit ) }</td>`
        _Rows  += `<td>${ new Intl.NumberFormat('en').format(income.total_expense ) }</td>`
        _Rows += '</tr>'
      })

      return _Rows
    },
    IncomeFooter: function(){
      return `
      <tr>
                      <td
                        colspan="2"
                        style="background-color: inherit !important;"
                      >
                        <b />
                      </td>
                      <td style="background-color: rgba(79, 79, 79, 0.372);">
                        ${ new Intl.NumberFormat('en').format( IncomesRows.value.reduce((p, c) => p + Number(c.total_amount), 0) ) }
                      </td>
                      <td style="background-color: rgba(79, 79, 79, 0.372);">
                        ${ new Intl.NumberFormat('en').format( IncomesRows.value.reduce((p, c) => p + Number(c.refund), 0) ) }
                      </td>
                      <td style="background-color: rgba(79, 79, 79, 0.372);">
                        ${ new Intl.NumberFormat('en').format( IncomesRows.value.reduce((p, c) => p + Number(c.discount), 0) ) }
                      </td>
                      <td style="background-color: rgba(79, 79, 79, 0.372);">
                        ${ new Intl.NumberFormat('en').format( IncomesRows.value.reduce((p, c) => p + Number(c.profit), 0) ) }
                      </td>
                      <td style="background-color: rgba(79, 79, 79, 0.372);">
                        ${ new Intl.NumberFormat('en').format( IncomesRows.value.reduce((p, c) => p + Number(c.total_expense), 0) ) }
                      </td>
                    </tr>
                    <tr>
                      <td colspan="2">
                        <b> جمله صافي عاید </b>
                      </td>
                      <td style="background-color: rgba(79, 79, 79, 0.372);">
                        ${ new Intl.NumberFormat('en').format( IncomesRows.value.reduce((p, c) => p + ( Number(c.total_amount) - (Number(c.total_expense) + Number(c.discount) + Number(c.refund))), 0) ) }
                      </td>
                    </tr>
      `
    },
    CashBody: function(){
      let Rows= ''

      InventoryRows.value.forEach((till, index)=>{
        Rows += '<tr>'
        Rows += `<th> ${ till.name } </th>`
        till.balancies.forEach(balance=>{
          Rows += `<td >${ balance.balance } ${ balance.symbol }</td>`
        })
        Rows += '</tr>'
      })
                    
      return Rows
    },
    LoansBody: function () {
      let Rows  = ''
      LoansRows.value.forEach(holder=>{
        Rows += '<tr>'
        Rows += `<th> ${ holder.label } </th>`
        Rows += `<td>
                          ${ holder.on_loan }
                        
                      </td>`
        Rows += `<td> 
                          ${ holder.off_loan }
                      </td>`
        Rows += '</tr>'
      })
      
      return Rows 
    },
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

  td{
    background-color: #dddddd41;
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

      /* Adjust column names for your specific case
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
      ... Repeat for the remaining columns 
      td:nth-of-type(25):before { content: "Column 25"; }*/
  }
</style>

