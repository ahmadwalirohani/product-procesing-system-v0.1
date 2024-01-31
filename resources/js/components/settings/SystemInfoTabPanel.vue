<template>
  <VSnackbar
    v-model="SuccessMsg"
    :timeout="2000"
    location="top"
    color="success"
  >
    عملیه په بریا سره اجرا سول
  </VSnackbar>
  <VSnackbar
    v-model="ErrorMsg"
    :timeout="2000"
    location="top"
    color="primary"
  >
    په عملیه کي مشکل سته
  </VSnackbar>
  <VRow>
    <VCol cols="6">
      <VCard class="pa-5">
        <VCardTitle>
          د سیسټم معلومات
        </VCardTitle>
        <VCardText>
          <VRow>
            <VCol cols="12">
              <div style="width: 50%; margin: auto; height: 170px; border: 2px dashed grey;">
                <VImg
                  :src="SystemInfoModel.logo"
                  style="width: 100%; height: 100%;"
                />
              </div>
            </VCol>
            <VCol cols="12">
              <VTextField
                v-model="SystemInfoModel.name"
                label="کمپنی نوم"
              />
            </VCol>
            <VCol cols="12">
              <VTextField
                v-model="SystemInfoModel.address"
                label="کمپنی ادرس"
              />
            </VCol>
            <VCol cols="6">
              <VTextField
                v-model="SystemInfoModel.phone"
                label="کمپنی تلیفون نمبر"
              />
            </VCol>
            <VCol cols="6">
              <VTextField
                v-model="SystemInfoModel.email"
                label="کمپنی ایمیل"
              />
            </VCol>
            <VCol cols="4">
              <VTextField
                v-model="SystemInfoModel.payment_no"
                label="رسید پاڼی نمبر"
              />
            </VCol>
            <VCol cols="4">
              <VTextField
                v-model="SystemInfoModel.purchase_no"
                label="خرید جز نمبر"
              />
            </VCol>
            <VCol cols="4">
              <VTextField
                v-model="SystemInfoModel.sale_no"
                label="فروش invoice نمبر"
              />
            </VCol>
            <VCol cols="12">
              <VFileInput
                v-model="SystemInfoModel.upload_logo"
                accept="image/*"
                label="کمپني لوګو"
                @update:model-value="PreviewUploadedFn"
              />
            </VCol>
            <VCol cols="12">
              <VBtn
                :loading="SystemInfoModel.Storeloading"
                @click="UpdateSystemInfoFn"
              >
                <VIcon icon="store" />
                ثبت
              </VBtn>
            </VCol>
          </VRow>
        </VCardText>
      </VCard>
    </VCol>
    <VCol cols="6">
      <VCard>
        <VCardTitle class="pa-5">
          سیسټم تنظیمات
        </VCardTitle>
      </VCard>
    </VCol>
  </VRow>
</template>

<script setup>
import axios from '@axios'
import { onBeforeMount, reactive } from 'vue'


let dataLoaded = false
const SuccessMsg = ref(false)
const ErrorMsg = ref(false)

const SystemInfoModel = reactive({
  name: null,
  email: null,
  phone: null,
  address: null,
  payment_no: null,
  sale_no: null,
  purchase_no: null,
  upload_logo: null,
  logo: null,
  Storeloading: false,
})

const PreviewUploadedFn = v =>{
  if (v.length) {
    let reader = new FileReader()
    reader.onload = function () {
      SystemInfoModel.logo = event.target.result
    }
    reader.readAsDataURL(v[0])
  }
}

onBeforeMount(async() => {
  if(!dataLoaded)
  {
    axios.get(`/general/resources/${
      btoa(JSON.stringify({
        _class: 'SettingReport',
        _method_name: 'get_system_info',
      }))
    }`)
      .then(res=>{
        dataLoaded = true
        SystemInfoModel.address = res.data.company_address
        SystemInfoModel.name = res.data.company_name
        SystemInfoModel.email = res.data.company_email
        SystemInfoModel.phone = res.data.company_phone
        SystemInfoModel.logo = res.data.company_logo
        SystemInfoModel.payment_no = res.data.payment_no
        SystemInfoModel.sale_no = res.data.sale_no
        SystemInfoModel.purchase_no = res.data.purchase_no
      })
  }
})

const UpdateSystemInfoFn = ()=>{
  SystemInfoModel.Storeloading = true
  
  let formData = new FormData()
  formData.append('name', SystemInfoModel.name)
  formData.append('email', SystemInfoModel.email)
  formData.append('phone', SystemInfoModel.phone)
  formData.append('address', SystemInfoModel.address)
  formData.append('payment_no', SystemInfoModel.payment_no)
  formData.append('sale_no', SystemInfoModel.sale_no)
  formData.append('purchase_no', SystemInfoModel.purchase_no)
  formData.append('logo', SystemInfoModel.upload_logo[0])
  
  formData.append('_class', 'SettingActions')
  formData.append('_method_name', 'update_system_info')
  axios({
    method: 'post',
    url: '/general/actions',
    data: formData,
    headers: {
      'Content-Type': 'multipart/form-data',
    },
  })
    .then(res=>{
      SystemInfoModel.Storeloading = false
      SuccessMsg.value = true
    })
    .catch(error=>{
      SystemInfoModel.Storeloading = false
      ErrorMsg.value = true
    })
}
</script>
