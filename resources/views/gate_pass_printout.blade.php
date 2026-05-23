<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Export Gate Pass</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        @page {
            size: A5;
            margin: 20mm;
        }

        body {
            font-family: 'Calibri', sans-serif;
            margin: 10;
            padding: 0;
            direction: rtl;
        }

        .container {
            max-width: 100%;
            padding: 20px;
            box-sizing: border-box;
            border: 2px solid #3498db;
            border-radius: 10px;
            background-color: #ecf0f1;
            color: #34495e;
        }

        h1,
        h2 {
            text-align: center;
            color: #3498db;
        }

        p {
            margin-bottom: 10px;
            color: #555;
        }

        .info {
            margin-top: 20px;
            display: flex;
            justify-content: space-between;
        }

        .logo {
            width: 80px;
            height: auto;
        }

        .signature {
            margin-top: 40px;
            display: flex;
            justify-content: space-between;
        }

        .signature img {
            width: 120px;
            height: auto;
        }

        .footer {
            margin-top: 20px;
            text-align: center;
            color: #777;
        }
    </style>
</head>

<body>

    <div class="container">
        <h1>ګدام پارچه</h1>

        <div class="info">
            <div>
                <p><strong>تاریخ:</strong> {{ now() }} </p>
                <p><strong> مشتري نوم:</strong> <span id="customer"></span> </p>
                <p><strong id="branch_title">برانچ:</strong> <span id="branch"></span> </p>
            </div>
            <div>
                <img class="logo" src="{{ $system_info->company_logo }}" alt="شعار الشركة">
            </div>
        </div>

        <h2 id="title">صادره اجناس</h2>
        <ol id="items">
            <li> <span>خالصه پنبه
                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;|</span>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span><code>1230</code>
                    Kg</span> </li>
        </ol>
        <!-- Add more items as needed -->

        <div class="signature">
            <div>
                <p> تایید کوونکی:</p>
            </div>
            <div>
                <p> ګدامدار:</p>
            </div>
        </div>

        <div class="footer">
            <p>&copy; {{ date('Y') }} {{ $system_info->company_name }} </p>
        </div>

    </div>

</body>

</html>
