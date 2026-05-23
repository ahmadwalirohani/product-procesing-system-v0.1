export default [
  {
    title: 'عمومي صفحه',
    to: { name: 'index' },
    icon: { icon: 'tabler-smart-home' },
    disable: false,
  },
  {
    title: 'ګدام داري',
    disable: false,

    icon: { icon: 'tabler-smart-home' },
    children: [
      {
        title: 'اجناس',
        to: 'all-items',
        icon: { icon: 'tabler-chart-pie-2' },
      },
      {
        title: 'ګدامونه',
        to: 'all-stocks',
        icon: { icon: 'tabler-atom-2' },
      },
      {
        title: 'ضایعات',
        to: 'item-wastages',
        icon: { icon: 'tabler-3d-cube-sphere' },
      },
     
    ],
  },
  {
    title: 'جنس تولید',
    disable: false,

    icon: { icon: 'tabler-smart-home' },
    children: [
      {
        title: 'خریداري',
        to: 'item-purchase',
        icon: { icon: 'tabler-chart-pie-2' },
      },
      {
        title: 'اجناسو پروسس',
        to: 'item-manufacturing',
        icon: { icon: 'tabler-atom-2' },
      },
      {
        title: 'تولید/ بسته بندي',
        to: 'item-process',
        icon: { icon: 'tabler-atom-2' },
      },
      {
        title: 'اجناس صادرول',
        to: 'item-shipping',
        icon: { icon: 'tabler-3d-cube-sphere' },
      },
      {
        title: 'داخلي فروش',
        to: 'item-internal-sale',
        icon: { icon: 'tabler-3d-cube-sphere' },
      },
      {
        title: 'خریداري  ارډر',
        to: 'purchase-order',
        icon: { icon: 'tabler-chart-pie-2' },
      },
      {
        title: 'جنس واپسي',
        to: 'item-refund',
        icon: { icon: 'tabler-chart-pie-2' },
      },

      // {
      //   title: 'اجناس پکیجینګ',
      //   to: 'item-packaging',
      //   icon: { icon: 'tabler-3d-cube-sphere' },
      // },
      
    
    ],
  },
  {
    title: 'اشخاص',
    disable: false,

    icon: { icon: 'tabler-users-group' },
    children: [
      {
        title: 'نوی شخص',
        to: 'accounts-addition',
        icon: { icon: 'tabler-user-plus' },
      },
      {
        title: 'اشخاصو لیست',
        to: 'accounts-list',
        icon: { icon: 'tabler-users-group' },
      },
      {
        title: 'اشخاصو کهاته',
        icon: { icon: 'tabler-user-search' },
        children: [
          {
            title: 'مشتري کهاته',
            icon: { icon: 'tabler-user' },
            to: 'customer-ledger',
          },
          {
            title: 'خریدار کهاته',
            icon: { icon: 'tabler-user' },
            to: 'supplier-ledger',
          },
          {
            title: 'کمیشنکار کهاته',
            icon: { icon: 'tabler-user' },
            to: 'commissioner-ledger',
          },
          {
            title: 'شریک کهاته',
            icon: { icon: 'tabler-user' },
            to: 'share-holder-ledger',
          },
          {
            title: 'کارمند کهاته',
            icon: { icon: 'tabler-user' },
            to: 'employee-ledger',
          },
          
        ],
      },
    ],
  },
  {
    title: 'مالي چاري',
    disable: false,

    icon: { icon: 'tabler-users-group' },
    children: [
      {
        title: 'بانک / صرافي',
        to: 'bank-list',
        icon: { icon: 'tabler-user-plus' },
      },
      {
        title: 'دخل / تجري',
        to: 'till-list',
        icon: { icon: 'tabler-users-group' },
      },
      {
        title: 'روزنامچه رسول',
        to: 'journal-entry',
        icon: { icon: 'tabler-user-search' },
      },
    ],
  },
  {
    title: 'راپورونه',
    disable: false,

    icon: { icon: 'tabler-report-search' },
    children: [
      {
        title: 'دخل /  صرافي کهاته',
        to: 'till-ledger',
      },
      {
        title: 'د خریداري راپور',
        to: 'purchase-report',
      },
      {
        title: ' فروش راپور',
        to: 'internal-sale-report',
      },
      {
        title: 'پورونه',
        to: 'loan-report',
      },
      {
        title: 'عوایدو او مصارفو راپور',
        to: 'expense-income-report',
      },
      {
        title: 'یوزر فعالیتونه',
        to: 'user-logs',
      },
      {
        title: 'د اجناسو تولید راپور',
        to: 'item-production-report',
      },
      {
        title: 'د اجناسو تفصیلي راپور',
        to: 'item-details-report',
      },
      {
        title: 'د اجناسو مفصل راپور',
        to: 'item-balance-sheet',
      },
      {
        title: 'د اجناسو پروسس راپور',
        to: 'item-process-report',
      },
      {
        title: 'بیلانس شیټ',
        to: 'balance-sheet-report',
      },
    ],
  },
  {
    title: 'تنظیمات',
    disable: false,

    icon: { icon: 'tabler-settings-filled' },
    to: 'settings',
  },
]
