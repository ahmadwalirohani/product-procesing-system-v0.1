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
              <th>No.</th>
              <th />
              <th>یوزر </th>
              <th>تاریخ</th>
              <th>عملیه</th>
              <th>توضیحات</th>
            </tr>
          </thead>
          <tbody>
            <template
              v-for="(log,index) in ReportData"
              :key="index"
            >
              <tr>
                <td>{{ index+1 }}</td>
                <td>
                  <VImg
                    :src="log.user.image"
                    width="60"
                  />
                </td>
                <td>
                  {{ log.user.email }}
                </td>
                <td><VChip>{{ log.action.toString().toUpperCase() }}</VChip></td>
                <td>{{ new Date(log.created_at).toLocaleString() }} </td>
                <td>{{ log.details }} </td>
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
  start_date: new Date().toISOString().split('T')[0],
  end_date: new Date().toISOString().split('T')[0],
  loading: false,
})

const ReportData = ref(undefined)



onBeforeMount(async () => {
  if(!ReportData.value)
  {
    LoadData()
  }
})

const LoadData = () => {
  ReportModels.loading = true
  axiosIns.get(`/general/resources/${
    btoa(encodeURIComponent(JSON.stringify({
      _class: 'SettingReport',
      _method_name: 'get_user_logs',
      start_date: ReportModels.start_date,
      end_date: ReportModels.end_date,
    })))
  }`)
    .then(Response=>{
      ReportModels.loading = false
      ReportData.value = Response.data.data
    })
}
</script>
