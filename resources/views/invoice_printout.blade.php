<!DOCTYPE html>
<html lang="en" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice</title>
    <style>
        @media print {
            @page {
                size: A5;
                margin: 0mm;
            }
        }

        body {
            font-family: 'Arial', sans-serif;
            padding: 5mm;
            background-color: #f7f9fc;
            color: #333;
        }

        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .invoice-header img {
            max-width: 100px;
            max-height: 100px;
        }

        .invoice-title {
            text-align: center;
            width: 100%;
        }

        .invoice-title h1 {
            color: #4a90e2;
            margin-bottom: 10px;
        }

        .invoice-details {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
            border-top: 3px solid #4a90e2;
            padding-top: 20px;
        }

        .invoice-table {
            width: 100%;
            margin-top: 30px;
            border-collapse: collapse;
        }

        .invoice-table th,
        .invoice-table td {
            border: 1px solid #e1e1e1;
            padding: 5px 5px;
            text-align: right;
        }

        .invoice-table th {
            background-color: #4a90e2;
            color: white;
        }

        .invoice-table tbody tr:hover {
            background-color: #e6f0fa;
        }

        .invoice-total {
            margin-top: 30px;
            text-align: right;
            font-size: 1.2em;
            display: flex;

        }

        .invoice-total strong {
            color: #4a90e2;
        }

        @font-face {
            font-family: "bahij-nazanin-Regular";
            src: url("/bahij-fonts/Bahij Nazanin-Regular.ttf");
        }

        @font-face {
            font-family: "bahij-nazanin-Bold";
            src: url("/bahij-fonts/Bahij Nazanin-Bold.ttf");
        }

        @font-face {
            font-family: "bahij-nazanin-Titr";
            src: url("/bahij-fonts/bahij-titr.ttf");
        }

        @font-face {
            font-family: "Bahij Yakout-Regular";
            src: url("/bahij-fonts/Bahij Yakout-Bold.ttf");
        }

        @font-face {
            font-family: "sans";
            src: url("/bahij-fonts/Bahij TheSansArabic-Bold.ttf");
        }

        .nazanin-regular {
            font-family: "bahij-nazanin-Regular" !important;
        }

        .nazanin-bold {
            font-family: "bahij-nazanin-Bold" !important;
        }

        .bahij-yakout {
            font-family: "Bahij Yakout-Regular";
        }

        .nazanin-titr {
            font-family: "bahij-nazanin-Titr" !important;
        }

        .nazanin-sans {
            font-family: "sans" !important;
        }
    </style>
</head>

<body>
    <div class="invoice-header">
        <div>{!! DNS2D::getBarcodeHTML((string) ($system_info->sale_no - 1), 'QRCODE', 5, 5) !!}</div>
        <div class="invoice-title nazanin-bold">
            <h1>{{ $system_info->company_name }}</h1>
            <p>{{ $system_info->company_address }}</p>
            <p>{{ $system_info->company_phone }}</p>
        </div>
        <img src="{{ $system_info->company_logo }}" alt="Company Logo">
    </div>

    <div class="invoice-details nazanin-bold">
        <div>
            <strong>نوم:</strong><br>
            <span id="name"></span><br>
            <span id="code"></span><br>
            <span id="phone"></span>
        </div>
        <div>
            <strong>تاریخ:</strong> <span id="date"></span><br>
            <strong> بیل نمبر:</strong> <span><code id="bill_no"> {{ $system_info->sale_no - 1 }} </code></span>
        </div>
    </div>

    <table class="invoice-table ">
        <thead class="nazanin-bold" id="Header">
            <tr>
                <th>#</th>
                <th>جنس</th>
                <th>قیمت</th>
                <th>تعداد / مقدار</th>
                <th>جمله</th>
            </tr>
        </thead>
        <tbody id="data" class="nazanin-regular">
            <tr>
                <td>عنصر نموذج 1</td>
                <td>2</td>
                <td>$50</td>
                <td>$100</td>
            </tr>
            <!-- More items can be added here -->
        </tbody>
    </table>

    <div class="invoice-total">
        <div>
            <strong class="nazanin-bold">جمله:</strong> <span><code id="total_amount"></code></span><br>
            <strong class="nazanin-bold">تخفیف:</strong> <span><code id="discount_amount"></code></span><br>
            <strong class="nazanin-bold">باقي مبلغ:</strong> <span><code id="net_amount"></code></span>
        </div>
        <div style="margin-right: 200px">
            <strong class="nazanin-bold">زوړ حساب:</strong> <span><code id="old_balance"></code></span><br>
            <strong class="nazanin-bold">نوی حساب:</strong> <span><code id="new_balance"></code></span><br>
            <strong class="nazanin-bold">رسید مبلغ:</strong> <span><code id="credit_amount"></code></span>
        </div>

    </div>
</body>

</html>
