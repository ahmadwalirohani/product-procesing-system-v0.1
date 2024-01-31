<!DOCTYPE html>
<html lang="en" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ledger Printout</title>
    <style>
        @media print {
            @page {
                size: landscape;
                margin: 20mm;
            }
        }

        body {
            font-family: 'Arial', sans-serif;
        }

        .ledger {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .ledger th,
        .ledger td {
            border: 1px solid #000;
            padding: 8px;
        }
        .ledger td{
            padding: 5px !important;
        }

        .ledger th {
            background-color: #4CAF50;
            color: white;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .company-info {
            display: flex;
            align-items: center;
        }

        .company-logo {
            width: 100px;
            height: auto;
            margin-left: 10px;
            margin-right: 30px;
        }
        .customer-info{
            margin-right: 30px;
        }
        @font-face{
	font-family: "bahij-nazanin-Regular";
	src: url("/bahij-fonts/Bahij Nazanin-Regular.ttf");
}
@font-face{
	font-family: "bahij-nazanin-Bold";
	src: url("/bahij-fonts/Bahij Nazanin-Bold.ttf");
}
@font-face{
	font-family: "bahij-nazanin-Titr";
	src: url("/bahij-fonts/bahij-titr.ttf");
}
@font-face {
	font-family: "Bahij Yakout-Regular";
	src : url("/bahij-fonts/Bahij Yakout-Bold.ttf");
}
@font-face {
	font-family: "sans";
	src : url("/bahij-fonts/Bahij TheSansArabic-Bold.ttf");
}
.nazanin-regular{
	font-family: "bahij-nazanin-Regular" !important;
}
.nazanin-bold{
	font-family: "bahij-nazanin-Bold" !important;
}

    </style>
</head>

<body>
    <div class="header">
        <div class="customer-info">
            <h3 class="nazanin-bold" id="name">حاجي عبدالعزیز کاکو</h3>
            <p class="nazanin-bold" id="phone"></p>
            <p class="nazanin-bold" id="address"></p>
            <p class="nazanin-bold" id="code"></p>
        </div>
        <div class="company-info">
            <div>
                <h2 class="nazanin-bold" dir="ltr">{{ $system_info->company_name }}</h2>
                <p class="nazanin-bold" dir="ltr">{{ $system_info->company_address }}</p>
                <p class="nazanin-bold" dir="ltr">{{ $system_info->company_email }}</p>
                <p class="nazanin-bold" dir="ltr">Phone: {{ $system_info->company_phone }}</p>
            </div>
            <img src="{{ asset($system_info->company_logo) }}" alt="Company Logo" class="company-logo">

        </div>
    </div>
    <table class="ledger">
        <thead id="header">
            <tr>
                <th class="nazanin-bold">#</th>
                <th class="nazanin-bold">تاریخ</th>
                <th class="nazanin-bold">معاملي ډول</th>
                <th class="nazanin-bold">توضیحات</th>
                <th class="nazanin-bold">بیل نمبر</th>
                <th class="nazanin-bold">رسیدګي</th>
                <th class="nazanin-bold">بردګي</th>
                <th class="nazanin-bold">بیلانس</th>
            </tr>
        </thead>
        <tbody id="body">
           
        </tbody>
    </table>

    <footer style="margin-top: 20px;">
        <div style="display: flex; justify-content: space-between;">
            <div style="text-align: right;margin-right: 30px">
                <h3 class="nazanin-bold">جمله حسابونه :</h3>
                <p class="nazanin-bold">جمله رسیدګي: <span style="font-family: monospace !important" id="total_credit"></span></p>
                <p class="nazanin-bold">جمله بردګي: <span style="font-family: monospace !important" id="total_debit"></span></p>
                <p class="nazanin-bold">باقي حساب: <span style="font-family: monospace !important" id="balance"></span></p>
            </div>
            <div>
                <h3 class="nazanin-bold" style="color: rgb(151, 98, 0);">نوټ:</h3>
                <p class="nazanin-regular" style="color: rgb(127, 83, 1); border: 2px solid orange; padding: 5px;">
                    
                </p>
            </div>
        </div>
    </footer>
</body>

</html>
