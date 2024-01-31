<template>
  <div>
    <VCol cols="12">
      <VCard>
        <VCardText class="d-flex flex-wrap py-4 gap-4">
          <!--
            <VBtn @click="isDialogVisible = true">
            د اسعارو د تبادلي نرخونه
            </VBtn> 
          -->
          <VSpacer />
          <VForm
            ref="refForm"
            v-model="isFormValid"
            @submit.prevent="AddToDatabase"
          >
            <div class="app-user-search-filter d-flex align-center flex-wrap gap-4">
              <div style="inline-size: 10rem;">
                <AppSelect
                  v-model="DataEntryForm.item"
                  placeholder="جنس"
                  :items="Items?.filter(f => f.is_raw == 1)"
                  item-title="name"
                  item-value="id"
                  :rules="[requiredValidator]"
                  density="compact"
                />
              </div> 
              <div style="inline-size: 10rem;">
                <AppTextField
                  v-model="DataEntryForm.capacity"
                  :rules="[requiredValidator]"
                  placeholder="کیلو اندازه  / حجم"
                  density="compact"
                />
              </div> 
              <div style="inline-size: 10rem;">
                <AppTextField
                  v-model="DataEntryForm.label"
                  :rules="[requiredValidator]"
                  placeholder="لیبل"
                  density="compact"
                />
              </div> 
            
              <!-- 👉 Add user button -->
              <VBtn
                type="submit"
                :loading="DataEntryForm.StoreLoading"
                prepend-icon="tabler-plus"
              >
                نوی جنس پیک
              </VBtn>
            </div>
          </VForm>
        </VCardText>

        <VDivider />

        <!-- SECTION datatable -->
        <VDataTableServer
          v-model:items-per-page="options.itemsPerPage"
          v-model:page="options.page"
          :items="rows"
          :items-length="totalRows"
          :headers="headers"
          class="text-no-wrap"
          height="500"
          fixed-header=""
          :search="searchQuery"
          @update:options="options = $event"
        >
          <!-- Status -->
          
          <template #item.status="{ item }">
            <VChip
              :color="resolveStatusVariant(item.raw.status).color"
              size="small"
              label
              class="text-capitalize"
            >
              {{ resolveStatusVariant(item.raw.status).value }}
            </VChip>
          </template> 
          <template #item.item="{ item }">
            {{ item.raw.item.name }} {{ item.raw.item.code }}
          </template>
          <template #item.capacity="{ item }">
            {{ item.raw.capacity }} kg
          </template>
          <!-- Actions -->
          <template #item.actions="{ item }">
            <IconBtn @click="ActivateModelFn(item.raw)">
              <VIcon :icon="resolveStatusVariant(item.raw.status).icon" />
            </IconBtn>
            <VBtn
              color="dark" 
              @click="LoadComposedItemsFn(item.raw)"
            >
              ترکیبي اجناس
            </VBtn>
          </template>
          <!-- pagination -->
          <template #bottom>
            <VDivider />
            <div class="d-flex align-center justify-sm-space-between justify-center flex-wrap gap-3 pa-5 pt-3">
              <p class="text-sm text-disabled mb-0">
                {{ paginationMeta(options, totalRows) }}
              </p>

              <VPagination
                v-model="options.page"
                :length="Math.ceil(totalRows / options.itemsPerPage)"
                :total-visible="$vuetify.display.xs ? 1 : Math.ceil(totalRows / options.itemsPerPage)"
                @update:model-value="OnPaginateFn"
              >
                <template #prev="slotProps">
                  <VBtn
                    variant="tonal"
                    color="default"
                    v-bind="slotProps"
                    :icon="false"
                  >
                    شاته
                  </VBtn>
                </template>

                <template #next="slotProps">
                  <VBtn
                    variant="tonal"
                    color="default"
                    v-bind="slotProps"
                    :icon="false"
                  >
                    مخته
                  </VBtn>
                </template>
              </VPagination>
            </div>
          </template>
        </VDataTableServer>
        <!-- SECTION -->
      </VCard>
    </VCol>

    <VDialog
      v-model="isDialogVisible"
      max-width="750"
      height="500"
    >
      <!-- Dialog close btn -->
      <DialogCloseBtn @click="isDialogVisible = !isDialogVisible" />

      <!-- Dialog Content -->
      <VCard
        title="اجناسو ترکیبات"
        max-height="400"
      >
        <VCardText>
          <VRow>
            <VCol cols="4">
              <VSelect
                v-model="CompositionItemModel.item"
                :error="CompositionItemModel.Validation.item"
                item-title="name"
                item-value="id"
                :items="Items?.filter(f => f.is_raw == 0)"
                label="جنس"
              />
            </VCol>
            <VCol cols="4">
              <VSelect
                v-model="CompositionItemModel.stock"
                :error="CompositionItemModel.Validation.stock"
                :items="Stocks"
                item-title="name"
                item-value="id"
                label="ګدام"
              />
            </VCol>
            <VCol cols="2">
              <VTextField
                v-model="CompositionItemModel.quantity"
                :error="CompositionItemModel.Validation.quantity"

                label="تعداد"
              />
            </VCol>
            <VCol cols="2">
              <VBtn
                v-if="CompositionItemModel.is_update"
                :loading="CompositionItemModel.StoreLoading"
                color="secondary"
                @click="AddCompositionItemFn"
              >
                <VIcon icon="tabler-edit" />
              </VBtn>
              <VBtn
                v-else
                :loading="CompositionItemModel.StoreLoading"
                @click="AddCompositionItemFn"
              >
                <VIcon icon="tabler-circle-plus" />
              </VBtn>
            </VCol>
          </VRow>
        </VCardText>
        <VCardText style="height:100">
          <VTable fixed-header>
            <thead>
              <tr>
                <th>ID</th>
                <th>جنس نوم</th>
                <th>تعداد</th>
                <th>ګدام</th>
                <th>#</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="(item,index) in CompositionItems"
                :key="index"
              >
                <td>{{ item.id }}</td>
                <td>{{ item.item.name }}</td>
                <td>{{ item.stock.name }}</td>
                <td>{{ item.quantity }}</td>
                <td>
                  <IconBtn>
                    <VIcon
                      icon="tabler-edit"
                      @click="(
                        CompositionItemModel.id = item.id,
                        CompositionItemModel.stock = item.stock_id,
                        CompositionItemModel.item = item.item_id,
                        CompositionItemModel.quantity = item.quantity,
                        CompositionItemModel.is_update = true
                      )"
                    />
                  </IconBtn>
                  <IconBtn @click="deleteDialog = true; CompositionItemModel.id = item.id">
                    <VIcon icon="tabler-trash" />
                  </IconBtn>
                </td>
              </tr>
            </tbody>
          </VTable>
        </VCardText>

        <VCardText class="d-flex justify-end flex-wrap gap-3" />
      </VCard>
    </VDialog>
    <!-- 👉 Delete Dialog  -->
    <VDialog
      v-model="deleteDialog"
      max-width="500px"
    >
      <VCard>
        <VCardTitle class="pa-10">
          ایا تاسي مطمین یاست
        </VCardTitle>

        <VCardActions>
          <VSpacer />

          <VBtn
            color="error"
            variant="outlined"
            @click="deleteDialog = false"
          >
            Cancel
          </VBtn>

          <VBtn
            color="success"
            variant="elevated"
            @click="deleteDataFn(CompositionItemModel.id)"
          >
            OK
          </VBtn>

          <VSpacer />
        </VCardActions>
      </VCard>
    </VDialog>
  </div>
</template>

<script setup>
import { requiredValidator } from '@/@core/utils/validators'
import { paginationMeta } from '@/@fake-db/utils'
import { default as axios, default as axiosIns } from '@axios'
import { onBeforeMount, reactive } from 'vue'
import { VDataTableServer } from 'vuetify/labs/VDataTable'

const searchQuery = ref('')
const isFormValid  = ref(false)
const totalPage = ref(1)
const totalRows = ref(0)
const deleteDialog =  ref(false)
const rows = ref([])
const refForm = ref()
const errorShow = ref(false)
const isDialogVisible = ref(false)
const Items = ref(undefined)
const CompositionItems = ref(undefined)
const Stocks = ref(undefined)
let PageLink = []

const options = ref({
  page: 1,
  itemsPerPage: 50,
  sortBy: [],
  groupBy: [],
  search: undefined,
})

const CompositionItemModel = reactive({
  pick_id: null,
  item: null,
  quantity: null,
  stock: null,
  StoreLoading: false,
  is_update: false,
  id: null,
  ClearForm: function(){
    this.pick_id = null
    this.item = null
    this.quantity = null
    this.stock = null
    this.StoreLoading = false
    this.is_update = false
    this.id = null
  },
  Validation: {
    item: false,
    quantity: false,
    stock: false,
  },
})

const DataEntryForm = reactive({
  item: null,
  label: null,
  capacity: null,
  StoreLoading: false,
  id: null,
  is_update: false,
  ClearForm: function(){
    this.item = null
    this.label = null
    this.capacity = null
    this.StoreLoading = false
    this.id = null
    this.is_update = false
  },
})

// Headers
const headers = [
  {
    title: 'ID',
    key: 'id',
  },
  {
    title: 'جنس نوم',
    key: 'item',
  },
  {
    title: 'کیلو وزن / حجم',
    key: 'capacity',
  },
  {
    title: 'لیبل',
    key: 'label',
  },
  {
    title: 'حالت',
    key: 'status',
  },
  {
    title: 'Actions',
    key: 'actions',
    sortable: false,
  },
]

// 👉 Fetching rows
const fetchModelData = route => { 
  axios.get(route)
    .then(response =>{
      rows.value = response.data.data
      totalPage.value = Math.ceil(response.data.total / response.data.per_page)
      totalRows.value = response.data.total
      options.value.page = response.data.current_page
      PageLink = response.data.links
    })
}

watchEffect(fetchModelData(`/general/resources/${
  btoa(encodeURIComponent(JSON.stringify({
    query_search: searchQuery.value,
    options: options.value,
    _class: 'StockReports',
    _method_name: 'get_item_picks_resource',
  })))
}`))

const resolveStatusVariant = stat => {
  if (stat === 1)
    return { value: 'فعاله', color: 'success', icon: 'tabler-eye-off' }

  return { value: 'غیري فعاله', color: 'danger', icon: 'tabler-eye' }
}

const AddToDatabase = () => {
  refForm.value?.validate().then(({ valid }) => {
    if (valid) {
      DataEntryForm.StoreLoading = true
      axios.post('/general/actions', Object.assign({}, {
        _class: 'StockActions',
        _method_name: 'create_new_items_pick',
      }, DataEntryForm))
        .then(response=>{
          errorShow.value = false
          DataEntryForm.ClearForm()
          fetchModelData(
            PageLink[options.value.page].url,
          )
        })
        .catch(error=>{
          errorShow.value = true
          DataEntryForm.StoreLoading = false
        })
    }
  })
 
}

const OnPaginateFn = val =>{
  fetchModelData(PageLink[val].url)
}

const ActivateModelFn = row => {
  axios.get(`/resource_activission/${btoa(JSON.stringify({
    id: row.id,
    model: 'ItemPick',
    status: row.status,
  }))}`)
    .then(res=>{
      deleteDialog.value = false
      fetchModelData(
        PageLink[options.value.page].url,
      )
    })
    .catch(error=>{
      
    })
}

onBeforeMount(async () => {
  if(!Items.value)
  {
    axios.get(`/general/resources/${
      btoa(encodeURIComponent(JSON.stringify({
        _class: 'StockReports',
        _method_name: 'get_items_as_items',
      })))
    }`)
      .then(Response=>{
        Items.value = Response.data.data
      })
  }
  if(!Stocks.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(encodeURIComponent(JSON.stringify({
        _class: 'StockReports',
        _method_name: 'get_stocks_as_items',
      })))
    }`)
      .then(Response=>{
        Stocks.value = Response.data.data.filter(s => s.type =='extra-item')
      })
  }
})

const LoadComposedItemsFn = row => {
  CompositionItems.value = row.composition_items
  CompositionItemModel.pick_id = row.id
  isDialogVisible.value = true
}

const AddCompositionItemFn = () => {
  if(!CompositionItemModel.item) { CompositionItemModel.Validation.item = true } else{ CompositionItemModel.Validation.item = false }
  if(!CompositionItemModel.quantity) { CompositionItemModel.Validation.quantity = true } else{ CompositionItemModel.Validation.quantity = false }
  if(!CompositionItemModel.stock) { CompositionItemModel.Validation.stock = true } else{ CompositionItemModel.Validation.stock = false }
  if(!CompositionItemModel.Validation.stock&&!CompositionItemModel.Validation.quantity&&!CompositionItemModel.Validation.item)
  {
    CompositionItemModel.StoreLoading = true
    axiosIns.post('/general/actions', Object.assign({}, {
      _class: 'StockActions',
      _method_name: 'store_new_pick_item',
      item: CompositionItemModel.item,
      quantity: CompositionItemModel.quantity,
      stock: CompositionItemModel.stock,
      id: CompositionItemModel.id,
      is_update: CompositionItemModel.is_update,
      pick_id: CompositionItemModel.pick_id,
    }))
      .then(res=>{
        CompositionItemModel.StoreLoading = false
        isDialogVisible.value = false
        CompositionItemModel.ClearForm()
        fetchModelData(
          PageLink[options.value.page].url,
        )
      })
      .catch(error=>{
        errorShow.value = true
        CompositionItemModel.StoreLoading = false
      })
  }
}

const deleteDataFn = id => {
  axios.post('/general/actions', {
    _class: 'StockActions',
    _method_name: 'delete_pick_item',
    id: id,
  })
    .then(res=>{
      deleteDialog.value = false
      isDialogVisible.value = false
      CompositionItemModel.ClearForm()
      fetchModelData(
        PageLink[options.value.page].url,
      )
    })
}
</script>

<style lang="sass">
.v-label
 font-family: Figtree, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji" !important
</style>
