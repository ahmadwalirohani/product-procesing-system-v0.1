<!DOCTYPE html>
<html>

<head>
    <title>Invoice</title>
    <link rel="stylesheet" type="text/css" href="style.css">

</head>
<style>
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

    body {
        font-family: Arial, sans-serif;
    }

    .invoice {
        width: 148mm;
        /* A5 size */
        margin: 0 auto;
        padding: 20px;
        border: 1px solid #ccc;
    }

    .header {
        display: flex;
        align-items: center;
        justify-content: space-between
    }

    .header img {
        height: 100px;
        margin-left: 50px
    }

    .header h1 {
        margin-left: 20px;
    }

    .content {
        margin-top: 40px;
    }

    table {
        width: 100%;
    }

    th,
    td {
        padding: 10px;
    }

    th {
        background-color: #f2f2f2;
    }

    .total {
        text-align: right;
        margin-top: 20px;
    }

    .footer {
        margin-top: 40px;
        text-align: center;
        font-size: .8em;
        color: #888;
    }
</style>

<body>
    <div class="invoice" dir="rtl">
        <div class="header">
            <div style="width: 60%;display: flex;">
                <img src="{{ $system_info->company_logo }}" alt="Logo">
                <h1 class="nazanin-bold">خرید پاڼه</h1>
            </div>
            <div style="width: 40%">
                <li class="nazanin-bold"><span>خریدار نوم:</span><span id="supplier"></span></li>
                <li class="nazanin-bold"><span>خریدار تلیفون:</span><span id="phone"></span></li>
                <li class="nazanin-bold"><span>بیل نمبر:</span><span id="bill_no"
                        style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif !important;font-weight:bolder;color: red">213</span>
                </li>
                <li class="nazanin-bold"><span>تاریخ:</span><span id="date"></span></li>
            </div>
        </div>
        <div class="content">
            <table>
                <thead>
                    <tr>
                        <th class="nazanin-titr">جنس</th>
                        <th class="nazanin-titr">تفصیل</th>
                        <th class="nazanin-titr">تعداد </th>
                        <th class="nazanin-titr">نرخ</th>
                        <th class="nazanin-titr">جمله</th>
                    </tr>
                </thead>
                <!-- Invoice items go here -->
                <tbody id="Body">
                    <tr>
                        <td>Item 1</td>
                        <td>Description of Item 1</td>
                        <td>2</td>
                        <td>$10.00</td>
                        <td>$10.00</td>
                    </tr>
                </tbody>
                <!-- Add more rows for additional items -->

                <tfoot>
                    <tr>
                        <td colspan="3"></td>
                        <th class="nazanin-titr">جمله مبلغ</th>
                        <td id="total_amount">12323</td>
                    </tr>
                </tfoot>
            </table>

            <div style="display: flex">
                <!-- Barcode -->
                <!-- Generate barcode image using a library or online tool and replace the src attribute below -->
                {!! DNS2D::getBarcodeHTML($bill, 'QRCODE', 5, 5) !!}

                <div style="margin-right: 20px;">
                    <i id="remarks">
                        شسی شیس
                    </i>
                </div>

            </div>
        </div>

        <!-- Footer with company information -->
        <div class="footer nazanin-bold">
            <h2 style="margin: 0px !important">{{ $system_info->company_name }}</h2>
            {{ $system_info->company_address }}<br />
            تلیفون شمیره: {{ $system_info->company_phone }} <br />
            ایمیل ادرس: {{ $system_info->company_email }}
        </div>

    </div>

</body>

</html>
